"""Фоновый монитор: опрашивает ping-admin и присылает оповещения в Telegram."""
from __future__ import annotations

import asyncio
import logging
import time

from aiogram import Bot
from aiogram.exceptions import TelegramAPIError, TelegramMigrateToChat, TelegramNetworkError, TelegramRetryAfter

from . import keyboards as kb
from .checks import days_until, fmt_date, registrable_domain
from .costs import money
from .pingadmin import RK_MODES, PingAdminError
from .render import duration, e, fit, regions_lines, short_time
from .report import build_report
from .service import Service
from .sites import task_host, task_port, task_scheme, task_title, task_url, to_display_host

log = logging.getLogger(__name__)

STATE_KEYS = ("status", "log_status", "log_data", "rk", "rk_log_status", "rk_log_data")
# Пороги напоминаний (дней до окончания); -1 — уже истёк (отдельное сообщение после «0 дн.»).
SSL_LEVELS = (14, 7, 3, 1, 0, -1)
DOMAIN_LEVELS = (30, 14, 7, 3, 1, 0, -1)
EXPIRY_EVERY = 6 * 3600
API_FAIL_ALERT_AFTER = 5
BATCH_AFTER = 5  # больше изменений за один опрос — одним сообщением


def threshold(days: int, levels: tuple[int, ...]) -> int | None:
    """Наименьший порог, который уже достигнут: 5 дней при порогах (14, 7, 3) → 7."""
    reached = [level for level in levels if days <= level]
    return min(reached) if reached else None


class Monitor:
    def __init__(self, svc: Service, bot: Bot, chat_ids: list[int] | set[int],
                 fallback_ids: list[int] | set[int] | None = None):
        self.svc = svc
        self.bot = bot
        self.chat_ids = list(chat_ids)
        self.fallback_ids = [i for i in (fallback_ids or []) if i not in self.chat_ids]
        self.fail_count = 0
        self.api_down_alerted = False
        self._expiry_job: asyncio.Task | None = None
        self._last_expiry_run = 0.0
        self._outbox: list[tuple[str, object]] | None = None

    # ------------------------------------------------------------------ отправка
    async def _send(self, chat_id: int, text: str, markup=None) -> bool:
        for attempt in range(4):
            try:
                await self.bot.send_message(chat_id, text, reply_markup=markup)
                return True
            except TelegramRetryAfter as exc:  # лимит Telegram (~20 сообщений в минуту в группу)
                await asyncio.sleep(min(exc.retry_after, 60) + 1)
            except TelegramMigrateToChat as exc:  # группу превратили в супергруппу — новый ID
                log.warning("Чат %s стал супергруппой %s — обновите ALERT_CHAT_IDS", chat_id, exc.migrate_to_chat_id)
                self.chat_ids = [exc.migrate_to_chat_id if c == chat_id else c for c in self.chat_ids]
                chat_id = exc.migrate_to_chat_id
            except TelegramNetworkError as exc:
                log.warning("Telegram недоступен (%s), повтор через %s с", exc, 2 ** attempt)
                await asyncio.sleep(2 ** attempt)
            except TelegramAPIError as exc:
                log.warning("Не удалось отправить уведомление в %s: %s", chat_id, exc)
                return False
        return False

    async def notify(self, text: str, markup=None) -> int:
        """Отправляет сообщение во все чаты для оповещений. Возвращает, во сколько доставлено."""
        if self._outbox is not None:  # идёт опрос — копим, отправим пачкой
            self._outbox.append((text, markup))
            return len(self.chat_ids)
        return await self._deliver(fit(text), markup)

    async def _deliver(self, text: str, markup=None) -> int:
        sent = 0
        for chat_id in list(self.chat_ids):
            sent += await self._send(chat_id, text, markup)
        if not sent and self.chat_ids and self.fallback_ids:
            log.warning("Оповещение не доставлено ни в один чат — отправляю администраторам")
            for chat_id in self.fallback_ids:
                sent += await self._send(chat_id, text, markup)
        return sent

    async def _flush(self) -> None:
        outbox, self._outbox = self._outbox or [], None
        if len(outbox) <= BATCH_AFTER:
            for text, markup in outbox:
                await self._deliver(fit(text), markup)
            return
        chunk = f"⚠️ <b>Изменений сразу: {len(outbox)}</b>"
        for text, _ in outbox:
            if len(chunk) + len(text) + 2 > 3900:
                await self._deliver(chunk)
                chunk = ""
            chunk = f"{chunk}\n\n{text}" if chunk else text
        if chunk:
            await self._deliver(chunk)

    # ------------------------------------------------------------------ цикл
    async def run(self) -> None:
        if not self.chat_ids:
            # Без получателей монитор только «съел» бы оповещения: отметил бы их отправленными.
            log.warning("Некому присылать оповещения (ADMIN_IDS и ALERT_CHAT_IDS пусты) — монитор не запущен.")
            return
        await asyncio.sleep(2)
        try:
            while True:
                try:
                    await self.tick()
                except asyncio.CancelledError:
                    raise
                except Exception:
                    log.exception("Ошибка в цикле мониторинга")
                await asyncio.sleep(self.svc.cfg.poll_interval)
        finally:
            if self._expiry_job and not self._expiry_job.done():
                self._expiry_job.cancel()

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
        self._outbox = []
        try:
            await self.diff(tasks)
        finally:
            await self._flush()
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
        if tasks:  # пустой список мог прийти по ошибке — не забываем состояния из-за одного ответа
            for tid in states:
                if tid not in seen:
                    store.delete_state(tid)

    async def compare(self, task: dict, prev: dict, cur: dict) -> None:
        tid = task["tid"]
        title = e(task_title(task))
        prefs = self.svc.store.get_prefs(tid)
        active = cur.get("status") == 1
        was_active = prev.get("status") == 1
        checked = bool(cur.get("log_data"))

        if prefs["alerts"] and active and checked:
            was_down = was_active and prev.get("log_status") == 0
            if cur.get("log_status") == 0 and not was_down:
                # В том числе сайт, который включили после паузы, а он не работает.
                await self.alert_down(task)
            elif cur.get("log_status") == 1 and was_down:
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
        if self.svc.store.get_prefs(tid)["servers"] != "auto":
            try:
                regions = await self.svc.region_status(tid)
            except PingAdminError:
                regions = []
            if regions:
                lines.append("🗺 Серверы:")
                lines += regions_lines(regions)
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
        try:
            await self.check_balance(tasks)
        except Exception:
            log.exception("Ошибка при проверке баланса")

    async def _check_expiries(self, tasks: list[dict]) -> None:
        svc = self.svc
        prefs = svc.store.all_prefs()
        ssl_hosts: dict[tuple[str, int | None], dict] = {}
        domains: dict[str, str] = {}
        for task in tasks:
            if int(task.get("status", 1)) != 1 or not prefs.get(task["tid"], svc.store.PREF_DEFAULTS)["expiry"]:
                continue
            host = task_host(task)
            scheme = task_scheme(task)
            if not host or scheme is None:
                continue
            if scheme == "https":
                ssl_hosts.setdefault((host, task_port(task)), task)
            domain = registrable_domain(host)
            if domain:
                domains.setdefault(domain, host)

        for host, port in ssl_hosts:
            try:
                await self._ssl_alert(host, port)
            except Exception:  # одна проблемная запись не должна останавливать остальные
                log.exception("Ошибка при проверке SSL %s", host)

        for domain, host in domains.items():
            try:
                await self._domain_alert(domain, host)
            except Exception:
                log.exception("Ошибка при проверке домена %s", domain)

    async def _ssl_alert(self, host: str, port: int | None) -> None:
        info = await self.svc.ssl_info(host, port=port)
        days = days_until(info.get("expires_at")) if info else None
        if days is None:
            return
        level = threshold(days, SSL_LEVELS)
        if level is None or (info.get("notified") is not None and level >= info["notified"]):
            return
        name = e(to_display_host(host) + (f":{port}" if port and port != 443 else ""))
        if days < 0:
            text = f"⛔ <b>SSL-сертификат {name} истёк</b> {fmt_date(info['expires_at'])} — браузеры показывают ошибку."
        else:
            text = (f"🔒 <b>SSL-сертификат {name} истекает через {days} дн.</b> "
                    f"({fmt_date(info['expires_at'])}). Не забудьте обновить.")
        if info.get("info"):
            text += f"\nВыдан: {e(info['info'])}"
        if await self.notify(text):
            self.svc.store.set_notified("ssl", info["name"], level)

    async def _domain_alert(self, domain: str, host: str) -> None:
        info = await self.svc.domain_info(host)
        days = days_until(info.get("expires_at")) if info else None
        if days is None:
            return
        level = threshold(days, DOMAIN_LEVELS)
        if level is None or (info.get("notified") is not None and level >= info["notified"]):
            return
        name = e(to_display_host(domain))
        registrar = f" · регистратор: {e(info['info'])}" if info.get("info") else ""
        if days < 0:
            text = (f"⛔ <b>Срок оплаты домена {name} истёк</b> {fmt_date(info['expires_at'])}{registrar}.\n"
                    "Сайт может перестать открываться — срочно продлите домен.")
        else:
            text = (f"🌐 <b>Оплата домена {name} заканчивается через {days} дн.</b> "
                    f"({fmt_date(info['expires_at'])}){registrar}. Продлите заранее.")
        if await self.notify(text):
            self.svc.store.set_notified("domain", domain, level)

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
            sent = await self.notify(f"💰 <b>На счёте ping-admin заканчиваются деньги</b>\n"
                                     f"Баланс: {balance:.2f} $ · расход ≈ {money(daily)}/сутки — "
                                     f"хватит примерно на {days_left:.1f} дн.\n"
                                     "Когда деньги закончатся, ping-admin перестанет проверять сайты.")
            if sent:
                svc.store.set("balance_alert_date", today)
