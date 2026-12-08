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
from bot.sites import parse_sites, split_for_api, task_host, task_title, task_url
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
            body = '[{"tid":"5","name":"site.ru","nazv":"Сайт","status":"1","log_status":"0","rk":"1"}]'
            return web.Response(body=body.encode("cp1251"), content_type="application/json")
        return web.json_response([{"tid": "77"}])

    api, session, runner = await _client(handler)
    try:
        tasks = await api.tasks()
        assert tasks == [{"tid": 5, "name": "site.ru", "nazv": "Сайт", "status": 1, "log_status": 0, "rk": 1}]
        assert seen["enc"] == "utf8" and seen["a"] == "api"
        assert await api.new_task(url="x.ru", tip="https", rk=True) == 77
        assert seen["rk"] == "1"
    finally:
        await session.close()
        await runner.cleanup()


def test_fit_cuts_on_line_boundary():
    text = "\n".join(f"<b>строка {i}</b>" for i in range(1000))
    short = fit(text)
    assert len(short) <= 4000 and short.endswith("(сообщение сокращено)")
    assert all(line.count("<b>") == line.count("</b>") for line in short.split("\n"))
    assert fit("коротко") == "коротко"
