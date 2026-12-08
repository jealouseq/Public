"""Сводка по всем сайтам: по кнопке «📈 Сводка» и ежедневно."""
from __future__ import annotations

from .checks import days_until, fmt_date, registrable_domain
from .costs import money
from .pingadmin import PingAdminError
from .render import e, flags, host_of, short_time, status_icon, summary_counts
from .service import Service
from .sites import task_host, task_scheme, task_title


async def balance_text(svc: Service, tasks: list[dict]) -> str:
    try:
        balance = await svc.api.balance()
    except PingAdminError as exc:
        return f"💰 Баланс: не удалось получить ({e(exc)})"
    daily = sum(svc.task_cost(t) for t in tasks)
    line = f"💰 Баланс: <b>{balance:.2f} $</b> · расход ≈ {money(daily)}/сутки ({money(daily * 30)}/мес)"
    if daily > 0:
        days = balance / daily
        warn = " ⚠️" if days < svc.cfg.low_balance_days else ""
        line += f"\n    хватит примерно на {days:.0f} дн.{warn}"
    return line


def expiring(svc: Service, tasks: list[dict], within: int = 30) -> list[str]:
    out: list[str] = []
    seen: set[tuple[str, str]] = set()
    for task in tasks:
        host = task_host(task)
        if not host or task_scheme(task) is None:
            continue
        candidates = []
        if task_scheme(task) == "https":
            candidates.append(("ssl", host, "🔒 SSL"))
        candidates.append(("domain", registrable_domain(host), "🌐 Домен"))
        for kind, name, label in candidates:
            if (kind, name) in seen:
                continue
            seen.add((kind, name))
            info = svc.store.get_expiry(kind, name)
            days = days_until(info.get("expires_at")) if info else None
            if days is not None and days <= within:
                when = f"истёк {abs(days)} дн. назад" if days < 0 else f"через {days} дн."
                out.append(f"{label} {e(name if kind == 'domain' else host_of(task))}: "
                           f"{fmt_date(info['expires_at'])} ({when})")
    return out


async def build_report(svc: Service, title: str = "📈 Сводка") -> str:
    try:
        tasks = await svc.tasks(max_age=0)
    except PingAdminError as exc:
        return f"{title}\n\n⚠️ ping-admin недоступен: {e(exc)}"
    lines = [f"<b>{title}</b> · {svc.now().strftime('%d.%m.%Y %H:%M')}", ""]
    if not tasks:
        lines.append("Сайтов на мониторинге нет.")
    else:
        lines.append(f"Сайтов: {len(tasks)} — {summary_counts(tasks)}")
        down = [t for t in tasks if status_icon(t) == "🔴"]
        if down:
            lines.append("\n🔴 <b>Не работают:</b>")
            lines += [f"• {e(task_title(t))} — с {short_time(t.get('log_data'))}" for t in down]
        blocked = [t for t in tasks if "🚫" in flags(t)]
        if blocked:
            lines.append("\n🚫 <b>В реестре РКН / чёрных списках:</b>")
            lines += [f"• {e(task_title(t))} — проверено {short_time(t.get('rk_log_data'))}" for t in blocked]
        virus = [t for t in tasks if "🦠" in flags(t)]
        if virus:
            lines.append("\n🦠 <b>Найдены вирусы:</b>")
            lines += [f"• {e(task_title(t))}" for t in virus]
        no_rk = [t for t in tasks if int(t.get("rk") or 0) == 0 and int(t.get("status", 1)) == 1]
        if no_rk:
            lines.append(f"\nℹ️ Без проверки РКН: {len(no_rk)} — " + ", ".join(e(host_of(t)) for t in no_rk[:10]))
        soon = expiring(svc, tasks)
        if soon:
            lines.append("\n⏳ <b>Скоро истекает (≤ 30 дн.):</b>")
            lines += [f"• {line}" for line in soon]
        if not down and not blocked and not virus and not soon:
            lines.append("\n✅ Всё в порядке.")
    lines.append("")
    lines.append(await balance_text(svc, tasks))
    return "\n".join(lines)
