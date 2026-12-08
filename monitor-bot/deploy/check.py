"""Проверка перед запуском: токен бота и ключ ping-admin работают, серверы доступны.

Запуск из папки monitor-bot: .venv/bin/python deploy/check.py
Секреты не печатаются. Код возврата 0 — всё в порядке.
"""
from __future__ import annotations

import asyncio
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent.parent))

import aiohttp  # noqa: E402
from aiogram import Bot  # noqa: E402
from aiogram.client.session.aiohttp import AiohttpSession  # noqa: E402
from aiogram.client.telegram import TelegramAPIServer  # noqa: E402

from bot.config import load_config  # noqa: E402
from bot.pingadmin import PingAdmin  # noqa: E402


async def main() -> int:
    cfg = load_config()
    ok = True

    kwargs = {}
    if cfg.telegram_api_url:
        kwargs["api"] = TelegramAPIServer.from_base(cfg.telegram_api_url)
    if cfg.telegram_proxy:
        kwargs["proxy"] = cfg.telegram_proxy
    bot = Bot(cfg.bot_token, session=AiohttpSession(**kwargs))
    try:
        me = await asyncio.wait_for(bot.get_me(), 30)
        print(f"Telegram: бот @{me.username}")
    except Exception as exc:
        ok = False
        print(f"Telegram: ошибка ({type(exc).__name__}). Неверный токен или api.telegram.org недоступен "
              "с сервера (тогда задайте TELEGRAM_PROXY).")
    finally:
        await bot.session.close()

    async with aiohttp.ClientSession(trust_env=True) as session:
        api = PingAdmin(cfg.api_key, session, cfg.pingadmin_url, cfg.pingadmin_input_encoding)
        try:
            balance = await api.balance()
            print(f"ping-admin: ключ принят, баланс {balance:.2f} $")
        except Exception as exc:
            ok = False
            print(f"ping-admin: ошибка ({type(exc).__name__}). Проверьте PING_ADMIN_API_KEY.")

    if not cfg.admin_ids:
        print("ADMIN_IDS пуст: бот ответит на /start вашим ID, впишите его в .env.")
    return 0 if ok else 1


if __name__ == "__main__":
    sys.exit(asyncio.run(main()))
