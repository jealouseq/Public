"""Сквозные тесты: настоящий диспетчер бота против поддельных Telegram и ping-admin."""
from __future__ import annotations

import asyncio
import logging
import time
from types import SimpleNamespace

import aiohttp
import pytest
import pytest_asyncio
from aiohttp import web

from bot import app as app_mod
from bot import checks, handlers
from bot.checks import DomainResult, HttpResult, SslResult
from bot.config import Config

from .fakes import FakePingAdmin, FakeTelegram

ADMIN = 111
STRANGER = 222


async def wait_until(predicate, timeout: float = 5.0, what: str = ""):
    deadline = time.monotonic() + timeout
    while time.monotonic() < deadline:
        result = predicate()
        if result:
            return result
        await asyncio.sleep(0.03)
    raise AssertionError(f"не дождались: {what}")


def find_text(tg: FakeTelegram, needle: str, start: int = 0):
    return next((t for t in tg.texts()[start:] if needle in t), None)


def api_calls(pa: FakePingAdmin, method: str) -> list[dict]:
    return [c for c in pa.calls if c.get("sa") == method]


@pytest_asyncio.fixture
async def env(tmp_path, monkeypatch, caplog):
    caplog.set_level(logging.WARNING)
    pa, tg = FakePingAdmin(), FakeTelegram()
    runners = []

    async def serve(application: web.Application) -> str:
        runner = web.AppRunner(application)
        await runner.setup()
        site = web.TCPSite(runner, "127.0.0.1", 0)
        await site.start()
        runners.append(runner)
        return f"http://127.0.0.1:{site._server.sockets[0].getsockname()[1]}"

    pa_url = await serve(pa.app())
    tg_url = await serve(tg.app())

    async def fake_ssl(host, port=443, timeout=15):
        return SslResult(host=host, expires_at=time.time() + 5 * 86400 + 3600, issuer="Test CA")

    async def fake_domain(session, host, timeout=15):
        return DomainResult(checks.registrable_domain(host), expires_at=time.time() + 20 * 86400 + 3600,
                            registrar="TEST-REG", source="test")

    async def fake_http(session, url, timeout=15, method="GET"):
        return HttpResult(url=url, ok=True, status=200, final_url=url, elapsed=0.12, title="Hello", ips=["1.2.3.4"])

    monkeypatch.setattr(checks, "check_ssl", fake_ssl)
    monkeypatch.setattr(checks, "check_domain", fake_domain)
    monkeypatch.setattr(handlers, "check_http", fake_http)

    cfg = Config(bot_token=tg.token, api_key=pa.api_key, admin_ids={ADMIN}, db_path=str(tmp_path / "bot.db"),
                 pingadmin_url=pa_url + "/", telegram_api_url=tg_url, default_method="head", daily_report_hour=-1)
    session = aiohttp.ClientSession()
    bot, dp, monitor = app_mod.build(cfg, session)
    polling = asyncio.create_task(dp.start_polling(bot, handle_signals=False, polling_timeout=1))
    await wait_until(lambda: any(c["method"] == "deleteWebhook" for c in tg.sent) or tg.updates.empty(), 3)
    ns = SimpleNamespace(pa=pa, tg=tg, bot=bot, dp=dp, monitor=monitor, svc=dp["svc"], cfg=cfg)
    try:
        yield ns
    finally:
        try:
            await dp.stop_polling()
        except RuntimeError:
            pass
        polling.cancel()
        try:
            await polling
        except (asyncio.CancelledError, Exception):
            pass
        await bot.session.close()
        await session.close()
        for runner in runners:
            await runner.cleanup()
        handlers.router._parent_router = None  # один и тот же роутер подключается к новому диспетчеру в каждом тесте
    records = caplog.get_records("setup") + caplog.get_records("call") + caplog.records
    errors = [r for r in records if r.levelno >= logging.ERROR]
    assert not errors, "ошибки в логе: " + "; ".join(r.getMessage()[:300] for r in errors)


async def open_list(env) -> dict:
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "📋 Мои сайты")
    await wait_until(lambda: find_text(env.tg, "Сайты (", start), what="список сайтов")
    return env.tg.last_markup_message()


async def click(env, message: dict, label_part: str, expect: str | None = None) -> dict:
    buttons = env.tg.buttons(message)
    label = next((b for b in buttons if label_part in b), None)
    assert label, f"нет кнопки «{label_part}» среди {list(buttons)}"
    start = len(env.tg.sent)
    env.tg.push_callback(ADMIN, message, buttons[label])
    await wait_until(lambda: any(c["method"] == "answerCallbackQuery" for c in env.tg.sent[start:]), what="ответ")
    if expect:
        await wait_until(lambda: any(expect in c.get("text", "") for c in env.tg.sent[start:]
                                     if c["method"] in ("sendMessage", "editMessageText")), what=expect)
    return env.tg.messages[message["message_id"]]


async def test_stranger_gets_access_denied_with_id(env):
    env.tg.push_text(STRANGER, "/start")
    text = await wait_until(lambda: find_text(env.tg, "Доступ закрыт"), what="отказ")
    assert str(STRANGER) in text
    assert not env.pa.calls  # к ping-admin не обращались


async def test_start_and_list(env):
    env.tg.push_text(ADMIN, "/start")
    await wait_until(lambda: find_text(env.tg, "Мониторинг сайтов через ping-admin"), what="приветствие")
    message = await open_list(env)
    assert "Сайты (2)" in message["text"] and "🔴 1" in message["text"]
    labels = list(env.tg.buttons(message))
    assert any("Магазин (example.com)" in b and b.startswith("🟢") for b in labels)
    assert any("down.example.net" in b and b.startswith("🔴") for b in labels)


async def test_card_shows_rkn_ssl_domain_and_toggle_rk(env):
    listing = await open_list(env)
    card = await click(env, listing, "Магазин", expect="Реестр РКН")
    assert "✅ не найден" in card["text"]
    assert "SSL: ⚠️" in card["text"] and "осталось 5 дн." in card["text"]
    assert "Домен example.com" in card["text"] and "TEST-REG" in card["text"]
    card = await click(env, card, "🛡 РКН: вкл", expect="Реестр РКН: выключено")
    edit = api_calls(env.pa, "edit_task")[-1]
    assert edit["id"] == "1" and edit["rk"] == "0" and edit["rk_ip"] == "3"


async def test_add_site_with_cyrillic_name(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "➕ Добавить")
    await wait_until(lambda: find_text(env.tg, "Пришлите адрес сайта", start), what="приглашение")
    env.tg.push_text(ADMIN, "https://new-site.ru/catalog | Тестовый сайт")
    await wait_until(lambda: find_text(env.tg, "Добавить в мониторинг ping-admin (1)", start), what="подтверждение")
    confirm = env.tg.last_markup_message()
    assert "/мес" in confirm["text"]
    assert not api_calls(env.pa, "new_task")  # до подтверждения ничего не создаём
    await click(env, confirm, "✅ Добавить", expect="Добавлено: 1 из 1")
    call = api_calls(env.pa, "new_task")[0]
    assert call["url"] == "new-site.ru/catalog" and call["tip"] == "https"
    assert call["nazv"] == "Тестовый сайт"
    assert call["rk"] == "1" and call["rk_ip"] == "3" and call["test_https"] == "1" and call["test_redirect"] == "1"
    raw = next(q for q in env.pa.raw_queries if "sa=new_task" in q)
    assert "nazv=%D2%E5%F1%F2%EE%E2%FB%E9" in raw  # Windows-1251, как требует API
    await wait_until(lambda: find_text(env.tg, "new-site.ru/catalog"), what="карточка нового сайта")


async def test_add_dead_site_retries_with_nerab(env):
    env.pa.reject_without_nerab = {"dead.ru"}
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "/add https://dead.ru")
    await wait_until(lambda: find_text(env.tg, "Добавить в мониторинг", start), what="подтверждение")
    await click(env, env.tg.last_markup_message(), "✅ Добавить", expect="Добавлено: 1 из 1")
    calls = api_calls(env.pa, "new_task")
    assert len(calls) == 2 and "nerab" not in calls[0] and calls[1]["nerab"] == "1"


async def test_duplicate_is_skipped(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "/add example.com")
    text = await wait_until(lambda: find_text(env.tg, "Уже на мониторинге", start), what="дубликат")
    assert "example.com" in text
    assert not api_calls(env.pa, "new_task")


async def test_delete_with_confirmation(env):
    listing = await open_list(env)
    card = await click(env, listing, "down.example.net", expect="НЕ РАБОТАЕТ")
    card = await click(env, card, "🗑 Удалить", expect="Удалить")
    assert not api_calls(env.pa, "del_task")
    await click(env, card, "Да, удалить", expect="удалён из мониторинга")
    assert api_calls(env.pa, "del_task")[0]["id"] == "2"
    assert 2 not in env.pa.tasks


async def test_period_and_pause(env):
    card = await click(env, await open_list(env), "Магазин", expect="Реестр РКН")
    menu = await click(env, card, "⏱ Раз в 5 мин", expect="Как часто проверять")
    card = await click(env, menu, "15 мин", expect="раз в 15 мин")
    assert api_calls(env.pa, "edit_task")[-1]["period"] == "15"
    card = await click(env, card, "⏸ Пауза", expect="мониторинг на паузе")
    assert api_calls(env.pa, "edit_task")[-1]["status"] == "0"


async def test_regions_mode(env):
    card = await click(env, await open_list(env), "Магазин", expect="Реестр РКН")
    confirm = await click(env, card, "🌍 Из России: выкл", expect="Проверка из России")
    assert "Москва" in confirm["text"] and "Германия" in confirm["text"] and "юг 3" not in confirm["text"]
    await click(env, confirm, "✅ Включить", expect="Из регионов")
    edit = api_calls(env.pa, "edit_task")[-1]
    assert edit["algoritm"] == "1" and edit["tm"] == "ru20,ru30,ru40,de2"


async def test_free_text_offers_check(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "example.org")
    await wait_until(lambda: find_text(env.tg, "Что сделать с example.org", start), what="вопрос")
    await click(env, env.tg.last_markup_message(), "⚡ Проверить", expect="Отвечает: HTTP 200")
    text = find_text(env.tg, "Отвечает: HTTP 200")
    assert "реестр РКН проверяет ping-admin" in text.lower() or "Реестр РКН проверяет" in text


async def test_balance_and_settings(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "💰 Баланс")
    text = await wait_until(lambda: find_text(env.tg, "Баланс:", start), what="баланс")
    assert "12.50 $" in text and "хватит примерно" in text
    env.tg.push_text(ADMIN, "⚙️ Настройки")
    await wait_until(lambda: find_text(env.tg, "Настройки для новых сайтов", start), what="настройки")
    settings_msg = env.tg.last_markup_message()
    await click(env, settings_msg, "🛡 Реестр РКН: вкл")
    await wait_until(lambda: "🛡 Реестр РКН: выкл" in env.tg.buttons(env.tg.messages[settings_msg["message_id"]]),
                     what="кнопка переключилась")
    assert env.svc.settings()["rk"] is False


async def test_monitor_alerts(env):
    tg, pa, monitor = env.tg, env.pa, env.monitor
    await monitor.tick()  # первый запуск: запоминает состояния и присылает сводку
    await wait_until(lambda: find_text(tg, "Бот запущен"), what="стартовая сводка")
    start = len(tg.texts())

    pa.tasks[1].update(log_status=0, log_data="2026-12-08 12:05:00")
    pa.logs[1] = [{"status": 0, "descr": "Connection timed out", "tm": "Россия, Москва", "tm_id": "ru20",
                   "data": "2026-12-08 12:05:00", "comment": ""}]
    await monitor.tick()
    down = find_text(tg, "Сайт не работает", start)
    assert down and "Connection timed out" in down and "Магазин (example.com)" in down

    pa.tasks[1].update(rk_log_status=0, rk_log_data="2026-12-08 13:00:00")
    await monitor.tick()
    assert find_text(tg, "найден в реестре Роскомнадзора", start)

    pa.tasks[1].update(log_status=1, log_data="2026-12-08 12:47:00", rk_log_status=1,
                       rk_log_data="2026-12-08 14:00:00")
    await monitor.tick()
    up = find_text(tg, "Сайт снова работает", start)
    assert up and "42 мин" in up
    assert find_text(tg, "больше не найден в реестре", start)

    count = len(tg.texts())
    await monitor.tick()  # без изменений — без оповещений
    assert len(tg.texts()) == count
    assert all(c["chat_id"] == str(ADMIN) for c in tg.outgoing("sendMessage"))


async def test_monitor_api_outage(env):
    env.pa.fail = True
    for _ in range(5):
        await env.monitor.tick()
    assert find_text(env.tg, "Не удаётся получить данные от ping-admin")
    env.pa.fail = False
    await env.monitor.tick()
    assert find_text(env.tg, "Связь с ping-admin восстановлена")


async def test_expiry_and_balance_alerts(env):
    tasks = await env.svc.tasks(max_age=0)
    env.pa.balance = 0.5
    await env.monitor._check_expiries(tasks)
    texts = env.tg.texts()
    assert any("SSL-сертификат example.com истекает через 5 дн." in t for t in texts)
    assert any("Оплата домена example.com заканчивается через 20 дн." in t for t in texts)
    assert any("заканчиваются деньги" in t for t in texts)
    count = len(texts)
    await env.monitor._check_expiries(tasks)  # повторно о тех же порогах не пишем
    assert len(env.tg.texts()) == count


@pytest.mark.parametrize("hour_offset, expected", [(0, True), (5, False)])
async def test_daily_report_window(env, hour_offset, expected):
    hour = (env.svc.now().hour - hour_offset) % 24
    env.svc.update_settings(report_hour=hour)
    await env.monitor.maybe_daily_report()
    assert bool(find_text(env.tg, "Ежедневная сводка")) is expected
