"""Поддельные серверы Telegram Bot API и ping-admin API для тестов."""
from __future__ import annotations

import asyncio
import itertools
import json
import time
from urllib.parse import parse_qsl

from aiohttp import web


class FakePingAdmin:
    """Имитирует https://ping-admin.com/?a=api&sa=... по документации."""

    def __init__(self, api_key: str = "test-key"):
        self.api_key = api_key
        self.calls: list[dict] = []
        self.raw_queries: list[str] = []
        self.balance = 12.5
        self.next_tid = itertools.count(100)
        self.reject_without_nerab: set[str] = set()
        self.fail = False
        self.tasks: dict[int, dict] = {
            1: self._task(1, "example.com", "https (head)", nazv="Магазин", rk=1, rk_log_data="2026-12-08 11:00:00"),
            2: self._task(2, "down.example.net", "http (get)", log_status=0, rk=0),
        }
        self.logs: dict[int, list[dict]] = {}
        self.points = [
            {"id": "ru20", "name": "Россия, Москва, центр 1", "name_en": "Russia, Moscow, center 1", "status": 1},
            {"id": "ru30", "name": "Россия, Санкт-Петербург, центр 1", "name_en": "St Petersburg", "status": 1},
            {"id": "ru40", "name": "Россия, Екатеринбург, восток", "name_en": "Ekaterinburg", "status": 1},
            {"id": "de2", "name": "Германия, Франкфурт-на-Майне 1", "name_en": "Frankfurt", "status": 1},
            {"id": "ru99", "name": "Россия, Москва, юг 3", "name_en": "Moscow south", "status": 0},
        ]

    @staticmethod
    def _task(tid, name, tip, *, nazv="", status=1, log_status=1, rk=0, rk_log_status=1, rk_log_data=None,
              sb=0, sb_log_status=1, period=5):
        return {
            "tid": tid, "name": name, "nazv": nazv, "tip": tip, "period": period, "period_error": 0,
            "status": status, "log_status": log_status, "log_data": "2026-12-08 10:00:00",
            "last_data": "2026-12-08 12:00:00", "rk": rk, "rk_ip": 3 if rk else 0, "rk_log_status": rk_log_status,
            "rk_log_data": rk_log_data, "sb": sb, "sb_log_status": sb_log_status, "sb_log_data": None,
            "uptime_w": 10000, "uptime_nw": 10, "rrd": 1,
        }

    def app(self) -> web.Application:
        app = web.Application()
        app.router.add_get("/", self.handle)
        return app

    async def handle(self, request: web.Request) -> web.Response:
        raw = request.query_string
        self.raw_queries.append(raw)
        params = dict(parse_qsl(raw, encoding="cp1251"))
        self.calls.append(params)
        if self.fail:
            return web.Response(status=502, text="bad gateway")
        if params.get("a") != "api":
            return web.Response(text="<html>not api</html>")
        if params.get("api_key") != self.api_key:
            return web.json_response([{"error": "Неверный ключ API"}])
        sa = params.get("sa")
        if sa == "balance":
            return web.json_response([{"balance": self.balance}])
        if sa == "tasks":
            if params.get("task_id"):
                task = self.tasks.get(int(params["task_id"]))
                return web.json_response([task] if task else [])
            return web.json_response(list(self.tasks.values()))
        if sa == "task_stat":
            logs = self.logs.get(int(params["id"]), [])
            return web.json_response([{"tasks_logs": logs[: int(params.get("limit", 10))], "uptime": "99.50",
                                       "uptime_nw": 3}])
        if sa == "tm":
            return web.json_response(self.points)
        if sa == "new_task":
            if params.get("url") in self.reject_without_nerab and params.get("nerab") != "1":
                return web.json_response([{"error": "Сервис не работает в момент добавления"}])
            tid = next(self.next_tid)
            scheme, method = (params.get("tip", "http").split("_") + ["head"])[:2]
            self.tasks[tid] = self._task(tid, params["url"], f"{scheme} ({method})", nazv=params.get("nazv", ""),
                                         rk=int(params.get("rk", 0)), sb=int(params.get("sb", 0)),
                                         period=int(params.get("period", 5)))
            return web.json_response([{"tid": str(tid)}])
        if sa == "edit_task":
            task = self.tasks.get(int(params["id"]))
            if not task:
                return web.json_response([{"error": "Задача не найдена"}])
            for key in ("rk", "rk_ip", "sb", "period", "status"):
                if key in params:
                    task[key] = int(params[key])
            return web.json_response([{"status": "OK"}])
        if sa == "del_task":
            if self.tasks.pop(int(params["id"]), None) is None:
                return web.json_response([{"error": "Задача не найдена"}])
            return web.json_response([{"status": "OK"}])
        return web.json_response([{"error": "unknown method"}])


class FakeTelegram:
    """Минимальный Bot API: getUpdates/sendMessage/editMessageText/answerCallbackQuery и т.п."""

    def __init__(self, token: str = "123:TEST"):
        self.token = token
        self.updates: asyncio.Queue = asyncio.Queue()
        self.sent: list[dict] = []  # все исходящие вызовы
        self.messages: dict[int, dict] = {}
        self._update_id = itertools.count(1)
        self._message_id = itertools.count(1000)
        self._cb_id = itertools.count(1)
        self.bot_user = {"id": 999, "is_bot": True, "first_name": "Monitor", "username": "monitor_test_bot"}

    def app(self) -> web.Application:
        app = web.Application()
        app.router.add_post("/bot{token}/{method}", self.handle)
        return app

    # ----------------------------------------------------------- помощники для тестов
    def user(self, user_id: int) -> dict:
        return {"id": user_id, "is_bot": False, "first_name": f"U{user_id}"}

    def push_text(self, user_id: int, text: str) -> None:
        msg = {"message_id": next(self._message_id), "date": int(time.time()),
               "chat": {"id": user_id, "type": "private"}, "from": self.user(user_id), "text": text}
        if text.startswith("/"):
            msg["entities"] = [{"type": "bot_command", "offset": 0, "length": len(text.split()[0])}]
        self.updates.put_nowait({"update_id": next(self._update_id), "message": msg})

    def push_callback(self, user_id: int, message: dict, data: str) -> None:
        self.updates.put_nowait({
            "update_id": next(self._update_id),
            "callback_query": {"id": str(next(self._cb_id)), "from": self.user(user_id), "chat_instance": "ci",
                               "data": data, "message": message},
        })

    def outgoing(self, method: str | None = None) -> list[dict]:
        return [c for c in self.sent if method is None or c["method"] == method]

    def texts(self) -> list[str]:
        return [c["text"] for c in self.sent if c["method"] in ("sendMessage", "editMessageText")]

    def last_markup_message(self) -> dict:
        for call in reversed(self.sent):
            if call["method"] in ("sendMessage", "editMessageText") and call.get("reply_markup", {}).get(
                    "inline_keyboard"):
                return self.messages[call["message_id"]]
        raise AssertionError("нет сообщений с inline-клавиатурой")

    @staticmethod
    def buttons(message: dict) -> dict[str, str]:
        result = {}
        for row in (message.get("reply_markup") or {}).get("inline_keyboard", []):
            for btn in row:
                result[btn["text"]] = btn.get("callback_data", "")
        return result

    # ----------------------------------------------------------- сервер
    async def handle(self, request: web.Request) -> web.Response:
        method = request.match_info["method"]
        form = dict(await request.post())
        data: dict = {}
        for key, value in form.items():
            value = value if isinstance(value, str) else value.decode()
            try:
                data[key] = json.loads(value) if key in ("reply_markup", "allowed_updates", "commands",
                                                          "link_preview_options") else value
            except json.JSONDecodeError:
                data[key] = value
        if method == "getMe":
            flags = ("can_join_groups", "can_read_all_group_messages", "supports_guest_queries",
                     "supports_inline_queries", "needs_inline_query_location", "can_connect_to_business",
                     "has_main_web_app", "has_topics_enabled", "allows_users_to_create_topics", "has_topic_sidebar",
                     "can_manage_bots", "supports_join_request_queries")
            return self.ok({**self.bot_user, **{flag: False for flag in flags}})
        if method == "getUpdates":
            timeout = float(data.get("timeout", 0) or 0)
            items = []
            try:
                items.append(await asyncio.wait_for(self.updates.get(), timeout=min(timeout, 1.0) or 0.05))
            except asyncio.TimeoutError:
                pass
            while not self.updates.empty():
                items.append(self.updates.get_nowait())
            return self.ok(items)
        if method in ("sendMessage", "editMessageText", "editMessageReplyMarkup"):
            chat_id = int(data.get("chat_id", 0))
            if method == "sendMessage":
                message_id = next(self._message_id)
                msg = {"message_id": message_id, "date": int(time.time()), "chat": {"id": chat_id, "type": "private"},
                       "from": self.bot_user, "text": data.get("text", "")}
            else:
                message_id = int(data["message_id"])
                msg = dict(self.messages.get(message_id) or {
                    "message_id": message_id, "date": int(time.time()), "chat": {"id": chat_id, "type": "private"},
                    "from": self.bot_user, "text": ""})
                if "text" in data:
                    msg["text"] = data["text"]
            # Как и настоящий Telegram, в сообщении возвращаем только inline-клавиатуру.
            markup = data.get("reply_markup")
            if isinstance(markup, dict) and "inline_keyboard" in markup:
                msg["reply_markup"] = markup
            elif method in ("editMessageText", "editMessageReplyMarkup"):
                msg.pop("reply_markup", None)
            self.messages[message_id] = msg
            self.sent.append({"method": method, "message_id": message_id, **data})
            return self.ok(msg)
        self.sent.append({"method": method, **data})
        return self.ok(True)

    @staticmethod
    def ok(result) -> web.Response:
        return web.json_response({"ok": True, "result": result})
