"""Собственные проверки бота — выполняются с сервера, где запущен бот.

* check_http — «живой ли сайт прямо сейчас» (+ признаки страницы-заглушки блокировки);
* check_ssl — срок действия SSL-сертификата;
* check_domain — срок оплаты домена (RDAP, затем WHOIS через порт 43).

У ping-admin в API нет проверки срока домена (она есть только в личном кабинете за 1 $/год),
а о сроке SSL он сообщает лишь письмом — поэтому эти две проверки бот делает сам и бесплатно.
"""
from __future__ import annotations

import asyncio
import ipaddress
import calendar
import os
import re
import socket
import ssl
import tempfile
import time
from dataclasses import dataclass, field
from datetime import datetime, timezone
from urllib.parse import urlsplit

import aiohttp

from .sites import to_ascii_host

USER_AGENT = "Mozilla/5.0 (compatible; SiteMonitorBot/1.0)"

# Признаки страницы-заглушки провайдера / Роскомнадзора.
_STUB_HOST_MARKERS = ("warning.rt.ru", "rkn.gov.ru", "zapret", "blocked", "blocklist", "blacklist", "stop.", "block.")
# Только фразы со страниц-заглушек: «единый реестр» и т.п. встречаются и на обычных сайтах.
_STUB_TEXT_MARKERS = (
    "доступ к информационному ресурсу ограничен",
    "доступ к ресурсу ограничен",
    "доступ ограничен на основании федерального закона",
    "149-фз «об информации",
    "ресурс заблокирован по решению",
    "eais.rkn.gov.ru",
    "blocklist.rkn.gov.ru",
)
DISPLAY_TZ = None  # часовой пояс для дат в сообщениях; задаёт Service из настроек


@dataclass
class HttpResult:
    url: str
    ok: bool
    status: int | None = None
    final_url: str = ""
    redirects: int = 0
    elapsed: float = 0.0
    title: str = ""
    error: str = ""
    ips: list[str] = field(default_factory=list)
    stub_hint: str = ""


async def resolve(host: str) -> tuple[list[str], str]:
    loop = asyncio.get_running_loop()
    try:
        infos = await asyncio.wait_for(loop.getaddrinfo(host, None, proto=socket.IPPROTO_TCP), 10)
    except (OSError, asyncio.TimeoutError) as exc:
        return [], f"DNS: домен не резолвится ({exc.__class__.__name__})"
    ips: list[str] = []
    for info in infos:
        ip = info[4][0]
        if ip not in ips:
            ips.append(ip)
    return ips, ""


def _detect_stub(original_host: str, final_url: str, body: str) -> str:
    final_host = (urlsplit(final_url).hostname or "").lower()
    if final_host and final_host != original_host and not final_host.endswith("." + original_host) \
            and not original_host.endswith("." + final_host):
        if any(marker in final_host for marker in _STUB_HOST_MARKERS):
            return f"редирект на {final_host} — похоже на заглушку блокировки"
    low = body.lower()
    for marker in _STUB_TEXT_MARKERS:
        if marker in low:
            return f"на странице есть «{marker}» — похоже на заглушку блокировки"
    return ""


def _decode(body: bytes, charset: str | None) -> str:
    for enc in filter(None, (charset, "utf-8", "cp1251")):
        try:
            return body.decode(enc)
        except UnicodeDecodeError:
            # Страница могла обрезаться посреди символа — для объявленной кодировки это не повод её менять.
            if enc == charset:
                return body.decode(enc, errors="replace")
        except LookupError:
            continue
    return body.decode("utf-8", errors="replace")


async def check_http(session: aiohttp.ClientSession, url: str, timeout: float = 15,
                     method: str = "GET") -> HttpResult:
    host = (urlsplit(url).hostname or "").lower()
    result = HttpResult(url=url, ok=False)
    result.ips, dns_error = await resolve(host)
    if dns_error:
        result.error = dns_error
        return result

    started = time.monotonic()
    try:
        async with session.request(
            method, url, allow_redirects=True, timeout=aiohttp.ClientTimeout(total=timeout),
            headers={"User-Agent": USER_AGENT, "Accept": "text/html,*/*;q=0.8"},
        ) as resp:
            body = b""
            if method == "GET":  # content.read(n) отдаёт только то, что уже пришло, — читаем до лимита
                while len(body) < 300_000:
                    chunk = await resp.content.read(300_000 - len(body))
                    if not chunk:
                        break
                    body += chunk
            result.elapsed = time.monotonic() - started
            result.status = resp.status
            result.final_url = str(resp.url)
            result.redirects = len(resp.history)
            result.ok = resp.status < 400
            text = _decode(body, resp.charset)
            match = re.search(r"<title[^>]*>(.*?)</title>", text, re.I | re.S)
            if match:
                result.title = re.sub(r"\s+", " ", match.group(1)).strip()[:120]
            result.stub_hint = _detect_stub(host, result.final_url, text)
    except aiohttp.ClientConnectorCertificateError as exc:
        result.error = f"ошибка SSL-сертификата: {exc.certificate_error}"
    except aiohttp.ClientSSLError as exc:
        result.error = f"ошибка SSL: {exc}"
    except asyncio.TimeoutError:
        result.error = f"таймаут — нет ответа за {timeout:.0f} с"
    except aiohttp.ClientConnectorError as exc:
        result.error = f"не удалось подключиться: {exc.os_error.strerror or exc.os_error}"
    except aiohttp.ServerDisconnectedError:
        result.error = "сервер разорвал соединение"
    except aiohttp.TooManyRedirects:
        result.error = "слишком много редиректов"
    except aiohttp.ClientError as exc:
        result.error = f"ошибка соединения: {exc.__class__.__name__}"
    if not result.elapsed:
        result.elapsed = time.monotonic() - started
    return result


# --------------------------------------------------------------------------- SSL


@dataclass
class SslResult:
    host: str
    expires_at: float | None = None
    issuer: str = ""
    error: str = ""

    @property
    def days_left(self) -> int | None:
        return days_until(self.expires_at)


def days_until(ts: float | None) -> int | None:
    if ts is None:
        return None
    return int((ts - time.time()) // 86400)


def _issuer_name(cert: dict) -> str:
    fields: dict[str, str] = {}
    for rdn in cert.get("issuer", ()):
        for key, value in rdn:
            fields[key] = value
    return fields.get("organizationName") or fields.get("commonName") or ""


def _decode_der(der: bytes) -> dict:
    """Разбирает сертификат без проверки цепочки (нужно, чтобы узнать дату у просроченного)."""
    pem = ssl.DER_cert_to_PEM_cert(der)
    fd, path = tempfile.mkstemp(suffix=".pem")
    try:
        with os.fdopen(fd, "w") as fh:
            fh.write(pem)
        return ssl._ssl._test_decode_cert(path)  # type: ignore[attr-defined]
    except Exception:
        return {}
    finally:
        os.unlink(path)


async def _peer_cert(host: str, port: int, verify: bool, timeout: float) -> tuple[dict, bytes]:
    ctx = ssl.create_default_context()
    if not verify:
        ctx.check_hostname = False
        ctx.verify_mode = ssl.CERT_NONE
    reader, writer = await asyncio.wait_for(
        asyncio.open_connection(host, port, ssl=ctx, server_hostname=host), timeout
    )
    try:
        ssl_obj = writer.get_extra_info("ssl_object")
        return (ssl_obj.getpeercert() or {}), (ssl_obj.getpeercert(binary_form=True) or b"")
    finally:
        writer.close()
        try:
            await asyncio.wait_for(writer.wait_closed(), 3)
        except Exception:
            pass


async def check_ssl(host: str, port: int = 443, timeout: float = 15) -> SslResult:
    host = to_ascii_host(host)
    result = SslResult(host=host)
    try:
        cert, _ = await _peer_cert(host, port, True, timeout)
        result.expires_at = float(ssl.cert_time_to_seconds(cert["notAfter"]))
        result.issuer = _issuer_name(cert)
        return result
    except ssl.SSLCertVerificationError as exc:
        result.error = exc.verify_message or str(exc)
    except (OSError, asyncio.TimeoutError, ssl.SSLError) as exc:
        result.error = f"не удалось установить TLS-соединение ({exc.__class__.__name__})"
        return result
    # Сертификат не прошёл проверку — всё равно узнаём дату окончания.
    try:
        _, der = await _peer_cert(host, port, False, timeout)
        cert = _decode_der(der) if der else {}
        if cert.get("notAfter"):
            result.expires_at = float(ssl.cert_time_to_seconds(cert["notAfter"]))
            result.issuer = _issuer_name(cert)
    except (OSError, asyncio.TimeoutError, ssl.SSLError):
        pass
    return result


# --------------------------------------------------------------------------- домен


@dataclass
class DomainResult:
    domain: str
    expires_at: float | None = None
    registrar: str = ""
    source: str = ""
    error: str = ""

    @property
    def days_left(self) -> int | None:
        return days_until(self.expires_at)


_extractor = None


def registrable_domain(host: str) -> str:
    """sub.shop.example.co.uk → example.co.uk (по Public Suffix List, без сети). Для IP — пустая строка."""
    global _extractor
    try:
        ipaddress.ip_address(host.strip("[]"))
        return ""
    except ValueError:
        pass
    try:
        host = to_ascii_host(host)
    except (UnicodeError, ValueError):
        return ""
    try:
        import tldextract

        if _extractor is None:
            _extractor = tldextract.TLDExtract(suffix_list_urls=(), cache_dir=None)
        parts = _extractor(host)
        domain = getattr(parts, "top_domain_under_public_suffix", None) or parts.registered_domain
        if domain:
            return domain
    except Exception:
        pass
    labels = host.split(".")
    return ".".join(labels[-2:]) if len(labels) >= 2 else host


WHOIS_SERVERS = {
    "ru": "whois.tcinet.ru",
    "su": "whois.tcinet.ru",
    "xn--p1ai": "whois.tcinet.ru",  # .рф
    "com": "whois.verisign-grs.com",
    "net": "whois.verisign-grs.com",
    "org": "whois.publicinterestregistry.org",
    "info": "whois.nic.info",
    "ua": "whois.ua",
    "by": "whois.cctld.by",
    "kz": "whois.nic.kz",
    "io": "whois.nic.io",
}

_EXPIRY_PATTERNS = (
    r"paid-till:\s*(.+)",
    r"Registry Expiry Date:\s*(.+)",
    r"Registrar Registration Expiration Date:\s*(.+)",
    r"Expiration Date:\s*(.+)",
    r"Expiry Date:\s*(.+)",
    r"Expiration Time:\s*(.+)",
    r"expires:\s*(.+)",
    r"expire:\s*(.+)",
    r"Expires On:\s*(.+)",
)
_REGISTRAR_PATTERNS = (r"^\s*(?:Sponsoring )?Registrar:[ \t]*(\S.*)$",)


def parse_date(value: str) -> float | None:
    value = value.strip()
    value = re.sub(r"\s*\(.*\)$", "", value)
    candidates = [value, value.replace("Z", "+00:00")]
    for cand in candidates:
        try:
            dt = datetime.fromisoformat(cand)
            if dt.tzinfo is None:
                dt = dt.replace(tzinfo=timezone.utc)
            return dt.timestamp()
        except ValueError:
            pass
    for fmt in ("%Y-%m-%d %H:%M:%S%z", "%Y-%m-%d %H:%M:%S", "%Y-%m-%d", "%d.%m.%Y", "%Y.%m.%d",
                "%d-%b-%Y", "%Y/%m/%d", "%d/%m/%Y", "%a %b %d %H:%M:%S %Z %Y"):
        try:
            dt = datetime.strptime(value, fmt)
            if dt.tzinfo is None:
                return float(calendar.timegm(dt.timetuple()))
            return dt.timestamp()
        except ValueError:
            continue
    match = re.search(r"(\d{4})[-./](\d{2})[-./](\d{2})", value)
    if match:
        y, m, d = map(int, match.groups())
        try:
            return float(calendar.timegm((y, m, d, 0, 0, 0)))
        except (ValueError, OverflowError):
            return None
    return None


def parse_whois(text: str) -> tuple[float | None, str]:
    expires = None
    for pattern in _EXPIRY_PATTERNS:
        match = re.search(pattern, text, re.I)
        if match:
            expires = parse_date(match.group(1))
            if expires:
                break
    registrar = ""
    for pattern in _REGISTRAR_PATTERNS:
        match = re.search(pattern, text, re.M | re.I)
        if match:
            registrar = match.group(1).strip()
            break
    return expires, registrar


async def _whois_query(server: str, query: str, timeout: float) -> str:
    reader, writer = await asyncio.wait_for(asyncio.open_connection(server, 43), timeout)
    try:
        writer.write((query + "\r\n").encode("idna" if not query.isascii() else "ascii"))
        await writer.drain()
        chunks = []
        while True:
            chunk = await asyncio.wait_for(reader.read(65536), timeout)
            if not chunk:
                break
            chunks.append(chunk)
            if sum(map(len, chunks)) > 500_000:
                break
        raw = b"".join(chunks)
    finally:
        writer.close()
    try:
        return raw.decode("utf-8")
    except UnicodeDecodeError:
        return raw.decode("latin-1")


async def _whois(domain: str, timeout: float) -> DomainResult:
    tld = domain.rsplit(".", 1)[-1]
    server = WHOIS_SERVERS.get(tld)
    if not server:
        iana = await _whois_query("whois.iana.org", tld, timeout)
        match = re.search(r"^(?:refer|whois):\s*(\S+)", iana, re.M)
        if not match:
            return DomainResult(domain, error="WHOIS-сервер зоны не найден")
        server = match.group(1)
    text = await _whois_query(server, domain, timeout)
    expires, registrar = parse_whois(text)
    referral = re.search(r"Registrar WHOIS Server:[ \t]*(\S+)", text)
    if not expires and referral and referral.group(1).lower() != server:
        extra = await _whois_query(referral.group(1), domain, timeout)
        expires, extra_registrar = parse_whois(extra)
        registrar = registrar or extra_registrar
        text += "\n" + extra
    if re.search(r"No entries found|No match|NOT FOUND|is free|No Data Found", text, re.I) and not expires:
        return DomainResult(domain, source="whois", error="домен не найден в WHOIS (не зарегистрирован?)")
    if not expires:
        return DomainResult(domain, source="whois", registrar=registrar, error="в WHOIS нет даты окончания")
    return DomainResult(domain, expires_at=expires, registrar=registrar, source="whois")


_rdap_bootstrap: dict[str, str] = {}
_rdap_bootstrap_at = 0.0


async def _rdap_base(session: aiohttp.ClientSession, tld: str, timeout: float) -> str | None:
    """RDAP-сервер зоны по официальному списку IANA (кэшируется на сутки)."""
    global _rdap_bootstrap, _rdap_bootstrap_at
    if not _rdap_bootstrap or time.time() - _rdap_bootstrap_at > 86400:
        try:
            async with session.get("https://data.iana.org/rdap/dns.json", timeout=aiohttp.ClientTimeout(total=timeout),
                                   headers={"User-Agent": USER_AGENT}) as resp:
                data = await resp.json(content_type=None)
            mapping = {}
            for tlds, urls in (data.get("services", []) if isinstance(data, dict) else []):
                https = [u for u in urls if u.startswith("https://")] or urls
                for item in tlds:
                    mapping[item.lower()] = https[0] if https[0].endswith("/") else https[0] + "/"
            _rdap_bootstrap, _rdap_bootstrap_at = mapping, time.time()
        except (aiohttp.ClientError, asyncio.TimeoutError, ValueError, TypeError):
            if not _rdap_bootstrap:
                return None
    return _rdap_bootstrap.get(tld.lower())


async def _rdap(session: aiohttp.ClientSession, domain: str, timeout: float) -> DomainResult | None:
    base = await _rdap_base(session, domain.rsplit(".", 1)[-1], timeout)
    if not base:
        return None
    try:
        async with session.get(f"{base}domain/{domain}", timeout=aiohttp.ClientTimeout(total=timeout),
                               headers={"Accept": "application/rdap+json", "User-Agent": USER_AGENT}) as resp:
            if resp.status != 200:
                return None
            data = await resp.json(content_type=None)
    except (aiohttp.ClientError, asyncio.TimeoutError, ValueError):
        return None
    if not isinstance(data, dict):
        return None
    expires = None
    for event in data.get("events") or []:
        if not isinstance(event, dict):
            continue
        if event.get("eventAction") in ("expiration", "registration expiration"):
            expires = parse_date(event.get("eventDate", ""))
    registrar = ""
    for entity in data.get("entities") or []:
        if isinstance(entity, dict) and "registrar" in (entity.get("roles") or []):
            for item in (entity.get("vcardArray") or [None, []])[1]:
                if item and item[0] == "fn":
                    registrar = str(item[3])
    if not expires:
        return None
    return DomainResult(domain, expires_at=expires, registrar=registrar, source="rdap")


async def check_domain(session: aiohttp.ClientSession, host: str, timeout: float = 15) -> DomainResult:
    domain = registrable_domain(host)
    result = await _rdap(session, domain, timeout)
    if result:
        return result
    try:
        # Общий лимит на весь запрос, включая переход к WHOIS регистратора.
        return await asyncio.wait_for(_whois(domain, timeout), timeout * 2)
    except (OSError, asyncio.TimeoutError, UnicodeError) as exc:
        return DomainResult(domain, error=f"WHOIS недоступен ({exc.__class__.__name__})")


def fmt_date(ts: float | None, tz=None) -> str:
    if ts is None:
        return "—"
    return datetime.fromtimestamp(ts, tz or DISPLAY_TZ or timezone.utc).strftime("%d.%m.%Y")
