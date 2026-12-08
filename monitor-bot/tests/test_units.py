from __future__ import annotations

import time

import aiohttp
import pytest
from aiohttp import web

from bot.checks import _detect_stub, parse_whois, registrable_domain
from bot.costs import daily_cost
from bot.monitor import threshold
from bot.render import fit
from bot.pingadmin import PingAdmin, PingAdminError
from bot.sites import normalize_url, parse_sites, split_for_api, task_host, task_port, task_title, task_url
from bot.storage import Storage


def test_parse_sites_variants():
    sites, bad = parse_sites(
        "example.com\nhttps://shop.example.ru/catalog?x=1 | Магазин\n"
        "пример.рф, http://a.b.org  example.com\nnot a site\nftp://x.com"
    )
    urls = [s.url for s in sites]
    assert urls == [
        "https://example.com/",
        "https://shop.example.ru/catalog?x=1",
        "https://xn--e1afmkfd.xn--p1ai/",
        "http://a.b.org/",
    ]
    assert sites[1].name == "Магазин" and sites[1].scheme_given and not sites[0].scheme_given
    assert "ftp://x.com" in bad and "not" in bad


def test_split_and_task_helpers():
    assert split_for_api("https://example.com/") == ("https", "example.com")
    assert split_for_api("http://example.com:8080/a/b?c=d") == ("http", "example.com:8080/a/b?c=d")
    task = {"tid": 1, "name": "xn--e1afmkfd.xn--p1ai/page", "tip": "https (get)", "nazv": ""}
    assert task_host(task) == "xn--e1afmkfd.xn--p1ai"
    assert task_url(task) == "https://xn--e1afmkfd.xn--p1ai/page"
    assert task_title(task) == "пример.рф"
    assert task_url({"name": "1.2.3.4", "tip": "ping"}) is None


def test_costs():
    # HEAD раз в 5 минут: 288 проверок × 0.0002 $ + РКН 0.04 $ = 0.0976 $ в сутки
    assert daily_cost(tip="https (head)", period=5, active=True, rk=True, sb=False) == pytest.approx(0.0976)
    assert daily_cost(tip="http (get)", period=60, active=True, rk=False, sb=True, points=4) == pytest.approx(
        24 * 4 * 0.0004 + 0.01)
    assert daily_cost(tip="https", period=1, active=False, rk=True, sb=True) == 0


def test_thresholds():
    assert threshold(45, (30, 14, 7, 3, 1, 0)) is None
    assert threshold(30, (30, 14, 7, 3, 1, 0)) == 30
    assert threshold(5, (14, 7, 3, 1, 0)) == 7
    assert threshold(-3, (14, 7, 3, 1, 0)) == 0


def test_whois_parsing_and_domains():
    expires, registrar = parse_whois("domain: YA.RU\nregistrar: RU-CENTER-RU\npaid-till: 2027-07-31T21:00:00Z\n"
                                     "free-date: 2027-09-01\n")
    assert time.strftime("%Y-%m-%d", time.gmtime(expires)) == "2027-07-31" and registrar == "RU-CENTER-RU"
    expires, registrar = parse_whois("   Registrar WHOIS Server: whois.x.com\n   Registrar: MarkMonitor Inc.\n"
                                     "   Registry Expiry Date: 2028-09-14T04:00:00Z\n")
    assert registrar == "MarkMonitor Inc." and time.gmtime(expires).tm_year == 2028
    assert registrable_domain("a.b.shop.example.co.uk") == "example.co.uk"
    assert registrable_domain("www.пример.рф") == "xn--e1afmkfd.xn--p1ai"


def test_stub_detection():
    assert _detect_stub("site.ru", "http://warning.rt.ru/?id=1", "")
    assert _detect_stub("site.ru", "https://site.ru/", "<h1>Доступ к информационному ресурсу ограничен</h1>")
    assert not _detect_stub("site.ru", "https://www.site.ru/", "<h1>Новости о блокировках</h1>")


def test_storage_expiry_reset_on_renewal(tmp_path):
    store = Storage(str(tmp_path / "db.sqlite"))
    now = time.time()
    store.save_expiry("ssl", "a.com", expires_at=now + 5 * 86400)
    store.set_notified("ssl", "a.com", 7)
    store.save_expiry("ssl", "a.com", expires_at=now + 5 * 86400)
    assert store.get_expiry("ssl", "a.com")["notified"] == 7
    store.save_expiry("ssl", "a.com", expires_at=now + 90 * 86400)  # сертификат продлили
    assert store.get_expiry("ssl", "a.com")["notified"] is None


async def _client(handler):
    app = web.Application()
    app.router.add_get("/", handler)
    runner = web.AppRunner(app)
    await runner.setup()
    site = web.TCPSite(runner, "127.0.0.1", 0)
    await site.start()
    port = site._server.sockets[0].getsockname()[1]
    session = aiohttp.ClientSession()
    return PingAdmin("secret-key-123", session, f"http://127.0.0.1:{port}/"), session, runner


@pytest.mark.parametrize("body, status, message", [
    ('[{"error":"Неверный ключ"}]', 200, "Неверный ключ"),
    ("<html>oops</html>", 200, "неожиданный ответ"),
    ("bad gateway", 502, "HTTP 502"),
])
async def test_api_errors_do_not_leak_key(body, status, message):
    async def handler(request):
        return web.Response(text=body, status=status, content_type="text/html")

    api, session, runner = await _client(handler)
    try:
        with pytest.raises(PingAdminError) as info:
            await api.balance()
        assert message in str(info.value)
        assert "secret-key-123" not in str(info.value)
        assert info.value.transient is (status >= 500)
    finally:
        await session.close()
        await runner.cleanup()


async def test_api_parsing_and_cp1251_response():
    seen = {}

    async def handler(request):
        seen.update(request.query)
        if request.query["sa"] == "tasks":
            body = ('[{"tid":"5","name":"site.ru","nazv":"Сайт","status":"1","log_status":"0","rk":"1",'
                    '"rk_log_status":null,"rk_log_data":"0000-00-00 00:00:00","period":""}]')
            return web.Response(body=body.encode("cp1251"), content_type="application/json")
        if request.query["sa"] == "empty":
            return web.Response(text="")
        return web.json_response([{"tid": "77"}])

    api, session, runner = await _client(handler)
    try:
        (task,) = await api.tasks()
        assert task["tid"] == 5 and task["nazv"] == "Сайт" and task["status"] == 1 and task["log_status"] == 0
        # null, пустая строка и «нулевая» дата не должны читаться как «найден в реестре» или ронять бота.
        assert task["rk"] == 1 and task["rk_log_status"] == 1 and task["rk_log_data"] is None
        assert task["period"] == 5 and task["sb"] == 0
        assert seen["enc"] == "utf8" and seen["a"] == "api"
        assert await api.new_task(url="x.ru", tip="https", rk=True) == 77
        assert seen["rk"] == "1"
    finally:
        await session.close()
        await runner.cleanup()


async def test_empty_task_list_reply_is_an_error():
    async def handler(request):
        return web.Response(text="")

    api, session, runner = await _client(handler)
    try:
        with pytest.raises(PingAdminError):
            await api.tasks()  # пустой ответ — не «задач нет»
    finally:
        await session.close()
        await runner.cleanup()


def test_normalize_url_rejects_garbage():
    for bad in ("example.com:abc", "example.com:99999", "[abc", "привет..мир", "т.е.", "x" * 64 + ".com",
                "файл.txt", ""):
        assert normalize_url(bad) is None, bad
    assert normalize_url("пример.рф")[0] == "https://xn--e1afmkfd.xn--p1ai/"
    assert normalize_url("1.2.3.4")[0] == "https://1.2.3.4/"
    assert normalize_url("example.com.")[0] == "https://example.com/"


def test_task_url_with_query_and_port():
    assert task_url({"name": "example.com?utm=1", "tip": "https"}) == "https://example.com/?utm=1"
    assert task_port({"name": "example.com:8443/x"}) == 8443 and task_port({"name": "example.com"}) is None
    assert registrable_domain("1.2.3.4") == ""


def test_stub_detector_ignores_ordinary_registry_words():
    assert _detect_stub("shop.ru", "https://shop.ru/", "Мы внесены в единый реестр российского ПО") == ""
    assert _detect_stub("shop.ru", "https://shop.ru/", "Доступ к информационному ресурсу ограничен")


def test_expired_after_zero_day_is_a_new_level():
    from bot.monitor import SSL_LEVELS

    assert threshold(0, SSL_LEVELS) == 0 and threshold(-1, SSL_LEVELS) == -1


def test_fit_single_huge_line():
    short = fit("<b>" + "я" * 5000 + "</b>")
    assert 100 < len(short) <= 4000 and "<b>" not in short


def test_icons_text_and_buttons():
    from aiogram.types import InlineKeyboardButton

    from bot.icons import Icons, menu_variants

    icons = Icons(None)
    html = icons.decorate_text("⚙️ <b>Настройки</b> <code>⚙️</code> 🟢 <a href=\"https://x.ru/⚙\">⚙</a>")
    assert html.count("<tg-emoji") == 2 and "<code>⚙️</code>" in html and "🟢" in html and 'href="https://x.ru/⚙"' in html
    btn = icons.decorate_button(InlineKeyboardButton(text="🗑 Удалить", callback_data="x"))
    assert btn.text == "Удалить" and btn.icon_custom_emoji_id
    same = icons.decorate_button(InlineKeyboardButton(text="🟢 site.ru", callback_data="x"))
    assert same.text == "🟢 site.ru" and same.icon_custom_emoji_id is None
    assert menu_variants("📋 Мои сайты") == {"📋 Мои сайты", "Мои сайты"}


def test_storage_migrates_old_prefs(tmp_path):
    import sqlite3

    path = tmp_path / "old.db"
    db = sqlite3.connect(path)
    db.execute("CREATE TABLE task_prefs (tid INTEGER PRIMARY KEY, regions INTEGER NOT NULL DEFAULT 0, "
               "points TEXT NOT NULL DEFAULT '', rk_ip INTEGER)")
    db.execute("INSERT INTO task_prefs VALUES (7, 1, 'ru20,de2', 2)")
    db.commit()
    db.close()
    prefs = Storage(str(path)).get_prefs(7)
    assert prefs["servers"] == "rueu" and prefs["points"] == ["ru20", "de2"] and prefs["rk_ip"] == 2
    assert prefs["alerts"] is True


def test_fit_cuts_on_line_boundary():
    text = "\n".join(f"<b>строка {i}</b>" for i in range(1000))
    short = fit(text)
    assert len(short) <= 4000 and short.endswith("(сообщение сокращено)")
    assert all(line.count("<b>") == line.count("</b>") for line in short.split("\n"))
    assert fit("коротко") == "коротко"
