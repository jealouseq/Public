"""Сборка и запуск бота."""
from __future__ import annotations

import asyncio
import logging
from typing import Any, Awaitable, Callable

import aiohttp
from aiogram import BaseMiddleware, Bot, Dispatcher
from aiogram.client.default import DefaultBotProperties
from aiogram.client.session.aiohttp import AiohttpSession
from aiogram.client.telegram import TelegramAPIServer
from aiogram.enums import ParseMode
from aiogram.fsm.storage.memory import MemoryStorage
from aiogram.types import BotCommand, CallbackQuery, Message, TelegramObject

from . import handlers
from .config import Config, load_config
from .icons import IconMiddleware, Icons
from .monitor import Monitor
from .pingadmin import PingAdmin
from .service import Service
from .storage import Storage

log = logging.getLogger("bot")

COMMANDS = [
    BotCommand(command="sites", description="Мои сайты"),
    BotCommand(command="add", description="Добавить сайт"),
    BotCommand(command="check", description="Проверить адрес сейчас"),
    BotCommand(command="report", description="Сводка"),
    BotCommand(command="balance", description="Баланс ping-admin"),
    BotCommand(command="settings", description="Настройки новых сайтов"),
    BotCommand(command="icons", description="Иконки"),
    BotCommand(command="help", description="Помощь"),
    BotCommand(command="cancel", description="Отменить действие"),
]


class AccessMiddleware(BaseMiddleware):
    """Пускает только пользователей из ADMIN_IDS. Остальным сообщает их ID."""

    def __init__(self, admin_ids: set[int]):
        self.admin_ids = admin_ids

    async def __call__(self, handler: Callable[[TelegramObject, dict[str, Any]], Awaitable[Any]],
                       event: TelegramObject, data: dict[str, Any]) -> Any:
        user = data.get("event_from_user")
        if user is not None and user.id in self.admin_ids:
            return await handler(event, data)
        user_id = user.id if user else "?"
        log.warning("Отклонён запрос от пользователя %s", user_id)
        if isinstance(event, Message) and event.chat.type == "private":
            await event.answer(
                "⛔ Доступ закрыт.\n"
                f"Ваш Telegram ID: <code>{user_id}</code>\n"
                "Если это ваш бот — добавьте этот ID в ADMIN_IDS в файле .env и перезапустите бота."
            )
        elif isinstance(event, CallbackQuery):
            await event.answer("⛔ Доступ закрыт", show_alert=True)
        return None


def build(cfg: Config, session: aiohttp.ClientSession) -> tuple[Bot, Dispatcher, Monitor]:
    store = Storage(cfg.db_path)
    api = PingAdmin(cfg.api_key, session, cfg.pingadmin_url, cfg.pingadmin_input_encoding)
    svc = Service(cfg, api, store, session)

    tg_session_kwargs: dict[str, Any] = {}
    if cfg.telegram_api_url:
        tg_session_kwargs["api"] = TelegramAPIServer.from_base(cfg.telegram_api_url)
    if cfg.telegram_proxy:
        tg_session_kwargs["proxy"] = cfg.telegram_proxy
    bot = Bot(
        cfg.bot_token,
        session=AiohttpSession(**tg_session_kwargs) if tg_session_kwargs else None,
        default=DefaultBotProperties(parse_mode=ParseMode.HTML, link_preview_is_disabled=True),
    )
    icons = Icons(store, cfg.icon_packs)
    bot.session.middleware(IconMiddleware(icons))

    dp = Dispatcher(storage=MemoryStorage())
    access = AccessMiddleware(cfg.admin_ids)
    dp.message.outer_middleware(access)
    dp.callback_query.outer_middleware(access)
    dp.include_router(handlers.router)
    dp.startup.register(on_startup)

    monitor = Monitor(svc, bot, cfg.alert_chat_ids or sorted(cfg.admin_ids), fallback_ids=sorted(cfg.admin_ids))
    dp["svc"] = svc
    dp["monitor"] = monitor
    dp["icons"] = icons
    return bot, dp, monitor


async def on_startup(bot: Bot, icons: Icons) -> None:
    if icons.packs:
        await icons.load(bot)
        loaded = [f"{p['name']}: {p['count']}" for p in icons.pack_info if "count" in p]
        log.info("Иконки: %s", ", ".join(loaded) or "наборы не загрузились — используются ID по умолчанию")
    try:
        await bot.set_my_commands(COMMANDS)
    except Exception as exc:  # не критично
        log.warning("Не удалось установить список команд: %s", exc)


async def run(cfg: Config | None = None) -> None:
    cfg = cfg or load_config()
    if not cfg.admin_ids:
        log.warning("ADMIN_IDS пуст: бот никого не пустит. Напишите боту /start — он покажет ваш ID.")
    async with aiohttp.ClientSession(trust_env=True) as session:
        bot, dp, monitor = build(cfg, session)
        monitor_task = asyncio.create_task(monitor.run(), name="monitor")
        try:
            await dp.start_polling(bot, allowed_updates=dp.resolve_used_update_types(), handle_signals=True)
        finally:
            monitor_task.cancel()
            try:
                await monitor_task
            except (asyncio.CancelledError, Exception):
                pass
            await bot.session.close()


def main() -> None:
    logging.basicConfig(level=logging.INFO, format="%(asctime)s %(levelname)s %(name)s: %(message)s")
    logging.getLogger("aiogram.event").setLevel(logging.WARNING)
    try:
        asyncio.run(run())
    except KeyboardInterrupt:
        pass
