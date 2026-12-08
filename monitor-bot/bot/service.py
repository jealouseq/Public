"""Бизнес-логика бота: общая для обработчиков Telegram и фонового монитора."""
from __future__ import annotations

import asyncio
import html
import logging
import time
from dataclasses import dataclass
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo

import aiohttp

from . import checks
from .config import Config
from .costs import daily_cost, task_daily_cost
from .pingadmin import PERIODS, PingAdmin, PingAdminError
from .sites import SiteInput, split_for_api, task_host, task_port, task_scheme, task_target
from .storage import Storage

log = logging.getLogger(__name__)

SSL_MAX_AGE = 6 * 3600
DOMAIN_MAX_AGE = 24 * 3600

POINTS_MAX_AGE = 24 * 3600

# Откуда ping-admin проверяет сайт. «Авто» — одна точка (обычно Франция) с перепроверкой
# из другой страны при ошибке. Остальные — выбранные точки, сайт считается неработающим,
# когда ошибку видят VOTES точек (алгоритм ping-admin «из всех выбранных точек»).
SERVERS = {
    "auto": "Авто",
    "ru": "Россия",
    "eu": "Европа",
    "rueu": "Россия + Европа",
}
SERVER_HINTS = {
    "auto": "ping-admin сам выбирает точку (обычно Франция), при ошибке перепроверяет из другой страны.",
    "ru": "Москва и Санкт-Петербург — видно, открывается ли сайт у пользователей из России.",
    "eu": "Две страны Европы — видно, открывается ли сайт из-за рубежа.",
    "rueu": "Россия и Европа одновременно — если из России не открывается, а из Европы работает, "
            "бот подскажет, что похоже на блокировку.",
}
PER_REGION = 2  # точек на регион
RU_CITIES = ("Москва", "Санкт-Петербург", "Екатеринбург", "Новосибирск", "Казань", "Нижний Новгород")
EU_COUNTRIES = ("Германия", "Нидерланды", "Финляндия", "Франция", "Польша", "Швеция", "Латвия", "Литва",
                "Эстония", "Чехия", "Австрия", "Дания", "Норвегия", "Италия", "Испания", "Бельгия",
                "Швейцария", "Ирландия", "Португалия", "Великобритания", "Болгария", "Румыния", "Венгрия")
COUNTRY_CODES = {
    "Россия": "ru", "Германия": "de", "Нидерланды": "nl", "Финляндия": "fi", "Франция": "fr", "Польша": "pl",
    "Швеция": "se", "Латвия": "lv", "Литва": "lt", "Эстония": "ee", "Чехия": "cz", "Австрия": "at",
    "Дания": "dk", "Норвегия": "no", "Италия": "it", "Испания": "es", "Бельгия": "be", "Швейцария": "ch",
    "Ирландия": "ie", "Португалия": "pt", "Великобритания": "gb", "Болгария": "bg", "Румыния": "ro",
    "Венгрия": "hu", "США": "us", "Украина": "ua", "Казахстан": "kz", "Беларусь": "by", "Турция": "tr",
}


def point_country(point: dict) -> str:
    return html.unescape(str(point.get("name", ""))).split(",")[0].strip()


def country_flag(country: str, fallback_id: str = "") -> str:
    code = COUNTRY_CODES.get(country) or "".join(ch for ch in fallback_id[:2].lower() if ch.isalpha())
    if len(code) != 2:
        return "📍"
    return "".join(chr(0x1F1E6 + ord(ch) - ord("a")) for ch in code)


@dataclass
class AddResult:
    site: SiteInput
    tid: int | None = None
    tip: str = ""
    error: str = ""


class Service:
    def __init__(self, cfg: Config, api: PingAdmin, store: Storage, session: aiohttp.ClientSession):
        self.cfg = cfg
        self.api = api
        self.store = store
        self.session = session
        self.tz = ZoneInfo(cfg.timezone)
        checks.DISPLAY_TZ = self.tz
        self._tasks: list[dict] = []
        self._tasks_at = 0.0
        self._tasks_lock = asyncio.Lock()
        self._inflight: dict[str, asyncio.Future] = {}
        self._points: list[dict] = []
        self._points_at = 0.0

    # ------------------------------------------------------------------ настройки
    def settings(self) -> dict:
        defaults = {
            "period": self.cfg.default_period,
            "method": self.cfg.default_method,
            "rk": self.cfg.default_rk,
            "rk_ip": self.cfg.default_rk_ip,
            "servers": self.cfg.default_servers,
            "ssl": self.cfg.default_ssl,
            "report_hour": self.cfg.daily_report_hour,
        }
        defaults.update(self.store.get("settings", {}))
        return defaults

    def update_settings(self, **changes) -> dict:
        current = self.store.get("settings", {})
        current.update(changes)
        self.store.set("settings", current)
        return self.settings()

    # ------------------------------------------------------------------ время
    def now(self) -> datetime:
        return datetime.now(self.tz)

    def api_time(self, delta: timedelta = timedelta()) -> str:
        return (self.now() - delta).strftime("%Y-%m-%d %H:%M:%S")

    def parse_api_time(self, value: str | None) -> datetime | None:
        if not value:
            return None
        try:
            return datetime.strptime(str(value), "%Y-%m-%d %H:%M:%S").replace(tzinfo=self.tz)
        except ValueError:
            return None

    # ------------------------------------------------------------------ задачи
    async def tasks(self, max_age: float = 20) -> list[dict]:
        async with self._tasks_lock:
            if not self._tasks_at or time.monotonic() - self._tasks_at > max_age:
                self.remember_tasks(await self.api.tasks())
            return list(self._tasks)

    def remember_tasks(self, tasks: list[dict]) -> None:
        def severity(task: dict) -> int:
            if int(task.get("status", 1)) == 0:
                return 2
            problem = (int(task.get("log_status", 1)) == 0
                       or (int(task.get("rk") or 0) == 1 and int(task.get("rk_log_status", 1)) == 0
                           and bool(task.get("rk_log_data"))))
            return 0 if problem else 1

        # Сначала проблемные (🔴/🚫), затем работающие, в конце — на паузе.
        self._tasks = sorted(tasks, key=lambda t: (severity(t), task_host(t), t["tid"]))
        self._tasks_at = time.monotonic()

    def invalidate(self) -> None:
        self._tasks_at = 0.0

    async def task(self, tid: int) -> dict | None:
        task = await self.api.task(tid)
        if task:
            self._tasks = [task if t["tid"] == tid else t for t in self._tasks]
        return task

    def points_count(self, tid: int) -> int:
        prefs = self.store.get_prefs(tid)
        return max(1, len(prefs["points"])) if prefs["servers"] != "auto" else 1

    def task_cost(self, task: dict) -> float:
        return task_daily_cost(task, self.points_count(task["tid"]))

    # ------------------------------------------------------------------ добавление
    async def _probe(self, site: SiteInput) -> tuple[str, str]:
        """Определяет схему (http/https) и метод (head/get) пробным запросом с сервера бота."""
        settings = self.settings()
        scheme, rest = split_for_api(site.url)
        method = settings["method"] if settings["method"] in ("head", "get") else ""
        if site.scheme_given and method:
            return scheme, method

        async def attempt(url: str, verb: str) -> int | None:
            try:
                async with self.session.request(verb, url, allow_redirects=True,
                                                timeout=aiohttp.ClientTimeout(total=8),
                                                headers={"User-Agent": checks.USER_AGENT}) as resp:
                    return resp.status
            except (aiohttp.ClientError, asyncio.TimeoutError):
                return None

        if not site.scheme_given:
            if await attempt(f"https://{rest}", "HEAD") is None and await attempt(f"https://{rest}", "GET") is None:
                if await attempt(f"http://{rest}", "GET") is not None:
                    scheme = "http"
        if not method:
            head = await attempt(f"{scheme}://{rest}", "HEAD")
            method = "head"
            if head is None or head >= 400:
                get = await attempt(f"{scheme}://{rest}", "GET")
                if get is not None and get < 400:
                    method = "get"
        return scheme, method

    def add_options(self) -> dict:
        """Что отслеживать у новых сайтов — по умолчанию из ⚙️ Настроек, меняется перед добавлением."""
        s = self.settings()
        return {"alerts": True, "period": s["period"], "rk": bool(s["rk"]), "expiry": True,
                "servers": s["servers"]}

    def options_cost(self, opts: dict, points: int | None = None) -> float:
        """Примерная стоимость одного сайта в сутки при выбранных настройках."""
        method = self.settings()["method"]
        if points is None:
            points = 1 if opts["servers"] == "auto" else PER_REGION * (2 if opts["servers"] == "rueu" else 1)
        return daily_cost(tip="https_get" if method == "get" else "https", period=opts["period"], active=True,
                          rk=opts["rk"], sb=False, points=points)

    async def add_site(self, site: SiteInput, opts: dict | None = None,
                       points: list[dict] | None = None) -> AddResult:
        settings = self.settings()
        opts = opts or self.add_options()
        points = points or []
        scheme, method = await self._probe(site)
        _, rest = split_for_api(site.url)
        tip = scheme + ("_get" if method == "get" else "")
        params = {
            "url": rest,
            "tip": tip,
            "nazv": site.name or None,
            "period": opts["period"],
            "rk": int(bool(opts["rk"])),
            "rk_ip": settings["rk_ip"] if opts["rk"] else None,
            "test_https": int(bool(settings["ssl"]) and scheme == "https"),
            "test_redirect": 1,
            "graph": 1,
            "mails": ",".join(self.cfg.notify_mails) or None,
            "ims": ",".join(self.cfg.notify_ims) or None,
            **self.server_params(points),
        }
        result = AddResult(site=site, tip=tip)
        try:
            result.tid = await self.api.new_task(**params)
        except PingAdminError as exc:
            if exc.transient:
                result.error = str(exc)
                return result
            # Задача могла создаться, хотя ответ не разобрался, — не создаём дубль.
            try:
                existing = self.find_same(await self.api.tasks(), site.url)
            except PingAdminError:
                existing = None
            if existing:
                result.tid = existing["tid"]
            else:
                # Если сайт не отвечает в момент добавления, API требует nerab=1.
                try:
                    result.tid = await self.api.new_task(**params, nerab=1)
                except PingAdminError as exc2:
                    result.error = str(exc2)
                    return result
        self.store.set_prefs(result.tid, rk_ip=settings["rk_ip"], alerts=bool(opts["alerts"]),
                             expiry=bool(opts["expiry"]), servers=opts["servers"] if points else "auto",
                             points=[p["id"] for p in points])
        self.invalidate()
        return result

    async def add_sites(self, sites: list[SiteInput], opts: dict | None = None) -> list[AddResult]:
        opts = opts or self.add_options()
        points = await self.pick_points(opts["servers"]) if opts["servers"] != "auto" else []
        semaphore = asyncio.Semaphore(4)

        async def one(site: SiteInput) -> AddResult:
            async with semaphore:
                try:
                    return await self.add_site(site, opts, points)
                except Exception as exc:  # одна ошибка не должна терять результаты остальных
                    log.exception("Ошибка при добавлении %s", site.url)
                    return AddResult(site=site, error=f"внутренняя ошибка: {exc.__class__.__name__}")

        return list(await asyncio.gather(*(one(site) for site in sites)))

    def find_task(self, tasks: list[dict], url: str) -> dict | None:
        """Задача для того же сайта: сначала точное совпадение адреса, затем по домену."""
        same = self.find_same(tasks, url)
        if same:
            return same
        _, rest = split_for_api(url)
        host = rest.split("/", 1)[0].split(":", 1)[0]
        for task in tasks:
            if task_host(task) == host:
                return task
        return None

    @staticmethod
    def find_same(tasks: list[dict], url: str) -> dict | None:
        """Задача с тем же адресом (хост, порт и путь) — повторно такой сайт не добавляем."""
        target = split_for_api(url)[1].lower().rstrip("/")
        return next((t for t in tasks if task_target(t) == target), None)

    # ------------------------------------------------------------------ изменения
    async def edit(self, tid: int, task: dict | None = None, **params) -> None:
        """edit_task, который не сбрасывает режим РКН.

        ping-admin при изменении задачи без rk_ip ставит режим 0 (РКН + Spamhaus и др.),
        поэтому текущий режим передаём всегда.
        """
        if "rk_ip" not in params:
            if task is None:
                task = next((t for t in self._tasks if t["tid"] == tid), None) or await self.api.task(tid)
            if task is not None:
                params["rk_ip"] = self.rk_mode(task)
        await self.api.edit_task(tid, **params)
        self.invalidate()

    async def set_rk(self, tid: int, enabled: bool, task: dict | None = None) -> None:
        rk_ip = self.rk_mode(task) if task else None
        if rk_ip is None:
            prefs = self.store.get_prefs(tid)
            rk_ip = prefs["rk_ip"] if prefs["rk_ip"] is not None else self.settings()["rk_ip"]
        await self.edit(tid, rk=int(enabled), rk_ip=rk_ip)
        self.store.set_prefs(tid, rk_ip=rk_ip)

    async def set_rk_mode(self, tid: int, mode: int) -> None:
        await self.edit(tid, rk=1, rk_ip=mode)
        self.store.set_prefs(tid, rk_ip=mode)

    def rk_mode(self, task: dict) -> int:
        if task.get("rk_ip") is not None:
            return int(task["rk_ip"])
        prefs = self.store.get_prefs(task["tid"])
        return prefs["rk_ip"] if prefs["rk_ip"] is not None else self.settings()["rk_ip"]

    async def set_period(self, tid: int, minutes: int, task: dict | None = None) -> None:
        if minutes not in PERIODS:
            raise PingAdminError("недопустимая периодичность")
        await self.edit(tid, task, period=minutes)

    async def set_active(self, tid: int, active: bool, task: dict | None = None) -> None:
        await self.edit(tid, task, status=int(active))

    async def delete(self, tid: int) -> None:
        await self.api.del_task(tid)
        self.store.delete_state(tid)
        self.store.delete_prefs(tid)
        self._tasks = [t for t in self._tasks if t["tid"] != tid]

    async def rename(self, tid: int, name: str) -> None:
        await self.edit(tid, nazv=name.strip()[:255])

    # ------------------------------------------------------------------ серверы (точки мониторинга)
    async def points(self) -> list[dict]:
        if not self._points or time.monotonic() - self._points_at > POINTS_MAX_AGE:
            self._points = await self.api.points()
            self._points_at = time.monotonic()
        return self._points

    def point_meta(self, tm_id: str) -> dict:
        point = next((p for p in self._points if p.get("id") == tm_id), None)
        country = point_country(point) if point else ""
        name = html.unescape(str(point.get("name", tm_id))) if point else tm_id
        return {"id": tm_id, "country": country, "name": name, "flag": country_flag(country, tm_id)}

    async def pick_points(self, preset: str) -> list[dict]:
        if preset not in SERVERS or preset == "auto":
            return []
        alive = [p for p in await self.points() if int(p.get("status", 1) or 0) == 1]
        chosen: list[dict] = []

        def take(match, limit: int) -> None:
            taken = 0
            for key in match:
                point = next((p for p in alive if key(p) and p not in chosen), None)
                if point:
                    chosen.append(point)
                    taken += 1
                    if taken >= limit:
                        return

        if preset in ("ru", "rueu"):
            take([lambda p, c=c: html.unescape(str(p.get("name", ""))).startswith(f"Россия, {c}")
                  for c in RU_CITIES] + [lambda p: point_country(p) == "Россия"] * PER_REGION, PER_REGION)
        if preset in ("eu", "rueu"):
            take([lambda p, c=c: point_country(p) == c for c in EU_COUNTRIES], PER_REGION)
        return chosen

    @staticmethod
    def server_params(points: list[dict]) -> dict:
        if not points:
            return {"algoritm": 0}
        return {"algoritm": 2, "tm": ",".join(p["id"] for p in points), "vid2_nw": min(PER_REGION, len(points))}

    async def set_servers(self, tid: int, preset: str, task: dict | None = None) -> list[dict]:
        points = await self.pick_points(preset)
        if preset != "auto" and not points:
            raise PingAdminError("не удалось подобрать точки мониторинга для этого региона")
        await self.edit(tid, task, **self.server_params(points))
        self.store.set_prefs(tid, servers=preset if points else "auto", points=[p["id"] for p in points])
        return points

    # ------------------------------------------------------------------ статистика
    async def stats(self, tid: int) -> dict:
        day, week, month = await asyncio.gather(
            self.api.task_stat(tid, dt_from=self.api_time(timedelta(days=1)), limit=15),
            self.api.task_stat(tid, dt_from=self.api_time(timedelta(days=7)), limit=1),
            self.api.task_stat(tid, dt_from=self.api_time(timedelta(days=30)), limit=1),
        )
        return {
            "uptime_day": day.get("uptime"),
            "uptime_week": week.get("uptime"),
            "uptime_month": month.get("uptime"),
            "logs": sorted(day.get("tasks_logs", []), key=lambda r: str(r.get("data", "")), reverse=True),
        }

    async def region_status(self, tid: int) -> list[dict]:
        """Последний результат каждой выбранной точки за 3 часа: страна, флаг, работает ли."""
        try:
            await self.points()
        except PingAdminError:
            pass
        data = await self.api.task_stat(tid, dt_from=self.api_time(timedelta(hours=3)), limit=60)
        latest: dict[str, dict] = {}
        for row in sorted(data.get("tasks_logs", []), key=lambda r: str(r.get("data", "")), reverse=True):
            key = row.get("tm_id") or row.get("tm") or "?"
            latest.setdefault(key, row)
        order = self.store.get_prefs(tid)["points"]
        result = [{**row, **self.point_meta(str(row.get("tm_id") or ""))} for row in latest.values()]
        return sorted(result, key=lambda r: order.index(r["id"]) if r["id"] in order else 99)

    async def last_error(self, tid: int) -> dict | None:
        try:
            data = await self.api.task_stat(tid, dt_from=self.api_time(timedelta(hours=2)), limit=10)
        except PingAdminError:
            return None
        for row in sorted(data.get("tasks_logs", []), key=lambda r: str(r.get("data", "")), reverse=True):
            if row.get("status") == 0:
                return row
        return None

    # ------------------------------------------------------------------ SSL и домены
    async def ssl_info(self, host: str, max_age: float = SSL_MAX_AGE, port: int | None = None) -> dict:
        key = f"{host}:{port}" if port and port != 443 else host
        cached = self.store.get_expiry("ssl", key)
        if cached and time.time() - cached["checked_at"] < max_age:
            return cached
        res = await checks.check_ssl(host, port or 443, timeout=self.cfg.check_timeout)
        expires_at, info = res.expires_at, res.issuer
        if not expires_at and cached and cached.get("expires_at"):
            # Временная ошибка соединения — помним прежнюю дату, иначе сбросится учёт напоминаний.
            expires_at, info = cached["expires_at"], cached.get("info", "")
        self.store.save_expiry("ssl", key, expires_at=expires_at, info=info, error=res.error)
        return self.store.get_expiry("ssl", key) or {}

    async def domain_info(self, host: str, max_age: float = DOMAIN_MAX_AGE) -> dict:
        domain = checks.registrable_domain(host)
        if not domain:  # IP-адрес — домена нет
            return {}
        cached = self.store.get_expiry("domain", domain)
        if cached and time.time() - cached["checked_at"] < max_age:
            return cached
        res = await checks.check_domain(self.session, host, timeout=self.cfg.check_timeout)
        expires_at, info = res.expires_at, res.registrar
        if not expires_at and cached and cached.get("expires_at"):
            # Временная ошибка WHOIS — оставляем прежнюю дату (и не спрашиваем WHOIS при каждом открытии).
            expires_at, info = cached["expires_at"], cached.get("info", "")
        self.store.save_expiry("domain", domain, expires_at=expires_at, info=info, error=res.error)
        return self.store.get_expiry("domain", domain) or {}

    async def expiry_for_task(self, task: dict, force: bool = False,
                              wait: float = 8.0) -> tuple[dict | None, dict | None]:
        """Сроки SSL и домена. Ждёт не дольше `wait` секунд, дальше проверка идёт в фоне."""
        host = task_host(task)
        scheme = task_scheme(task)
        if not host or scheme is None:
            return None, None
        port = task_port(task)
        domain = checks.registrable_domain(host)
        ssl_key = f"{host}:{port}" if port and port != 443 else host

        def cached() -> tuple[dict | None, dict | None]:
            ssl_res = self.store.get_expiry("ssl", ssl_key) if scheme == "https" else None
            return ssl_res, (self.store.get_expiry("domain", domain) if domain else None)

        async def refresh() -> tuple[dict | None, dict | None]:
            ssl_job = (asyncio.ensure_future(self.ssl_info(host, 0 if force else SSL_MAX_AGE, port))
                       if scheme == "https" else None)
            # WHOIS реестров ограничивает частоту запросов — даже при «проверить сейчас» не чаще раза в час.
            domain_res = await self.domain_info(host, 3600 if force else DOMAIN_MAX_AGE) if domain else None
            return (await ssl_job if ssl_job else None), domain_res

        job = self._inflight.get(host)
        if job is None or job.done():
            job = asyncio.ensure_future(refresh())
            self._inflight[host] = job
            job.add_done_callback(lambda fut, h=host: self._inflight.pop(h, None) if self._inflight.get(h) is fut else None)
            job.add_done_callback(lambda fut: fut.exception() if not fut.cancelled() else None)
        done, _ = await asyncio.wait({job}, timeout=wait)
        if job in done and not job.cancelled() and job.exception() is None:
            return job.result()
        return cached()
