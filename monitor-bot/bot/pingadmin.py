"""Асинхронный клиент API ping-admin.com.

Документация: https://ping-admin.com/texts/60.html
Все методы вызываются как https://ping-admin.com/?a=api&sa=<метод>&api_key=...;
ответ — JSON-массив. Параметр enc=utf8 включает UTF-8 в ответе. Текст во входных
параметрах (название задачи) сервис ожидает в Windows-1251.
"""
from __future__ import annotations

import json
import logging
from typing import Any
from urllib.parse import urlencode

import aiohttp
from yarl import URL

log = logging.getLogger(__name__)

# Значения периодичности проверки (минуты), которые принимает API.
PERIODS = (1, 2, 3, 4, 5, 6, 10, 15, 20, 30, 60)

# Режимы проверки по чёрным спискам (параметр rk_ip), подписи для интерфейса.
RK_MODES: dict[int, str] = {
    3: "РКН: домен, IP и страницы",
    2: "РКН: домен и страницы (без IP)",
    12: "РКН: только домен",
    0: "РКН (домен, IP, страницы) + Spamhaus и др.",
    1: "РКН без IP + Spamhaus и др.",
    11: "РКН только домен + Spamhaus и др.",
}


class PingAdminError(Exception):
    """Ошибка API ping-admin. transient=True — сеть/сервер, можно повторить позже."""

    def __init__(self, message: str, *, transient: bool = False):
        super().__init__(message)
        self.transient = transient


def _as_int(value: Any, default: int = 0) -> int:
    try:
        return int(value)
    except (TypeError, ValueError):
        return default


def _find_error(data: Any) -> str | None:
    items: list[Any]
    if isinstance(data, dict):
        items = [data]
    elif isinstance(data, list):
        items = [x for x in data if isinstance(x, dict)][:1]
    else:
        return None
    for item in items:
        for key in ("error", "err", "errors", "error_text", "message", "msg"):
            if item.get(key):
                return str(item[key])
    return None


class PingAdmin:
    def __init__(
        self,
        api_key: str,
        session: aiohttp.ClientSession,
        base_url: str = "https://ping-admin.com/",
        input_encoding: str = "cp1251",
        timeout: float = 30,
    ):
        self._key = api_key
        self._session = session
        self._base = base_url if base_url.endswith("/") else base_url + "/"
        self._enc = input_encoding
        self._timeout = aiohttp.ClientTimeout(total=timeout)

    # ------------------------------------------------------------------ низкий уровень
    async def call(self, method: str, **params: Any) -> Any:
        query: dict[str, Any] = {"a": "api", "sa": method, "api_key": self._key, "enc": "utf8"}
        for key, value in params.items():
            if value is None:
                continue
            if isinstance(value, bool):
                value = int(value)
            elif isinstance(value, (list, tuple, set)):
                value = ",".join(str(v) for v in value)
            query[key] = value
        # Символы вне cp1251 (эмодзи, казахские буквы) уходят как &#NNNN; — ping-admin хранит их как HTML.
        url = URL(self._base + "?" + urlencode(query, encoding=self._enc, errors="xmlcharrefreplace"), encoded=True)
        try:
            async with self._session.get(url, timeout=self._timeout) as resp:
                raw = await resp.read()
                status = resp.status
        except (aiohttp.ClientError, TimeoutError) as exc:
            # Не включаем URL в текст ошибки: в нём api_key.
            raise PingAdminError(f"нет связи с ping-admin ({type(exc).__name__})", transient=True) from None
        if status >= 500:
            raise PingAdminError(f"ping-admin ответил HTTP {status}", transient=True)
        if status >= 400:
            raise PingAdminError(f"ping-admin ответил HTTP {status}")

        try:
            text = raw.decode("utf-8")
        except UnicodeDecodeError:
            text = raw.decode("cp1251", errors="replace")
        text = text.strip().lstrip("﻿")
        if not text:
            return None
        try:
            data = json.loads(text)
        except json.JSONDecodeError:
            raise PingAdminError(f"неожиданный ответ ping-admin: {text[:300]}") from None
        error = _find_error(data)
        if error:
            raise PingAdminError(error)
        return data

    @staticmethod
    def _first(data: Any) -> dict:
        if isinstance(data, list) and data and isinstance(data[0], dict):
            return data[0]
        if isinstance(data, dict):
            return data
        return {}

    # ------------------------------------------------------------------ методы API
    async def balance(self) -> float:
        first = self._first(await self.call("balance"))
        if "balance" not in first:
            raise PingAdminError("в ответе нет баланса")
        return float(first["balance"])

    # Значения по умолчанию для пустых/null-полей: «работает», «не найден», «выключено».
    _TASK_INT_DEFAULTS = {"status": 1, "log_status": 1, "period": 5, "period_error": 0, "sb": 0,
                          "sb_log_status": 1, "rk": 0, "rk_log_status": 1, "uptime_w": 0, "uptime_nw": 0, "rrd": 0}

    async def tasks(self, task_id: int | None = None) -> list[dict]:
        data = await self.call("tasks", task_id=task_id)
        if not isinstance(data, list):
            # Пустой ответ или незнакомый формат ошибки нельзя принимать за «задач нет»:
            # монитор забыл бы все состояния и пропустил бы падения.
            raise PingAdminError("список задач пришёл в неожиданном формате", transient=True)
        result = []
        for item in data:
            if isinstance(item, dict) and "tid" in item:
                item = dict(item)
                item["tid"] = _as_int(item["tid"])
                for key, default in self._TASK_INT_DEFAULTS.items():
                    item[key] = _as_int(item.get(key), default) if item.get(key) not in (None, "") else default
                if item.get("rk_ip") not in (None, ""):
                    item["rk_ip"] = _as_int(item["rk_ip"], 0)
                else:
                    item.pop("rk_ip", None)
                for key in ("log_data", "last_data", "rk_log_data", "sb_log_data"):
                    if not item.get(key) or str(item[key]).startswith("0000-00-00"):
                        item[key] = None
                result.append(item)
        if data and not result:
            raise PingAdminError("список задач пришёл в неожиданном формате", transient=True)
        return result

    async def task(self, task_id: int) -> dict | None:
        items = await self.tasks(task_id)
        for item in items:
            if item["tid"] == task_id:
                return item
        return None

    async def task_stat(self, task_id: int, dt_from: str | None = None, dt_to: str | None = None,
                        limit: int = 10, tm: str | None = None) -> dict:
        data = await self.call("task_stat", id=task_id, dt_from=dt_from, dt_to=dt_to,
                               limit=max(1, min(100, limit)), tm=tm)
        first = self._first(data)
        logs = first.get("tasks_logs") or []
        for row in logs:
            row["status"] = _as_int(row.get("status"), 1)
        first["tasks_logs"] = logs
        return first

    async def graph(self, task_id: int, dt_from: str | None = None, dt_to: str | None = None,
                    limit: int | None = None, tm: str | None = None) -> list[dict]:
        data = await self.call("task_graph_stat", id=task_id, dt_from=dt_from, dt_to=dt_to,
                               limit=limit, notnull=1, tm=tm)
        return data if isinstance(data, list) else []

    async def points(self) -> list[dict]:
        data = await self.call("tm")
        return [p for p in data if isinstance(p, dict) and p.get("id")] if isinstance(data, list) else []

    async def new_task(self, **params: Any) -> int:
        if "nazv" in params and params["nazv"]:
            params["nazv"] = str(params["nazv"])[:255]
        first = self._first(await self.call("new_task", **params))
        tid = _as_int(first.get("tid"), 0)
        if not tid:
            raise PingAdminError("ping-admin не вернул ID новой задачи")
        return tid

    async def edit_task(self, task_id: int, **params: Any) -> None:
        if "nazv" in params and params["nazv"]:
            params["nazv"] = str(params["nazv"])[:255]
        first = self._first(await self.call("edit_task", id=task_id, **params))
        if str(first.get("status", "")).upper() != "OK":
            raise PingAdminError("ping-admin не подтвердил изменение задачи")

    async def del_task(self, task_id: int) -> None:
        first = self._first(await self.call("del_task", id=task_id))
        if str(first.get("status", "")).upper() != "OK":
            raise PingAdminError("ping-admin не подтвердил удаление задачи")
