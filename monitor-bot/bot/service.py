"""Бизнес-логика бота: общая для обработчиков Telegram и фонового монитора."""
from __future__ import annotations

import asyncio
import logging
import time
from dataclasses import dataclass
from datetime import datetime, timedelta
from zoneinfo import ZoneInfo

import aiohttp

from . import checks
from .config import Config
from .costs import task_daily_cost
from .pingadmin import PERIODS, PingAdmin, PingAdminError
from .sites import SiteInput, split_for_api, task_host, task_scheme
from .storage import Storage

log = logging.getLogger(__name__)

SSL_MAX_AGE = 6 * 3600
DOMAIN_MAX_AGE = 24 * 3600

# Порядок поиска точек мониторинга для режима «проверять из России».
REGION_PREFERENCES = (
    ("Россия, Москва",),
    ("Россия, Санкт-Петербург",),
    ("Россия, Екатеринбург", "Россия, Новосибирск", "Россия, Казань", "Россия"),
    ("Германия, Франкфурт", "Нидерланды, Амстердам", "Финляндия", "Германия", "Нидерланды"),
)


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
        self._tasks: list[dict] = []
        self._tasks_at = 0.0
        self._tasks_lock = asyncio.Lock()
        self._inflight: dict[str, asyncio.Future] = {}

    # ------------------------------------------------------------------ настройки
    def settings(self) -> dict:
        defaults = {
            "period": self.cfg.default_period,
            "method": self.cfg.default_method,
            "rk": self.cfg.default_rk,
            "rk_ip": self.cfg.default_rk_ip,
            "sb": self.cfg.default_sb,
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
                       or (int(task.get("rk") or 0) == 1 and int(task.get("rk_log_status", 1)) == 0)
                       or (int(task.get("sb") or 0) == 1 and int(task.get("sb_log_status", 1)) == 0))
            return 0 if problem else 1

        # Сначала проблемные (🔴/🚫/🦠), затем работающие, в конце — на паузе.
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
        return max(1, len(prefs["points"])) if prefs["regions"] else 1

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

    async def add_site(self, site: SiteInput) -> AddResult:
        settings = self.settings()
        scheme, method = await self._probe(site)
        _, rest = split_for_api(site.url)
        tip = scheme + ("_get" if method == "get" else "")
        params = {
            "url": rest,
            "tip": tip,
            "nazv": site.name or None,
            "period": settings["period"],
            "rk": int(bool(settings["rk"])),
            "rk_ip": settings["rk_ip"] if settings["rk"] else None,
            "sb": int(bool(settings["sb"])),
            "test_https": int(bool(settings["ssl"]) and scheme == "https"),
            "test_redirect": 1,
            "graph": 1,
            "mails": ",".join(self.cfg.notify_mails) or None,
            "ims": ",".join(self.cfg.notify_ims) or None,
        }
        result = AddResult(site=site, tip=tip)
        try:
            result.tid = await self.api.new_task(**params)
        except PingAdminError as exc:
            if exc.transient:
                result.error = str(exc)
                return result
            # Если сайт не отвечает в момент добавления, API требует nerab=1.
            try:
                result.tid = await self.api.new_task(**params, nerab=1)
            except PingAdminError as exc2:
                result.error = str(exc2)
                return result
        self.store.set_prefs(result.tid, rk_ip=settings["rk_ip"])
        self.invalidate()
        return result

    async def add_sites(self, sites: list[SiteInput]) -> list[AddResult]:
        semaphore = asyncio.Semaphore(4)

        async def one(site: SiteInput) -> AddResult:
            async with semaphore:
                return await self.add_site(site)

        return list(await asyncio.gather(*(one(site) for site in sites)))

    def find_task(self, tasks: list[dict], url: str) -> dict | None:
        _, rest = split_for_api(url)
        host = rest.split("/", 1)[0].split(":", 1)[0]
        for task in tasks:
            if task_host(task) == host:
                return task
        return None

    # ------------------------------------------------------------------ изменения
    async def set_rk(self, tid: int, enabled: bool) -> None:
        prefs = self.store.get_prefs(tid)
        rk_ip = prefs["rk_ip"] if prefs["rk_ip"] is not None else self.settings()["rk_ip"]
        await self.api.edit_task(tid, rk=int(enabled), rk_ip=rk_ip)
        self.store.set_prefs(tid, rk_ip=rk_ip)

    async def set_rk_mode(self, tid: int, mode: int) -> None:
        await self.api.edit_task(tid, rk=1, rk_ip=mode)
        self.store.set_prefs(tid, rk_ip=mode)

    def rk_mode(self, task: dict) -> int:
        if task.get("rk_ip") is not None:
            return int(task["rk_ip"])
        prefs = self.store.get_prefs(task["tid"])
        return prefs["rk_ip"] if prefs["rk_ip"] is not None else self.settings()["rk_ip"]

    async def set_sb(self, tid: int, enabled: bool) -> None:
        await self.api.edit_task(tid, sb=int(enabled))

    async def set_period(self, tid: int, minutes: int) -> None:
        if minutes not in PERIODS:
            raise PingAdminError("недопустимая периодичность")
        await self.api.edit_task(tid, period=minutes)

    async def set_active(self, tid: int, active: bool) -> None:
        await self.api.edit_task(tid, status=int(active))

    async def delete(self, tid: int) -> None:
        await self.api.del_task(tid)
        self.store.delete_state(tid)
        self.store.delete_prefs(tid)
        self._tasks = [t for t in self._tasks if t["tid"] != tid]

    async def pick_points(self) -> list[dict]:
        points = [p for p in await self.api.points() if int(p.get("status", 1) or 0) == 1]
        if self.cfg.region_points:
            by_id = {p["id"]: p for p in points}
            return [by_id[i] for i in self.cfg.region_points if i in by_id]
        chosen: list[dict] = []
        for prefixes in REGION_PREFERENCES:
            for prefix in prefixes:
                found = next((p for p in points if str(p.get("name", "")).startswith(prefix) and p not in chosen), None)
                if found:
                    chosen.append(found)
                    break
        return chosen

    async def set_regions(self, tid: int, enabled: bool) -> list[dict]:
        if not enabled:
            await self.api.edit_task(tid, algoritm=0)
            self.store.set_prefs(tid, regions=0, points=[])
            return []
        points = await self.pick_points()
        if not points:
            raise PingAdminError("не удалось получить список точек мониторинга")
        await self.api.edit_task(tid, algoritm=1, tm=",".join(p["id"] for p in points))
        self.store.set_prefs(tid, regions=1, points=[p["id"] for p in points])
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
            "logs": day.get("tasks_logs", []),
        }

    async def region_status(self, tid: int) -> list[dict]:
        data = await self.api.task_stat(tid, dt_from=self.api_time(timedelta(hours=3)), limit=60)
        latest: dict[str, dict] = {}
        for row in sorted(data.get("tasks_logs", []), key=lambda r: str(r.get("data", "")), reverse=True):
            key = row.get("tm_id") or row.get("tm") or "?"
            latest.setdefault(key, row)
        return list(latest.values())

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
    async def ssl_info(self, host: str, max_age: float = SSL_MAX_AGE) -> dict:
        cached = self.store.get_expiry("ssl", host)
        if cached and time.time() - cached["checked_at"] < max_age:
            return cached
        res = await checks.check_ssl(host, timeout=self.cfg.check_timeout)
        self.store.save_expiry("ssl", host, expires_at=res.expires_at, info=res.issuer, error=res.error)
        return self.store.get_expiry("ssl", host) or {}

    async def domain_info(self, host: str, max_age: float = DOMAIN_MAX_AGE) -> dict:
        domain = checks.registrable_domain(host)
        cached = self.store.get_expiry("domain", domain)
        if cached and time.time() - cached["checked_at"] < max_age:
            return cached
        res = await checks.check_domain(self.session, host, timeout=self.cfg.check_timeout)
        if res.error and cached and cached.get("expires_at"):
            # Временная ошибка WHOIS — оставляем прежнюю дату.
            return cached
        self.store.save_expiry("domain", domain, expires_at=res.expires_at, info=res.registrar, error=res.error)
        return self.store.get_expiry("domain", domain) or {}

    async def expiry_for_task(self, task: dict, force: bool = False,
                              wait: float = 8.0) -> tuple[dict | None, dict | None]:
        """Сроки SSL и домена. Ждёт не дольше `wait` секунд, дальше проверка идёт в фоне."""
        host = task_host(task)
        scheme = task_scheme(task)
        if not host or scheme is None:
            return None, None
        domain = checks.registrable_domain(host)

        def cached() -> tuple[dict | None, dict | None]:
            ssl_res = self.store.get_expiry("ssl", host) if scheme == "https" else None
            return ssl_res, self.store.get_expiry("domain", domain)

        async def refresh() -> tuple[dict | None, dict | None]:
            ssl_coro = self.ssl_info(host, 0 if force else SSL_MAX_AGE) if scheme == "https" else None
            domain_coro = self.domain_info(host, 0 if force else DOMAIN_MAX_AGE)
            if ssl_coro is None:
                return None, await domain_coro
            ssl_res, domain_res = await asyncio.gather(ssl_coro, domain_coro)
            return ssl_res, domain_res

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
