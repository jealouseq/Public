"""Тексты сообщений бота (HTML-разметка Telegram)."""
from __future__ import annotations

import re
from datetime import datetime
from html import escape

from .checks import HttpResult, days_until, fmt_date
from .costs import money
from .pingadmin import RK_MODES
from .sites import task_host, task_method, task_scheme, task_title, task_url, to_display_host


def e(value) -> str:
    return escape(str(value), quote=False)


TELEGRAM_LIMIT = 4000


def fit(text: str, limit: int = TELEGRAM_LIMIT) -> str:
    """Укорачивает сообщение под лимит Telegram, обрезая по целым строкам (теги не разрываются)."""
    if len(text) <= limit:
        return text
    out, size = [], 0
    for line in text.split("\n"):
        if size + len(line) + 1 > limit - 40:
            if not out:  # одна огромная строка: без разметки, чтобы не разорвать тег или сущность
                plain = re.sub(r"<[^>]+>", "", line)[: limit - 40]
                out.append(re.sub(r"&[#a-zA-Z0-9]*$", "", plain))
            break
        out.append(line)
        size += len(line) + 1
    return "\n".join(out) + "\n… (сообщение сокращено)"


def status_icon(task: dict) -> str:
    if int(task.get("status", 1)) == 0:
        return "⏸"
    return "🟢" if int(task.get("log_status", 1)) == 1 else "🔴"


def is_blocked(task: dict) -> bool:
    return int(task.get("rk") or 0) == 1 and int(task.get("rk_log_status", 1)) == 0 and bool(task.get("rk_log_data"))


def flags(task: dict) -> str:
    return " 🚫" if is_blocked(task) else ""


def button_label(task: dict) -> str:
    label = f"{status_icon(task)} {task_title(task)}{flags(task)}"
    return label if len(label) <= 60 else label[:57] + "…"


def duration(seconds: float) -> str:
    seconds = int(max(0, seconds))
    days, rem = divmod(seconds, 86400)
    hours, rem = divmod(rem, 3600)
    minutes = rem // 60
    if days:
        return f"{days} дн. {hours} ч"
    if hours:
        return f"{hours} ч {minutes} мин"
    return f"{minutes} мин"


def short_time(value: str | None) -> str:
    if not value:
        return "—"
    try:
        dt = datetime.strptime(str(value), "%Y-%m-%d %H:%M:%S")
    except ValueError:
        return e(value)
    return dt.strftime("%d.%m %H:%M")


def uptime_total(task: dict) -> str:
    up = int(task.get("uptime_w") or 0)
    down = int(task.get("uptime_nw") or 0)
    if up + down == 0:
        return "—"
    return f"{100 * up / (up + down):.2f} %"


def summary_counts(tasks: list[dict]) -> str:
    up = sum(1 for t in tasks if status_icon(t) == "🟢")
    down = sum(1 for t in tasks if status_icon(t) == "🔴")
    paused = sum(1 for t in tasks if status_icon(t) == "⏸")
    blocked = sum(1 for t in tasks if is_blocked(t))
    parts = [f"🟢 {up}", f"🔴 {down}"]
    if paused:
        parts.append(f"⏸ {paused}")
    if blocked:
        parts.append(f"🚫 {blocked}")
    return " · ".join(parts)


def sites_list(tasks: list[dict], page: int, pages: int, *, only_problems: bool = False) -> str:
    if not tasks:
        if only_problems:
            return "✅ <b>Проблемных сайтов нет.</b> Все сайты работают и не найдены в реестре РКН."
        return ("📋 <b>Сайтов пока нет.</b>\n\nНажмите «➕ Добавить» и пришлите адрес — бот поставит его на "
                "мониторинг в ping-admin (доступность + реестр РКН).")
    title = "Проблемные сайты" if only_problems else "Сайты"
    head = f"📋 <b>{title} ({len(tasks)})</b>: {summary_counts(tasks)}"
    if pages > 1:
        head += f"\nСтраница {page + 1} из {pages}"
    return head + "\n\nВыберите сайт:"


def regions_lines(rows: list[dict] | None) -> list[str]:
    """Строки о проверке с выбранных серверов: флаг страны и результат каждой точки."""
    if not rows:
        return ["    данных пока нет — появятся после ближайших проверок"]
    lines = ["    " + "  ".join(f"{r.get('flag', '📍')}{'✅' if r.get('status') == 1 else '❌'}" for r in rows)]
    ru = [r for r in rows if r.get("country") == "Россия"]
    other = [r for r in rows if r.get("country") and r.get("country") != "Россия"]
    if ru and other and all(r.get("status") == 0 for r in ru) and any(r.get("status") == 1 for r in other):
        lines.append("    ⚠️ <b>Из России не открывается, из Европы — работает.</b> Похоже на блокировку.")
    elif other and ru and all(r.get("status") == 0 for r in other) and any(r.get("status") == 1 for r in ru):
        lines.append("    ⚠️ Из Европы не открывается, из России — работает (возможно, гео-фильтр хостинга).")
    return lines


def expiry_line(icon: str, label: str, info: dict | None, warn_days: int) -> str:
    if not info:
        return f"{icon} {label}: проверяется…"
    days = days_until(info.get("expires_at"))
    extra = f" ({e(info['info'])})" if info.get("info") else ""
    if days is None:
        return f"{icon} {label}: ❔ {e(info.get('error') or 'нет данных')}"
    mark = "⛔" if days < 0 else "⚠️" if days <= warn_days else "✅"
    when = f"истёк {abs(days)} дн. назад" if days < 0 else f"осталось {days} дн."
    line = f"{icon} {label}: {mark} до {fmt_date(info['expires_at'])} — {when}{extra}"
    if info.get("error"):
        line += f"\n    ⚠️ {e(info['error'])}"
    return line


def card(task: dict, *, now: datetime, since: datetime | None, cost_day: float, rk_mode: int,
         ssl_info: dict | None, domain_info: dict | None, prefs: dict, servers: str,
         regions: list[dict] | None) -> str:
    icon = status_icon(task)
    state = {"🟢": "работает", "🔴": "НЕ РАБОТАЕТ", "⏸": "мониторинг на паузе"}[icon]
    url = task_url(task) or task.get("name", "")
    lines = [
        f"{icon} <b>{e(task_title(task))}</b> — {state}",
        f"<code>{e(url)}</code>",
        "",
        f"⏱ {e(((task_scheme(task) or '').upper() + ' ' + task_method(task)).strip())} · "
        f"раз в {task.get('period')} мин · ID {task['tid']}",
    ]
    if since and icon != "⏸":
        lines.append(f"🕒 Состояние с {short_time(task.get('log_data'))} "
                     f"({duration((now - since).total_seconds())}) · uptime {uptime_total(task)}")
    lines.append(f"    последняя проверка: {short_time(task.get('last_data'))}")
    if not prefs.get("alerts", True):
        lines.append("🔕 Оповещения о падении выключены")
    lines.append("")

    if int(task.get("rk") or 0) == 1:
        checked = task.get("rk_log_data")
        if not checked:
            rk_state = "⏳ ещё не проверялся (проверка раз в час)"
        elif int(task.get("rk_log_status", 1)) == 0:
            rk_state = f"🚫 <b>НАЙДЕН</b> · проверено {short_time(checked)}"
        else:
            rk_state = f"✅ не найден · проверено {short_time(checked)}"
        lines.append(f"🛡 Реестр РКН: {rk_state}")
        lines.append(f"    режим: {e(RK_MODES.get(rk_mode, rk_mode))}")
    else:
        lines.append("🛡 Реестр РКН: не проверяется")

    lines.append(f"🗺 Серверы: {e(servers)}")
    if prefs.get("servers", "auto") != "auto":
        lines += regions_lines(regions)

    if prefs.get("expiry", True):
        if ssl_info is not None or (task_url(task) or "").startswith("https"):
            lines.append(expiry_line("🔒", "SSL", ssl_info, 14))
        if task_url(task):
            domain_label = "Домен"
            if domain_info and domain_info.get("name"):
                domain_label = f"Домен {e(to_display_host(domain_info['name']))}"
            lines.append(expiry_line("🌐", domain_label, domain_info, 30))
    else:
        lines.append("🔒 Сроки SSL и домена: не отслеживаются")

    lines.append(f"💸 ≈ {money(cost_day)}/сутки · {money(cost_day * 30)}/мес")
    return "\n".join(lines)


def stats(task: dict, data: dict) -> str:
    def pct(value) -> str:
        return f"{value} %" if value not in (None, "") else "—"

    lines = [
        f"📊 <b>Статистика: {e(task_title(task))}</b>",
        f"Uptime: 24 ч — {pct(data.get('uptime_day'))} · 7 дн. — {pct(data.get('uptime_week'))} · "
        f"30 дн. — {pct(data.get('uptime_month'))}",
        "",
    ]
    logs = data.get("logs") or []
    if not logs:
        lines.append("За последние сутки событий нет.")
    else:
        lines.append("Последние записи за сутки:")
        for row in logs[:15]:
            mark = "✅" if row.get("status") == 1 else "❌"
            point = row.get("tm") or ""
            descr = row.get("descr") or row.get("comment") or ""
            line = f"{mark} {short_time(row.get('data'))}"
            if point:
                line += f" · {e(point)}"
            if descr:
                line += f" — {e(descr)}"
            lines.append(line)
    return "\n".join(lines)


def http_result(res: HttpResult, ssl_info: dict | None, domain_info: dict | None,
                task: dict | None = None) -> str:
    host = to_display_host((res.url.split("//", 1)[-1]).split("/", 1)[0])
    lines = [f"⚡ <b>Проверка {e(host)}</b> (с сервера бота)"]
    if res.ok:
        lines.append(f"🟢 Отвечает: HTTP {res.status} за {res.elapsed:.2f} с")
    elif res.status:
        lines.append(f"🟠 Отвечает с ошибкой: HTTP {res.status} за {res.elapsed:.2f} с")
    else:
        lines.append(f"🔴 Не открывается: {e(res.error)}")
    if res.redirects and res.final_url:
        lines.append(f"↪️ Редирект ({res.redirects}) → <code>{e(res.final_url)}</code>")
    if res.title:
        lines.append(f"📄 Заголовок: {e(res.title)}")
    if res.ips:
        lines.append(f"🧭 IP: {e(', '.join(res.ips[:4]))}")
    if res.stub_hint:
        lines.append(f"🚫 <b>{e(res.stub_hint)}</b>")
    if ssl_info is not None:
        lines.append(expiry_line("🔒", "SSL", ssl_info, 14))
    if domain_info is not None:
        lines.append(expiry_line("🌐", f"Домен {e(to_display_host(domain_info.get('name', '')))}", domain_info, 30))
    if task:
        lines.append("")
        if int(task.get("rk") or 0) == 1 and task.get("rk_log_data"):
            found = int(task.get("rk_log_status", 1)) == 0
            lines.append(f"🛡 РКН (ping-admin): {'🚫 НАЙДЕН' if found else '✅ не найден'} · "
                         f"{short_time(task.get('rk_log_data'))}")
        lines.append(f"📡 ping-admin: {status_icon(task)} последняя проверка {short_time(task.get('last_data'))}")
    else:
        lines.append("\nℹ️ Реестр РКН проверяет ping-admin раз в час — для этого сайт нужно добавить в мониторинг.")
    return "\n".join(lines)


def host_of(task: dict) -> str:
    return to_display_host(task_host(task))
