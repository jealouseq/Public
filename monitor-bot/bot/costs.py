"""Оценка стоимости мониторинга по тарифам ping-admin (действуют с 01.01.2026).

https://ping-admin.com/texts/3.html — цены могут измениться, тогда поправьте PRICES.
Оценка приблизительная: API не сообщает, включены ли у задачи контроль SSL/WHOIS,
и не учитывается учащённая проверка во время ошибки (period_error).
"""
from __future__ import annotations

PRICES = {
    "check_head": 0.0002,  # HTTP/HTTPS HEAD, Ping, DNS и т.п. — за 1 запрос
    "check_get": 0.0004,  # HTTP/HTTPS GET/POST, Telnet — за 1 запрос
    "rk_day": 0.04,  # Роскомнадзор, Spamhaus и др. — за сутки
    "sb_day": 0.01,  # антивирусная проверка — за сутки
    "cert_day": 0.01,  # контроль срока SSL — за сутки
    "whois_day": 0.01,  # изменения WHOIS — за сутки
}


def check_price(tip: str) -> float:
    tip = (tip or "").lower()
    if any(word in tip for word in ("get", "post", "telnet")):
        return PRICES["check_get"]
    return PRICES["check_head"]


def daily_cost(*, tip: str, period: int, active: bool, rk: bool, sb: bool, points: int = 1,
               cert: bool = False, whois: bool = False) -> float:
    if not active:
        return 0.0
    period = max(1, int(period or 5))
    total = (1440 / period) * max(1, points) * check_price(tip)
    if rk:
        total += PRICES["rk_day"]
    if sb:
        total += PRICES["sb_day"]
    if cert:
        total += PRICES["cert_day"]
    if whois:
        total += PRICES["whois_day"]
    return total


def task_daily_cost(task: dict, points: int = 1) -> float:
    return daily_cost(
        tip=str(task.get("tip", "")),
        period=int(task.get("period") or 5),
        active=int(task.get("status", 1)) == 1,
        rk=int(task.get("rk") or 0) == 1,
        sb=int(task.get("sb") or 0) == 1,
        points=points,
    )


def money(value: float) -> str:
    if value >= 10:
        return f"{value:.0f} $"
    if value >= 1:
        return f"{value:.2f} $"
    return f"{value:.3f} $"
