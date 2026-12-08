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

from .fakes import FakePingAdmin, FakeTelegram, plain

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

    # Наборы иконок: в первом нет одной из выбранных иконок (её заменит похожая по эмодзи).
    tg.sticker_sets = {
        "tgmacicons": [("⚙", "5258096772776991776"), ("✅", "5260416304224936047"), ("➕", "5258108352008823107"),
                       ("🗑", "5258130763148172425")],
        "TgAndroidIcons": [("🛡", "5931409969613116639"), ("🗂", "5875462364110787088"), ("🗺", "777")],
    }
    cfg = Config(bot_token=tg.token, api_key=pa.api_key, admin_ids={ADMIN}, db_path=str(tmp_path / "bot.db"),
                 pingadmin_url=pa_url + "/", telegram_api_url=tg_url, default_method="head", daily_report_hour=-1)
    session = aiohttp.ClientSession()
    bot, dp, monitor = app_mod.build(cfg, session)
    polling = asyncio.create_task(dp.start_polling(bot, handle_signals=False, polling_timeout=1))
    await wait_until(lambda: any(c["method"] == "setMyCommands" for c in tg.sent), 5, "запуск бота")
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


async def open_list(env, text: str = "Мои сайты") -> dict:
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, text)
    await wait_until(lambda: find_text(env.tg, "Сайты (", start), what="список сайтов")
    return env.tg.last_markup_message()


async def click(env, message: dict, label_part: str, expect: str | None = None) -> dict:
    buttons = env.tg.buttons(message)
    label = next((b for b in buttons if b == label_part), None) or next((b for b in buttons if label_part in b), None)
    assert label, f"нет кнопки «{label_part}» среди {list(buttons)}"
    start = len(env.tg.sent)
    env.tg.push_callback(ADMIN, message, buttons[label])
    await wait_until(lambda: any(c["method"] == "answerCallbackQuery" for c in env.tg.sent[start:]), what="ответ")
    if expect:
        await wait_until(lambda: any(expect in plain(c.get("text", "")) for c in env.tg.sent[start:]
                                     if c["method"] in ("sendMessage", "editMessageText")), what=expect)
    return env.tg.messages[message["message_id"]]


async def ask(env, text: str, needle: str) -> dict:
    """Отправляет текст и возвращает сообщение бота, в котором появился needle."""
    start = len(env.tg.sent)
    env.tg.push_text(ADMIN, text)

    def found():
        return next((c for c in reversed(env.tg.sent[start:]) if c["method"] in ("sendMessage", "editMessageText")
                     and needle in plain(c.get("text", ""))), None)

    call = await wait_until(found, what=needle)
    return env.tg.messages[call["message_id"]]


async def test_stranger_gets_access_denied_with_id(env):
    env.tg.push_text(STRANGER, "/start")
    text = await wait_until(lambda: find_text(env.tg, "Доступ закрыт"), what="отказ")
    assert str(STRANGER) in text
    assert not env.pa.calls  # к ping-admin не обращались


async def test_start_dashboard_and_list(env):
    env.tg.push_text(ADMIN, "/start")
    text = await wait_until(lambda: find_text(env.tg, "Мониторинг сайтов"), what="главный экран")
    assert "Сайтов: 2" in text and "down.example.net" in text and "Баланс" in text
    # Кнопка меню с иконкой присылает текст без эмодзи, старая клавиатура — с эмодзи: работают обе.
    for variant in ("Мои сайты", "📋 Мои сайты"):
        message = await open_list(env, variant)
        assert "Сайты (2)" in message["text"] and "🔴 1" in message["text"]
    labels = list(env.tg.buttons(message))
    assert any("Магазин (example.com)" in b and b.startswith("🟢") for b in labels)
    assert labels[0].startswith("🔴")  # проблемные — сверху


async def test_icons_in_messages_and_buttons(env):
    icons = env.dp["icons"]
    assert [p["count"] for p in icons.pack_info] == [4, 3]
    assert icons.icon_id("🗺") == "777"  # исходной иконки в наборе нет — взята другая с тем же эмодзи
    await open_list(env)
    card = await click(env, env.tg.last_markup_message(), "Магазин", expect="Реестр РКН")
    raw = next(c for c in reversed(env.tg.sent) if c["method"] == "editMessageText")
    assert '<tg-emoji emoji-id="5931409969613116639">🛡</tg-emoji>' in raw["text"]
    assert "<code>https://example.com/</code>" in raw["text"]  # внутри <code> эмодзи не трогаем
    buttons = {b["text"]: b for b in env.tg.raw_buttons(card)}
    assert buttons["РКН: вкл"]["icon_custom_emoji_id"] == "5931409969613116639"
    assert buttons["РКН: вкл"]["style"] == "success" and buttons["Удалить"]["style"] == "danger"
    await ask(env, "/help", "Как пользоваться")
    menu = next(c for c in env.tg.sent if c["method"] == "sendMessage" and "keyboard" in (c.get("reply_markup") or {}))
    first = menu["reply_markup"]["keyboard"][0][0]
    assert first["text"] == "Мои сайты" and first["icon_custom_emoji_id"] == "5875462364110787088"


async def test_icons_fall_back_without_premium(env):
    env.tg.reject_custom_emoji = True
    message = await open_list(env)
    assert "Сайты (2)" in message["text"]
    assert any(c["method"].endswith(":rejected") for c in env.tg.sent)
    icons = env.dp["icons"]
    assert icons.failed and not icons.active
    count = len([c for c in env.tg.sent if c["method"].endswith(":rejected")])
    await open_list(env)  # дальше — сразу обычные эмодзи, без лишних отказов
    assert len([c for c in env.tg.sent if c["method"].endswith(":rejected")]) == count
    screen = await ask(env, "/icons", "Иконки")
    assert "Telegram Premium" in screen["text"]


async def test_icon_override_from_chat(env):
    screen = await ask(env, "/icons", "Иконки включены")
    await click(env, screen, "Настройки", expect="Пришлите один эмодзи")
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "⚙️", entities=[{"type": "custom_emoji", "offset": 0, "length": 2,
                                              "custom_emoji_id": "4242"}])
    await wait_until(lambda: find_text(env.tg, "Значок обновлён", start), what="замена иконки")
    assert env.dp["icons"].icon_id("⚙️") == "4242"
    assert env.dp["icons"].source("⚙") == "своя"


async def test_card_and_rk_toggle_keeps_mode(env):
    card = await click(env, await open_list(env), "Магазин", expect="Реестр РКН")
    assert "✅ не найден" in card["text"]
    assert "SSL: ⚠️" in card["text"] and "осталось 5 дн." in card["text"]
    assert "Домен example.com" in card["text"] and "TEST-REG" in card["text"]
    assert "Серверы: Авто" in card["text"] and "вирус" not in card["text"].lower()
    env.pa.tasks[1]["rk_ip"] = 2
    card = await click(env, card, "РКН: вкл", expect="Реестр РКН: не проверяется")
    edit = api_calls(env.pa, "edit_task")[-1]
    assert edit["id"] == "1" and edit["rk"] == "0" and edit["rk_ip"] == "2"  # режим задачи не сброшен


async def test_period_pause_rename_keep_rk_mode(env):
    card = await click(env, await open_list(env), "Магазин", expect="Реестр РКН")
    menu = await click(env, card, "Раз в 5 мин", expect="Как часто проверять")
    card = await click(env, menu, "15 мин", expect="раз в 15 мин")
    card = await click(env, card, "⏸ Пауза", expect="мониторинг на паузе")
    for call in api_calls(env.pa, "edit_task"):
        assert call["rk_ip"] == "3", call  # ping-admin сбросил бы режим в 0 без rk_ip
    assert env.pa.tasks[1]["period"] == 15 and env.pa.tasks[1]["status"] == 0
    await click(env, card, "Название", expect="Пришлите новое название")
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "Магазин 🛒")
    await wait_until(lambda: find_text(env.tg, "Название сохранено", start), what="переименование")
    assert api_calls(env.pa, "edit_task")[-1]["nazv"] == "Магазин &#128722;"  # эмодзи вне cp1251 — как HTML
    await wait_until(lambda: find_text(env.tg, "Магазин 🛒 (example.com)", start), what="новое название в карточке")


async def test_servers_russia_and_europe(env):
    card = await click(env, await open_list(env), "Магазин", expect="Реестр РКН")
    menu = await click(env, card, "Авто", expect="Откуда проверять")
    assert "Россия + Европа" in "".join(env.tg.buttons(menu))
    env.pa.logs[1] = [
        {"status": 0, "tm_id": "ru9", "data": "2026-12-08 12:00:00", "descr": "timeout"},
        {"status": 0, "tm_id": "ru19", "data": "2026-12-08 12:00:00", "descr": "timeout"},
        {"status": 1, "tm_id": "de3", "data": "2026-12-08 12:00:00"},
        {"status": 1, "tm_id": "nl1", "data": "2026-12-08 12:00:00"},
    ]
    card = await click(env, menu, "Россия + Европа", expect="Из России не открывается")
    edit = api_calls(env.pa, "edit_task")[-1]
    # Москва и Петербург (живые точки, по названию, а не по ID) + две страны Европы.
    assert edit["algoritm"] == "2" and edit["tm"] == "ru9,ru19,de3,nl1" and edit["vid2_nw"] == "2"
    assert edit["rk_ip"] == "3"
    assert "🇷🇺❌" in card["text"] and "🇩🇪✅" in card["text"]
    menu = await click(env, card, "Россия + Европа", expect="Откуда проверять")
    await click(env, menu, "Авто", expect="Серверы: Авто")
    assert api_calls(env.pa, "edit_task")[-1]["algoritm"] == "0"


async def test_add_with_options(env):
    screen = await ask(env, "Добавить", "Пришлите адрес сайта")
    screen = await ask(env, "https://new-site.ru/catalog | Тестовый сайт", "Что отслеживать")
    assert "new-site.ru/catalog — Тестовый сайт" in screen["text"] and "/мес" in screen["text"]
    assert not api_calls(env.pa, "new_task")  # до подтверждения ничего не создаём
    screen = await click(env, screen, "Серверы: Авто", expect="Москва и Санкт-Петербург")
    screen = await click(env, screen, "Реестр РКН: вкл", expect="✖️ Реестр РКН")
    screen = await click(env, screen, "Доступность: вкл", expect="без оповещений")
    assert any("Раз в 60 мин" in b for b in env.tg.buttons(screen))
    await click(env, screen, "Добавить", expect="Добавлено: 1 из 1")
    call = api_calls(env.pa, "new_task")[0]
    assert call["url"] == "new-site.ru/catalog" and call["tip"] == "https" and call["period"] == "60"
    assert call["nazv"] == "Тестовый сайт" and call["rk"] == "0" and "sb" not in call
    assert call["algoritm"] == "2" and call["tm"] == "ru9,ru19"
    raw = next(q for q in env.pa.raw_queries if "sa=new_task" in q)
    assert "nazv=%D2%E5%F1%F2%EE%E2%FB%E9" in raw  # Windows-1251, как требует API
    tid = int(api_calls(env.pa, "new_task") and max(env.pa.tasks))
    prefs = env.svc.store.get_prefs(tid)
    assert prefs["alerts"] is False and prefs["servers"] == "ru" and prefs["points"] == ["ru9", "ru19"]
    await wait_until(lambda: find_text(env.tg, "Оповещения о падении выключены"), what="карточка нового сайта")


async def test_add_dead_site_retries_with_nerab(env):
    env.pa.reject_without_nerab = {"dead.ru"}
    screen = await ask(env, "/add https://dead.ru", "Что отслеживать")
    await click(env, screen, "Добавить", expect="Добавлено: 1 из 1")
    calls = api_calls(env.pa, "new_task")
    assert len(calls) == 2 and "nerab" not in calls[0] and calls[1]["nerab"] == "1"


async def test_duplicates_and_paths(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "/add example.com")
    await wait_until(lambda: find_text(env.tg, "Уже на мониторинге", start), what="дубликат")
    # Другая страница того же сайта и повтор внутри списка (example.org = https://example.org).
    screen = await ask(env, "/add example.com/catalog example.org https://example.org", "Что отслеживать")
    assert "(2)" in screen["text"] and "Уже на мониторинге" not in screen["text"]


async def test_menu_button_during_add_step(env):
    await ask(env, "Добавить", "Пришлите адрес сайта")
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "⚡ Проверить URL")
    await wait_until(lambda: find_text(env.tg, "Пришлите адрес для проверки", start), what="режим проверки")
    assert not find_text(env.tg, "Не нашёл ни одного адреса", start)


async def test_text_during_confirm_replaces_list(env):
    await ask(env, "/add first.org", "Что отслеживать")
    screen = await ask(env, "second.org", "Что отслеживать")
    assert "second.org" in screen["text"] and "first.org" not in screen["text"]


async def test_old_buttons_use_their_own_address(env):
    first = await ask(env, "first.org", "Что сделать с first.org")
    await ask(env, "проверь second.org", "Что сделать с second.org")
    await click(env, first, "Проверить сейчас", expect="Проверка first.org")


async def test_bad_input_does_not_break(env):
    for text in ("example.com:abc", "example.com:99999", "[abc", "привет..мир", "т.е.", "x" * 70 + ".com"):
        start = len(env.tg.texts())
        env.tg.push_text(ADMIN, text)
        await wait_until(lambda: find_text(env.tg, "Не понял", start), what=f"ответ на {text!r}")


async def test_search_by_name(env):
    found = await ask(env, "магаз", "Нашёл сайтов: 1")
    await click(env, found, "Магазин", expect="Реестр РКН")


async def test_group_chatter_is_ignored(env):
    env.tg.push_text(ADMIN, "example.org", chat_type="supergroup", chat_id=-100)
    env.tg.push_text(ADMIN, "/help")
    await wait_until(lambda: find_text(env.tg, "Как пользоваться"), what="справка")
    assert not find_text(env.tg, "Что сделать")


async def test_delete_with_confirmation(env):
    listing = await open_list(env)
    card = await click(env, listing, "down.example.net", expect="НЕ РАБОТАЕТ")
    card = await click(env, card, "Удалить", expect="Удалить")
    assert not api_calls(env.pa, "del_task")
    await click(env, card, "Да, удалить", expect="удалён из мониторинга")
    assert api_calls(env.pa, "del_task")[0]["id"] == "2"
    assert 2 not in env.pa.tasks


async def test_free_text_offers_check(env):
    screen = await ask(env, "example.org", "Что сделать с example.org")
    await click(env, screen, "Проверить сейчас", expect="Отвечает: HTTP 200")
    text = find_text(env.tg, "Отвечает: HTTP 200")
    assert "Реестр РКН проверяет" in text
    known = await ask(env, "https://example.com", "уже на мониторинге")
    assert any("Открыть карточку" in b for b in env.tg.buttons(known))


async def test_balance_and_settings(env):
    start = len(env.tg.texts())
    env.tg.push_text(ADMIN, "💰 Баланс")
    text = await wait_until(lambda: find_text(env.tg, "Баланс:", start), what="баланс")
    assert "12.50 $" in text and "хватит примерно" in text
    settings_msg = await ask(env, "Настройки", "Настройки для новых сайтов")
    assert not any("ирус" in b for b in env.tg.buttons(settings_msg))
    await click(env, settings_msg, "Реестр РКН: вкл")
    await wait_until(lambda: "Реестр РКН: выкл" in env.tg.buttons(env.tg.messages[settings_msg["message_id"]]),
                     what="кнопка переключилась")
    assert env.svc.settings()["rk"] is False
    await click(env, env.tg.messages[settings_msg["message_id"]], "Серверы: Авто")
    assert env.svc.settings()["servers"] == "ru"
    await click(env, env.tg.messages[settings_msg["message_id"]], "Тест уведомления", expect="Доставлено в 1 из 1")


async def test_monitor_alerts(env):
    tg, pa, monitor = env.tg, env.pa, env.monitor
    await monitor.tick()  # первый запуск: запоминает состояния и присылает сводку
    await wait_until(lambda: find_text(tg, "Бот запущен"), what="стартовая сводка")
    start = len(tg.texts())

    pa.tasks[1].update(log_status=0, log_data="2026-12-08 12:05:00")
    pa.logs[1] = [{"status": 0, "descr": "Connection timed out", "tm": "Россия, Москва", "tm_id": "ru9",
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

    # Кнопка под оповещением открывает карточку новым сообщением, а не затирает оповещение.
    alert = next(m for m in tg.messages.values() if "больше не найден" in m["text"])
    await click(env, alert, "Открыть карточку", expect="Реестр РКН")
    assert "больше не найден" in tg.messages[alert["message_id"]]["text"]


async def test_alerts_respect_site_settings(env):
    tg, pa, monitor = env.tg, env.pa, env.monitor
    await monitor.tick()
    env.svc.store.set_prefs(1, alerts=False)
    start = len(tg.texts())
    pa.tasks[1].update(log_status=0, log_data="2026-12-08 12:05:00")
    await monitor.tick()
    assert not find_text(tg, "Сайт не работает", start)
    # Сайт включили после паузы, а он не работает — о падении сообщаем.
    pa.tasks[2].update(status=0)
    await monitor.tick()
    pa.tasks[2].update(status=1, log_status=0)
    await monitor.tick()
    assert find_text(tg, "down.example.net", start)


async def test_many_changes_come_in_one_message(env):
    tg, pa, monitor = env.tg, env.pa, env.monitor
    for tid in range(10, 18):
        pa.tasks[tid] = pa._task(tid, f"site{tid}.ru", "https (head)")
    await monitor.tick()
    start = len(tg.texts())
    for tid in range(10, 18):
        pa.tasks[tid].update(log_status=0, log_data="2026-12-08 12:05:00")
    await monitor.tick()
    new = [t for t in tg.texts()[start:] if "не работает" in t]
    assert len(new) == 1, new and "Изменений сразу: 8" in new[0] and "site17.ru" in new[0]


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
    await env.monitor.check_expiries(tasks)
    texts = env.tg.texts()
    assert any("SSL-сертификат example.com истекает через 5 дн." in t for t in texts)
    assert any("Оплата домена example.com заканчивается через 20 дн." in t for t in texts)
    assert any("заканчиваются деньги" in t for t in texts)
    count = len(texts)
    await env.monitor.check_expiries(tasks)  # повторно о тех же порогах не пишем
    assert len(env.tg.texts()) == count


@pytest.mark.parametrize("hour_offset, expected", [(0, True), (5, False)])
async def test_daily_report_window(env, hour_offset, expected):
    hour = (env.svc.now().hour - hour_offset) % 24
    env.svc.update_settings(report_hour=hour)
    await env.monitor.maybe_daily_report()
    assert bool(find_text(env.tg, "Ежедневная сводка")) is expected
