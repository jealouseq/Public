"""Фоновый монитор: опрашивает ping-admin и присылает оповещения в Telegram."""
from __future__ import annotations

import asyncio
import logging
import time

from aiogram import Bot
from aiogram.exceptions import TelegramAPIError

from . import keyboards as kb
from .checks import days_until, fmt_date, registrable_domain
from .costs import money
from .pingadmin import RK_MODES, PingAdminError
from .render import duration, e, fit, flag_for, short_time
from .report import build_report
from .service import Service
from .sites import task_host, task_scheme, task_title, task_url, to_display_host

log = logging.getLogger(__name__)

STATE_KEYS = ("status", "log_status", "log_data", "rk", "rk_log_status", "rk_log_data",
              "sb", "sb_log_status", "sb_log_data")
SSL_LEVELS = (14, 7, 3, 1, 0)
DOMAIN_LEVELS = (30, 14, 7, 3, 1, 0)
EXPIRY_EVERY = 6 * 3600
API_FAIL_ALERT_AFTER = 5


def threshold(days: int, levels: tuple[int, ...]) -> int | None:
    """Наименьший порог, который уже достигнут: 5 дней при порогах (14, 7, 3) → 7."""
    reached = [level for level in levels if days <= level]
    return min(reached) if reached else None


class Monitor:
    def __init__(self, svc: Service, bot: Bot, chat_ids: list[int] | set[int]):
        self.svc = svc
        self.bot = bot
        self.chat_ids = list(chat_ids)
        self.fail_count = 0
        self.api_down_alerted = False
        self._expiry_job: asyncio.Task | None = None
        self._last_expiry_run = 0.0

    # ------------------------------------------------------------------ отправка
    async def notify(self, text: str, markup=None) -> None:
        text = fit(text)
        for chat_id in self.chat_ids:
            try:
                await self.bot.send_message(chat_id, text, reply_markup=markup)
            except TelegramAPIError as exc:
                log.warning("Не удалось отправить уведомление в %s: %s", chat_id, exc)

    # ------------------------------------------------------------------ цикл
    async def run(self) -> None:
        await asyncio.sleep(2)
        while True:
            try:
                await self.tick()
            except asyncio.CancelledError:
                raise
            except Exception:
                log.exception("Ошибка в цикле мониторинга")
            await asyncio.sleep(self.svc.cfg.poll_interval)

    async def tick(self) -> None:
        try:
            tasks = await self.svc.api.tasks()
        except PingAdminError as exc:
            self.fail_count += 1
            log.warning("ping-admin недоступен (%s раз подряд): %s", self.fail_count, exc)
            if self.fail_count >= API_FAIL_ALERT_AFTER and not self.api_down_alerted:
                self.api_down_alerted = True
                await self.notify(f"⚠️ <b>Не удаётся получить данные от ping-admin</b>\n{e(exc)}\n"
                                  "Оповещения временно не приходят. Проверьте API-ключ и баланс.")
            return
        if self.api_down_alerted:
            await self.notify("✅ Связь с ping-admin восстановлена, мониторинг продолжается.")
        self.fail_count = 0
        self.api_down_alerted = False
        self.svc.remember_tasks(tasks)

        first_run = not self.svc.store.get("bootstrapped")
        await self.diff(tasks)
        if first_run:
            # Первый запуск: состояния только запомнили (без оповещений) — присылаем общую картину.
            self.svc.store.set("bootstrapped", True)
            if tasks:
                await self.notify(await build_report(self.svc, "🤖 Бот запущен. Текущее состояние"))

        await self.maybe_daily_report()
        if time.time() - self._last_expiry_run >= EXPIRY_EVERY and (
                self._expiry_job is None or self._expiry_job.done()):
            self._last_expiry_run = time.time()
            self._expiry_job = asyncio.create_task(self.check_expiries(tasks))

    # ------------------------------------------------------------------ изменения состояний
    async def diff(self, tasks: list[dict]) -> None:
        store = self.svc.store
        states = store.get_states()
        seen = set()
        for task in tasks:
            tid = task["tid"]
            seen.add(tid)
            cur = {key: task.get(key) for key in STATE_KEYS}
            prev = states.get(tid)
            if prev is not None:
                try:
                    await self.compare(task, prev, cur)
                except Exception:
                    log.exception("Ошибка при обработке изменений задачи %s", tid)
            if prev != cur:
                store.save_state(tid, cur)
        for tid in states:
            if tid not in seen:
                store.delete_state(tid)

    async def compare(self, task: dict, prev: dict, cur: dict) -> None:
        tid = task["tid"]
        title = e(task_title(task))
        both_active = cur.get("status") == 1 and prev.get("status") == 1

        if both_active and prev.get("log_status") == 1 and cur.get("log_status") == 0:
            await self.alert_down(task)
        elif both_active and prev.get("log_status") == 0 and cur.get("log_status") == 1:
            went_down = self.svc.parse_api_time(prev.get("log_data"))
            came_up = self.svc.parse_api_time(cur.get("log_data")) or self.svc.now()
            text = f"🟢 <b>Сайт снова работает</b>: {title}"
            if went_down:
                text += (f"\nНе работал: {duration((came_up - went_down).total_seconds())} "
                         f"(с {short_time(prev.get('log_data'))} до {short_time(cur.get('log_data'))})")
            await self.notify(text, kb.open_site(tid, with_check=False))

        # Реестр РКН / чёрные списки.
        if cur.get("rk") == 1 and cur.get("rk_log_data"):
            was_listed = prev.get("rk") == 1 and prev.get("rk_log_status") == 0 and prev.get("rk_log_data")
            now_listed = cur.get("rk_log_status") == 0
            mode = RK_MODES.get(self.svc.rk_mode(task), "")
            if now_listed and not was_listed:
                await self.notify(
                    f"🚫 <b>{title} найден в реестре Роскомнадзора / чёрных списках</b>\n"
                    f"Проверено: {short_time(cur.get('rk_log_data'))} · режим: {e(mode)}\n\n"
                    "Подробности (когда и по какому решению) — в личном кабинете ping-admin: «Задачи» → "
                    "красный значок в колонке «Состояние». Проверить вручную: blocklist.rkn.gov.ru",
                    kb.open_site(tid),
                )
            elif was_listed and not now_listed:
                await self.notify(f"✅ <b>{title} больше не найден в реестре РКН / чёрных списках</b>\n"
                                  f"Проверено: {short_time(cur.get('rk_log_data'))}", kb.open_site(tid, False))

        # Вирусы.
        if cur.get("sb") == 1 and cur.get("sb_log_data"):
            was_bad = prev.get("sb") == 1 and prev.get("sb_log_status") == 0 and prev.get("sb_log_data")
            now_bad = cur.get("sb_log_status") == 0
            if now_bad and not was_bad:
                await self.notify(f"🦠 <b>На {title} обнаружены вирусы</b> (по базам Google/Яндекс).\n"
                                  "Браузеры и поисковики могут предупреждать посетителей или блокировать переход.",
                                  kb.open_site(tid, False))
            elif was_bad and not now_bad:
                await self.notify(f"✅ <b>{title}</b>: вирусов больше не обнаружено.", kb.open_site(tid, False))

    async def alert_down(self, task: dict) -> None:
        tid = task["tid"]
        lines = [f"🔴 <b>Сайт не работает</b>: {e(task_title(task))}"]
        url = task_url(task)
        if url:
            lines.append(f"<code>{e(url)}</code>")
        error = await self.svc.last_error(tid)
        if error:
            reason = error.get("descr") or error.get("comment") or "ошибка"
            point = f" · точка: {e(error['tm'])}" if error.get("tm") else ""
            lines.append(f"Причина: {e(reason)}{point}")
        lines.append(f"С {short_time(task.get('log_data'))}")
        if self.svc.store.get_prefs(tid)["regions"]:
            try:
                regions = await self.svc.region_status(tid)
            except PingAdminError:
                regions = []
            if regions:
                lines.append("Точки: " + " · ".join(
                    f"{flag_for(r.get('tm_id', ''))}{'✅' if r.get('status') == 1 else '❌'}" for r in regions))
                ru = [r for r in regions if str(r.get("tm_id", "")).startswith("ru")]
                other = [r for r in regions if not str(r.get("tm_id", "")).startswith("ru")]
                if ru and other and all(r.get("status") == 0 for r in ru) and any(
                        r.get("status") == 1 for r in other):
                    lines.append("⚠️ Из России не открывается, из-за рубежа работает — похоже на блокировку.")
        await self.notify("\n".join(lines), kb.open_site(tid))

    # ------------------------------------------------------------------ ежедневная сводка
    async def maybe_daily_report(self) -> None:
        hour = int(self.svc.settings().get("report_hour", -1))
        if hour < 0:
            return
        now = self.svc.now()
        today = now.date().isoformat()
        if hour <= now.hour < hour + 3 and self.svc.store.get("report_date") != today:
            self.svc.store.set("report_date", today)
            await self.notify(await build_report(self.svc, "📈 Ежедневная сводка"))

    # ------------------------------------------------------------------ сроки SSL, доменов, баланс
    async def check_expiries(self, tasks: list[dict]) -> None:
        try:
            await self._check_expiries(tasks)
        except Exception:
            log.exception("Ошибка при проверке сроков SSL/доменов")

    async def _check_expiries(self, tasks: list[dict]) -> None:
        svc = self.svc
        ssl_hosts: dict[str, dict] = {}
        domains: dict[str, str] = {}
        for task in tasks:
            if int(task.get("status", 1)) != 1:
                continue
            host = task_host(task)
            scheme = task_scheme(task)
            if not host or scheme is None:
                continue
            if scheme == "https":
                ssl_hosts.setdefault(host, task)
            domains.setdefault(registrable_domain(host), host)

        for host in ssl_hosts:
            info = await svc.ssl_info(host)
            days = days_until(info.get("expires_at")) if info else None
            if days is None:
                continue
            level = threshold(days, SSL_LEVELS)
            if level is None or (info.get("notified") is not None and level >= info["notified"]):
                continue
            name = e(to_display_host(host))
            if days < 0:
                text = f"⛔ <b>SSL-сертификат {name} истёк</b> {fmt_date(info['expires_at'])} — браузеры показывают ошибку."
            else:
                text = (f"🔒 <b>SSL-сертификат {name} истекает через {days} дн.</b> "
                        f"({fmt_date(info['expires_at'])}). Не забудьте обновить.")
            if info.get("info"):
                text += f"\nВыдан: {e(info['info'])}"
            await self.notify(text)
            svc.store.set_notified("ssl", host, level)

        for domain, host in domains.items():
            info = await svc.domain_info(host)
            days = days_until(info.get("expires_at")) if info else None
            if days is None:
                continue
            level = threshold(days, DOMAIN_LEVELS)
            if level is None or (info.get("notified") is not None and level >= info["notified"]):
                continue
            name = e(to_display_host(domain))
            registrar = f" · регистратор: {e(info['info'])}" if info.get("info") else ""
            if days < 0:
                text = (f"⛔ <b>Срок оплаты домена {name} истёк</b> {fmt_date(info['expires_at'])}{registrar}.\n"
                        "Сайт может перестать открываться — срочно продлите домен.")
            else:
                text = (f"🌐 <b>Оплата домена {name} заканчивается через {days} дн.</b> "
                        f"({fmt_date(info['expires_at'])}){registrar}. Продлите заранее.")
            await self.notify(text)
            svc.store.set_notified("domain", domain, level)

        await self.check_balance(tasks)

    async def check_balance(self, tasks: list[dict]) -> None:
        svc = self.svc
        try:
            balance = await svc.api.balance()
        except PingAdminError:
            return
        daily = sum(svc.task_cost(t) for t in tasks)
        if daily <= 0:
            return
        days_left = balance / daily
        today = svc.now().date().isoformat()
        if days_left < svc.cfg.low_balance_days and svc.store.get("balance_alert_date") != today:
            svc.store.set("balance_alert_date", today)
            await self.notify(f"💰 <b>На счёте ping-admin заканчиваются деньги</b>\n"
                              f"Баланс: {balance:.2f} $ · расход ≈ {money(daily)}/сутки — "
                              f"хватит примерно на {days_left:.1f} дн.\n"
                              "Когда деньги закончатся, ping-admin перестанет проверять сайты.")
