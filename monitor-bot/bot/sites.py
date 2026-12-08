"""Разбор адресов сайтов и вспомогательные функции для задач ping-admin."""
from __future__ import annotations

import html
import ipaddress
import re
from dataclasses import dataclass
from urllib.parse import quote, urlsplit, urlunsplit

_SPLIT_RE = re.compile(r"[\s,;]+")


@dataclass
class SiteInput:
    url: str  # полный URL c punycode-доменом, например https://xn--80ak6aa92e.xn--p1ai/
    scheme_given: bool  # пользователь сам указал http:// или https://
    name: str = ""

    @property
    def host(self) -> str:
        return urlsplit(self.url).hostname or ""


def to_ascii_host(host: str) -> str:
    host = host.strip().strip(".").lower()
    if not host:
        return host
    try:
        host.encode("ascii")
        return host
    except UnicodeEncodeError:
        return host.encode("idna").decode("ascii")


def to_display_host(host: str) -> str:
    if "xn--" not in host:
        return host
    try:
        return host.encode("ascii").decode("idna")
    except UnicodeError:
        return host


_extractor = None


def _has_public_suffix(host: str) -> bool:
    """example.ru — да, «т.е» или «файл.txt» — нет (по Public Suffix List, без сети)."""
    global _extractor
    try:
        ipaddress.ip_address(host)
        return True
    except ValueError:
        pass
    try:
        import tldextract

        if _extractor is None:
            _extractor = tldextract.TLDExtract(suffix_list_urls=(), cache_dir=None)
        parts = _extractor(host)
        return bool(parts.suffix and parts.domain)
    except Exception:
        return True


def normalize_url(raw: str) -> tuple[str, bool] | None:
    """Приводит ввод пользователя к URL. Возвращает (url, указана_ли_схема) или None."""
    try:
        return _normalize_url(raw)
    except (ValueError, UnicodeError):  # неверный порт, «[abc», слишком длинная метка IDN и т.п.
        return None


def _normalize_url(raw: str) -> tuple[str, bool] | None:
    raw = raw.strip().strip("<>\"'.,;:!?)(")
    if not raw:
        return None
    scheme_given = bool(re.match(r"^https?://", raw, re.I))
    if not scheme_given:
        if "://" in raw:
            return None
        raw = "https://" + raw
    parts = urlsplit(raw)
    host = parts.hostname or ""
    if not host:
        return None
    host = to_ascii_host(host)
    if not re.fullmatch(r"[a-z0-9.-]+", host) or "." not in host or ".." in host:
        return None
    if len(host) > 253 or any(len(label) > 63 for label in host.split(".")):
        return None
    if not _has_public_suffix(host):
        return None
    netloc = host + (f":{parts.port}" if parts.port else "")
    path = quote(parts.path or "/", safe="/%:@!$&'()*+,;=-._~")
    query = quote(parts.query, safe="=&%:@!$'()*+,;/?-._~")
    return urlunsplit((parts.scheme.lower(), netloc, path, query, "")), scheme_given


def parse_sites(text: str) -> tuple[list[SiteInput], list[str]]:
    """Разбирает сообщение со списком сайтов.

    Каждая строка — сайт; название можно указать через «|»: «example.com | Магазин».
    В строке без «|» можно перечислить несколько адресов через пробел или запятую.
    """
    sites: list[SiteInput] = []
    bad: list[str] = []
    seen: set[str] = set()
    for line in text.splitlines():
        line = line.strip()
        if not line:
            continue
        if "|" in line:
            address, name = (part.strip() for part in line.split("|", 1))
            chunks = [(address, name)]
        else:
            chunks = [(chunk, "") for chunk in _SPLIT_RE.split(line) if chunk]
        for address, name in chunks:
            parsed = normalize_url(address)
            if not parsed:
                bad.append(address)
                continue
            url, given = parsed
            key = split_for_api(url)[1].lower()  # example.com и http://example.com — один сайт
            if key in seen:
                continue
            seen.add(key)
            sites.append(SiteInput(url=url, scheme_given=given, name=name))
    return sites, bad


def split_for_api(url: str) -> tuple[str, str]:
    """https://example.com/path → ("https", "example.com/path"). API принимает адрес без схемы."""
    parts = urlsplit(url)
    rest = parts.netloc + (parts.path if parts.path not in ("", "/") else "")
    if parts.query:
        rest += "?" + parts.query
    return parts.scheme, rest


def task_scheme(task: dict) -> str | None:
    tip = str(task.get("tip", "")).lower()
    if tip.startswith("https"):
        return "https"
    if tip.startswith("http"):
        return "http"
    return None


def task_host(task: dict) -> str:
    name = str(task.get("name", ""))
    name = re.sub(r"^[a-z]+://", "", name, flags=re.I)
    host = re.split(r"[/:?#]", name, maxsplit=1)[0]
    return host.lower()


def task_url(task: dict) -> str | None:
    scheme = task_scheme(task)
    if not scheme:
        return None
    name = re.sub(r"^[a-z]+://", "", str(task.get("name", "")), flags=re.I)
    if "/" not in name:
        host, sep, query = name.partition("?")
        name = f"{host}/{sep}{query}"
    return f"{scheme}://{name}"


def task_port(task: dict) -> int | None:
    name = re.sub(r"^[a-z]+://", "", str(task.get("name", "")), flags=re.I)
    match = re.match(r"^[^/:?#]+:(\d+)", name)
    return int(match.group(1)) if match else None


def task_target(task: dict) -> str:
    """Хост с портом и путём без схемы — для сравнения с новыми адресами."""
    name = re.sub(r"^[a-z]+://", "", str(task.get("name", "")), flags=re.I).lower()
    return name.rstrip("/")


def task_title(task: dict) -> str:
    host = to_display_host(task_host(task)) or str(task.get("name", ""))
    nazv = html.unescape(str(task.get("nazv") or "")).strip()
    return f"{nazv} ({host})" if nazv and nazv.lower() != host else host


def task_method(task: dict) -> str:
    tip = str(task.get("tip", "")).lower()
    for method in ("get", "post", "head"):
        if method in tip:
            return method.upper()
    return tip.upper() or "?"


def is_web_task(task: dict) -> bool:
    return task_scheme(task) is not None
