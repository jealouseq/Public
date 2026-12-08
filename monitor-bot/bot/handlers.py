"""Обработчики Telegram: всё управление мониторингом — внутри бота."""
from __future__ import annotations

import asyncio
import logging
from urllib.parse import urlsplit

from aiogram import F, Router
from aiogram.exceptions import TelegramBadRequest
from aiogram.filters import Command, CommandObject, CommandStart, ExceptionTypeFilter, StateFilter
from aiogram.fsm.context import FSMContext
from aiogram.fsm.state import State, StatesGroup
from aiogram.types import CallbackQuery, ErrorEvent, InlineKeyboardMarkup, Message

from . import keyboards as kb
from . import render
from .checks import check_http
from .costs import daily_cost, money
from .pingadmin import PERIODS, RK_MODES, PingAdminError
from .report import balance_text, build_report
from .service import Service
from .sites import SiteInput, normalize_url, parse_sites, task_title, task_url, to_display_host

log = logging.getLogger(__name__)
router = Router(name="main")


class AddStates(StatesGroup):
    waiting = State()
    confirm = State()


class CheckStates(StatesGroup):
    waiting = State()


WELCOME = """👋 <b>Мониторинг сайтов через ping-admin.com</b>

Что умеет бот:
• 🟢/🔴 следит, работает ли сайт, и сразу пишет, если он упал или поднялся;
• 🛡 проверяет домен и IP по реестру Роскомнадзора (ping-admin, раз в час) и сообщает о блокировке;
• 🌍 по желанию проверяет сайт из российских точек — видно, открывается ли он у провайдеров РФ;
• 🦠 проверка на вирусы по базам Google/Яндекс;
• 🔒🌐 предупреждает об окончании SSL-сертификата и оплаты домена;
• ⚡ разовая проверка любого адреса, 💰 баланс и расход, 📈 ежедневная сводка.

Просто пришлите адрес сайта (или список) — бот предложит проверить или добавить его.
Команды: /sites /add /check /balance /report /settings /help"""

HELP = """<b>Как пользоваться</b>

<b>➕ Добавить</b> — пришлите адрес или список, по одному в строке. Название — через «|»:
<code>example.com | Магазин
https://shop.example.ru/catalog</code>
Перед добавлением бот покажет стоимость и попросит подтвердить.

<b>📋 Мои сайты</b> — список всех задач ping-admin. В карточке сайта: статус, РКН, вирусы, SSL, домен,
статистика, «⚡ Проверить сейчас», вкл/выкл проверок, периодичность, пауза, удаление.

<b>🛡 РКН</b> — ping-admin раз в час ищет домен и все IP из A-записей в реестре Роскомнадзора
(режим можно уточнить: «⚙️ Режим РКН»). Уведомление приходит при попадании в реестр и при исключении.

<b>🌍 Из России</b> — проверки идут из нескольких точек в РФ и одной за рубежом независимо.
Если из РФ сайт не открывается, а из-за рубежа работает, — бот подсветит возможную блокировку.

<b>⚡ Проверить URL</b> — мгновенная проверка с сервера, где запущен бот (не тратит баланс ping-admin).

Значки: 🟢 работает · 🔴 не работает · ⏸ пауза · 🚫 найден в реестре · 🦠 вирусы
/cancel — отменить текущее действие."""


# --------------------------------------------------------------------------- утилиты


async def edit(message: Message, text: str, markup: InlineKeyboardMarkup | None = None) -> None:
    text = render.fit(text)
    try:
        await message.edit_text(text, reply_markup=markup)
    except TelegramBadRequest as exc:
        reason = str(exc).lower()
        if "not modified" in reason:
            return
        if "can't be edited" in reason or "not found" in reason:
            await message.answer(text, reply_markup=markup)
            return
        raise


async def card_view(svc: Service, tid: int, page: int) -> tuple[str, InlineKeyboardMarkup] | None:
    task = await svc.task(tid)
    if task is None:
        return None
    prefs = svc.store.get_prefs(tid)
    ssl_info, domain_info = await svc.expiry_for_task(task)
    regions = None
    if prefs["regions"]:
        try:
            regions = await svc.region_status(tid)
        except PingAdminError:
            regions = []
    text = render.card(
        task,
        now=svc.now(),
        since=svc.parse_api_time(task.get("log_data")),
        cost_day=svc.task_cost(task),
        rk_mode=svc.rk_mode(task),
        ssl_info=ssl_info,
        domain_info=domain_info,
        regions=regions,
        regions_enabled=bool(prefs["regions"]),
    )
    return text, kb.card(task, page, bool(prefs["regions"]))


async def show_card(message: Message, svc: Service, tid: int, page: int = 0, *, new: bool = False) -> None:
    view = await card_view(svc, tid, page)
    if view is None:
        text, markup = "❔ Задача не найдена — возможно, её удалили в ping-admin.", kb.back_to_list(page)
    else:
        text, markup = view
    if new:
        await message.answer(text, reply_markup=markup)
    else:
        await edit(message, text, markup)


async def direct_check(svc: Service, url: str, task: dict | None) -> str:
    host = urlsplit(url).hostname or ""
    probe = task or {"tid": 0, "tip": "https" if url.startswith("https") else "http", "name": host}
    res, (ssl_info, domain_info) = await asyncio.gather(
        check_http(svc.session, url, timeout=svc.cfg.check_timeout),
        svc.expiry_for_task(probe, force=True, wait=svc.cfg.check_timeout + 5),
    )
    return render.http_result(res, ssl_info, domain_info, task)


def callback_message(cb: CallbackQuery) -> Message | None:
    return cb.message if isinstance(cb.message, Message) else None


# --------------------------------------------------------------------------- ошибки


@router.errors(ExceptionTypeFilter(PingAdminError))
async def on_api_error(event: ErrorEvent) -> None:
    text = f"⚠️ ping-admin: {event.exception}"
    update = event.update
    if update.callback_query:
        try:
            await update.callback_query.answer(text[:200], show_alert=True)
            return
        except TelegramBadRequest:
            msg = callback_message(update.callback_query)
            if msg:
                await msg.answer(render.e(text))
            return
    if update.message:
        await update.message.answer(render.e(text))


# --------------------------------------------------------------------------- команды и меню


@router.message(CommandStart())
async def cmd_start(message: Message, state: FSMContext) -> None:
    await state.clear()
    await message.answer(WELCOME, reply_markup=kb.main_menu())


@router.message(Command("help"))
async def cmd_help(message: Message, state: FSMContext) -> None:
    await state.clear()
    await message.answer(HELP, reply_markup=kb.main_menu())


@router.message(Command("cancel"))
async def cmd_cancel(message: Message, state: FSMContext) -> None:
    await state.clear()
    await message.answer("Отменено.", reply_markup=kb.main_menu())


@router.message(Command("sites"))
@router.message(F.text == kb.BTN_SITES)
async def cmd_sites(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    tasks = await svc.tasks(max_age=0)
    pages = max(1, (len(tasks) + kb.PAGE_SIZE - 1) // kb.PAGE_SIZE)
    await message.answer(render.sites_list(tasks, 0, pages), reply_markup=kb.sites_list(tasks, 0))


@router.message(Command("balance"))
@router.message(F.text == kb.BTN_BALANCE)
async def cmd_balance(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    tasks = await svc.tasks(max_age=0)
    lines = [await balance_text(svc, tasks)]
    top = sorted((t for t in tasks if svc.task_cost(t) > 0), key=svc.task_cost, reverse=True)[:7]
    if top:
        lines.append("\n<b>Самые затратные:</b>")
        lines += [f"• {render.e(render.host_of(t))} — {money(svc.task_cost(t) * 30)}/мес" for t in top]
    lines.append("\nПополнить счёт можно в личном кабинете ping-admin.com.")
    await message.answer("\n".join(lines))


@router.message(Command("report"))
@router.message(F.text == kb.BTN_REPORT)
async def cmd_report(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    wait = await message.answer("⏳ Собираю сводку…")
    await edit(wait, await build_report(svc))


def settings_text(s: dict) -> str:
    return ("⚙️ <b>Настройки для новых сайтов</b>\n"
            "Уже добавленные сайты настраиваются в их карточке. Нажатие на кнопку переключает значение.\n\n"
            "• <b>Метод</b>: HEAD дешевле, GET надёжнее (некоторые сайты не отвечают на HEAD); "
            "«авто» — бот сам проверит перед добавлением.\n"
            "• <b>Проверка SSL ping-admin</b>: считать ошибкой недействительный/просроченный сертификат.")


@router.message(Command("settings"))
@router.message(F.text == kb.BTN_SETTINGS)
async def cmd_settings(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    s = svc.settings()
    await message.answer(settings_text(s), reply_markup=kb.settings(s))


def _cycle(options: list, current):
    try:
        return options[(options.index(current) + 1) % len(options)]
    except ValueError:
        return options[0]


@router.callback_query(kb.CfgCb.filter())
async def cb_settings(cb: CallbackQuery, callback_data: kb.CfgCb, svc: Service, monitor) -> None:
    msg = callback_message(cb)
    s = svc.settings()
    key = callback_data.key
    if key == "test":
        await monitor.notify("🔔 Тестовое уведомление: бот на связи и сможет прислать оповещение.")
        await cb.answer("Отправлено")
        return
    if key == "period":
        s = svc.update_settings(period=_cycle([1, 2, 3, 5, 10, 15, 30, 60], s["period"]))
    elif key == "method":
        s = svc.update_settings(method=_cycle(["auto", "head", "get"], s["method"]))
    elif key in ("rk", "sb", "ssl"):
        s = svc.update_settings(**{key: not s[key]})
    elif key == "rk_ip":
        s = svc.update_settings(rk_ip=_cycle(list(RK_MODES), s["rk_ip"]))
    elif key == "report_hour":
        s = svc.update_settings(report_hour=_cycle([-1, 8, 9, 10, 12, 18, 21], s["report_hour"]))
    await cb.answer()
    if msg:
        await edit(msg, settings_text(s), kb.settings(s))


# --------------------------------------------------------------------------- добавление сайтов


async def ask_add(message: Message, state: FSMContext, svc: Service) -> None:
    await state.set_state(AddStates.waiting)
    s = svc.settings()
    rk = RK_MODES.get(s["rk_ip"], s["rk_ip"]) if s["rk"] else "выкл"
    await message.answer(
        "➕ Пришлите адрес сайта или список — по одному в строке.\n"
        "Название можно указать через «|»: <code>example.com | Магазин</code>\n\n"
        f"Новые сайты: раз в {s['period']} мин · РКН: {render.e(rk)} · вирусы: {'вкл' if s['sb'] else 'выкл'}\n"
        "Изменить — «⚙️ Настройки». Отмена — /cancel"
    )


async def prepare_add(message: Message, text: str, state: FSMContext, svc: Service) -> None:
    sites, bad = parse_sites(text)
    if not sites:
        await message.answer("Не нашёл ни одного адреса. Пример: <code>example.com</code> или "
                             "<code>https://example.com/page</code>. Отмена — /cancel")
        return
    tasks = await svc.tasks()
    new = [s for s in sites if not svc.find_task(tasks, s.url)]
    dup = [s for s in sites if s not in new]
    s = svc.settings()
    lines: list[str] = []
    if new:
        lines.append(f"Добавить в мониторинг ping-admin ({len(new)}):")
        for site in new[:30]:
            line = f"• {render.e(to_display_host(site.host))}"
            path = site.url.split(site.host, 1)[-1]
            if path not in ("/", ""):
                line += render.e(path)
            if site.name:
                line += f" — {render.e(site.name)}"
            lines.append(line)
        if len(new) > 30:
            lines.append(f"… и ещё {len(new) - 30}")
    if dup:
        lines.append("\nУже на мониторинге (пропускаю): " + ", ".join(render.e(to_display_host(x.host)) for x in dup))
    if bad:
        lines.append("\nНе понял: " + ", ".join(render.e(x) for x in bad[:10]))
    if not new:
        await state.clear()
        await message.answer("\n".join(lines).strip() or "Нечего добавлять.")
        return
    tip = "https_get" if s["method"] == "get" else "https"
    per_site = daily_cost(tip=tip, period=s["period"], active=True, rk=s["rk"], sb=s["sb"])
    rk = RK_MODES.get(s["rk_ip"], s["rk_ip"]) if s["rk"] else "выкл"
    lines.append(f"\nПроверка раз в {s['period']} мин · РКН: {render.e(rk)} · вирусы: {'вкл' if s['sb'] else 'выкл'}")
    lines.append(f"💸 ≈ {money(per_site * 30)}/мес за сайт" +
                 (f", всего ≈ {money(per_site * 30 * len(new))}/мес" if len(new) > 1 else ""))
    await state.set_state(AddStates.confirm)
    await state.update_data(sites=[{"url": x.url, "scheme_given": x.scheme_given, "name": x.name} for x in new])
    await message.answer("\n".join(lines), reply_markup=kb.confirm_add())


@router.message(Command("add"))
async def cmd_add(message: Message, command: CommandObject, state: FSMContext, svc: Service) -> None:
    if command.args:
        await prepare_add(message, command.args, state, svc)
    else:
        await ask_add(message, state, svc)


@router.message(F.text == kb.BTN_ADD)
async def btn_add(message: Message, state: FSMContext, svc: Service) -> None:
    await ask_add(message, state, svc)


@router.message(AddStates.waiting, F.text)
async def got_sites(message: Message, state: FSMContext, svc: Service) -> None:
    await prepare_add(message, message.text or "", state, svc)


@router.callback_query(kb.AddCb.filter())
async def cb_add(cb: CallbackQuery, callback_data: kb.AddCb, state: FSMContext, svc: Service) -> None:
    msg = callback_message(cb)
    data = await state.get_data()
    raw_sites = data.get("sites") if await state.get_state() == AddStates.confirm.state else None
    if callback_data.action == "cancel":
        await state.clear()
        await cb.answer("Отменено")
        if msg:
            await edit(msg, "Добавление отменено.")
        return
    if not raw_sites:
        await cb.answer("Список устарел — пришлите адреса заново.", show_alert=True)
        return
    await state.clear()
    await cb.answer()
    sites = [SiteInput(**item) for item in raw_sites]
    if msg:
        await edit(msg, f"⏳ Добавляю {len(sites)} … это может занять до минуты.")
    results = await svc.add_sites(sites)
    ok = [r for r in results if r.tid]
    lines = [f"<b>Добавлено: {len(ok)} из {len(results)}</b>"]
    for r in results:
        host = render.e(to_display_host(r.site.host))
        if r.tid:
            method = "GET" if r.tip.endswith("_get") else "HEAD"
            lines.append(f"✅ {host} — ID {r.tid} · {r.tip.split('_')[0].upper()} {method}")
        else:
            lines.append(f"❌ {host} — {render.e(r.error)}")
    if ok:
        lines.append("\nПервая проверка — в течение нескольких минут, проверка по реестру РКН — в течение часа. "
                     "Об изменениях бот напишет сам.")
    if msg:
        await edit(msg, "\n".join(lines))
        if len(ok) == 1:
            await show_card(msg, svc, ok[0].tid, new=True)


# --------------------------------------------------------------------------- разовая проверка


async def ask_check(message: Message, state: FSMContext) -> None:
    await state.set_state(CheckStates.waiting)
    await message.answer("⚡ Пришлите адрес для проверки (например, <code>example.com</code>). Отмена — /cancel")


async def do_check(message: Message, text: str, state: FSMContext, svc: Service) -> None:
    parsed = normalize_url((text.split() or [""])[0])
    if not parsed:
        await message.answer("Не понял адрес. Пример: <code>example.com</code>. Отмена — /cancel")
        return
    url, _ = parsed
    await state.clear()
    wait = await message.answer(f"⏳ Проверяю {render.e(to_display_host(urlsplit(url).hostname or url))}…")
    try:
        task = svc.find_task(await svc.tasks(), url)
    except PingAdminError:
        task = None
    text_out = await direct_check(svc, url, task)
    if task:
        markup = kb.open_site(task["tid"], with_check=False)
    else:
        await state.set_data({"pending": url})
        markup = kb.quick_add()
    await edit(wait, text_out, markup)


@router.message(Command("check"))
async def cmd_check(message: Message, command: CommandObject, state: FSMContext, svc: Service) -> None:
    if command.args:
        await do_check(message, command.args, state, svc)
    else:
        await ask_check(message, state)


@router.message(F.text == kb.BTN_CHECK)
async def btn_check(message: Message, state: FSMContext) -> None:
    await ask_check(message, state)


@router.message(CheckStates.waiting, F.text)
async def got_check(message: Message, state: FSMContext, svc: Service) -> None:
    await do_check(message, message.text or "", state, svc)


# --------------------------------------------------------------------------- свободный текст


@router.message(StateFilter(None), F.text)
async def free_text(message: Message, state: FSMContext) -> None:
    sites, _ = parse_sites(message.text or "")
    if not sites or (message.text or "").startswith("/"):
        await message.answer("Не понял. Пришлите адрес сайта или воспользуйтесь меню. /help — подсказка.",
                             reply_markup=kb.main_menu())
        return
    await state.set_data({"pending": message.text})
    what = render.e(to_display_host(sites[0].host)) if len(sites) == 1 else f"{len(sites)} адресами"
    await message.answer(f"Что сделать с {what}?", reply_markup=kb.quick_actions(len(sites) == 1))


@router.callback_query(kb.QuickCb.filter())
async def cb_quick(cb: CallbackQuery, callback_data: kb.QuickCb, state: FSMContext, svc: Service) -> None:
    msg = callback_message(cb)
    pending = (await state.get_data()).get("pending")
    if not pending or not msg:
        await cb.answer("Пришлите адрес ещё раз.", show_alert=True)
        return
    await cb.answer()
    await msg.edit_reply_markup(reply_markup=None)
    if callback_data.action == "check":
        await do_check(msg, pending, state, svc)
    else:
        await prepare_add(msg, pending, state, svc)


# --------------------------------------------------------------------------- список и карточка


@router.callback_query(kb.ListCb.filter())
async def cb_list(cb: CallbackQuery, callback_data: kb.ListCb, svc: Service) -> None:
    msg = callback_message(cb)
    if not msg:
        await cb.answer("Сообщение устарело — нажмите «📋 Мои сайты».", show_alert=True)
        return
    tasks = await svc.tasks(max_age=3)
    pages = max(1, (len(tasks) + kb.PAGE_SIZE - 1) // kb.PAGE_SIZE)
    page = min(callback_data.page, pages - 1)
    await cb.answer()
    await edit(msg, render.sites_list(tasks, page, pages), kb.sites_list(tasks, page))


@router.callback_query(kb.SiteCb.filter())
async def cb_site(cb: CallbackQuery, callback_data: kb.SiteCb, svc: Service) -> None:
    msg = callback_message(cb)
    if not msg:
        await cb.answer("Сообщение устарело — нажмите «📋 Мои сайты».", show_alert=True)
        return
    action, tid, arg = callback_data.action, callback_data.tid, callback_data.arg
    value, page = divmod(arg, 1000) if action in ("setperiod", "setrk") else (0, arg)

    if action == "open":
        await cb.answer()
        await show_card(msg, svc, tid, page)
        return

    task = await svc.task(tid)
    if task is None:
        await cb.answer("Задача не найдена — возможно, её удалили.", show_alert=True)
        return
    title = render.e(task_title(task))

    if action == "now":
        url = task_url(task)
        if not url:
            await cb.answer("Для этого типа проверки разовая HTTP-проверка недоступна.", show_alert=True)
            return
        await cb.answer("Проверяю…")
        await msg.answer(await direct_check(svc, url, task), reply_markup=kb.open_site(tid, with_check=False))
    elif action == "stats":
        await cb.answer()
        await edit(msg, render.stats(task, await svc.stats(tid)), kb.back_to_card(tid, page))
    elif action == "regions":
        if svc.store.get_prefs(tid)["regions"]:
            await svc.set_regions(tid, False)
            await cb.answer("Проверка из регионов выключена")
            await show_card(msg, svc, tid, page)
        else:
            points = await svc.pick_points()
            if not points:
                await cb.answer("Не удалось получить точки мониторинга ping-admin.", show_alert=True)
                return
            now_cost = svc.task_cost(task)
            new_cost = daily_cost(tip=str(task.get("tip")), period=int(task.get("period") or 5), active=True,
                                  rk=int(task.get("rk") or 0) == 1, sb=int(task.get("sb") or 0) == 1,
                                  points=len(points))
            names = "\n".join(f"• {render.flag_for(p['id'])} {render.e(p.get('name', p['id']))}" for p in points)
            await cb.answer()
            await edit(
                msg,
                f"🌍 <b>Проверка из России: {title}</b>\n\n"
                f"ping-admin будет проверять сайт независимо из {len(points)} точек:\n{names}\n\n"
                "Если из российских точек сайт не открывается, а из-за рубежа работает, — "
                "это признак блокировки провайдерами (даже если домена нет в реестре).\n\n"
                f"💸 Стоимость: ≈ {money(new_cost * 30)}/мес вместо {money(now_cost * 30)}/мес.",
                kb.confirm_regions(tid, page),
            )
    elif action == "regyes":
        points = await svc.set_regions(tid, True)
        await cb.answer(f"Включено: {len(points)} точек")
        await show_card(msg, svc, tid, page)
    elif action == "rk":
        enable = int(task.get("rk") or 0) != 1
        await svc.set_rk(tid, enable)
        await cb.answer("Проверка РКН включена — первая в течение часа" if enable else "Проверка РКН выключена",
                        show_alert=enable)
        await show_card(msg, svc, tid, page)
    elif action == "rkmode":
        await cb.answer()
        await edit(msg, f"⚙️ <b>Режим проверки по чёрным спискам: {title}</b>\n\n"
                        "«IP» — искать в реестре и IP-адреса сайта (на общем хостинге/CDN IP может быть "
                        "заблокирован из-за чужого сайта, но и ваш сайт тогда будет недоступен).\n"
                        "«Spamhaus и др.» — дополнительно спам-базы (важно для почты, а не для блокировок).",
                   kb.rk_modes(tid, svc.rk_mode(task), page))
    elif action == "setrk":
        await svc.set_rk_mode(tid, value)
        await cb.answer("Режим сохранён")
        await show_card(msg, svc, tid, page)
    elif action == "sb":
        enable = int(task.get("sb") or 0) != 1
        await svc.set_sb(tid, enable)
        await cb.answer("Проверка на вирусы включена" if enable else "Проверка на вирусы выключена")
        await show_card(msg, svc, tid, page)
    elif action == "period":
        def cost_for(minutes: int) -> float:
            return daily_cost(tip=str(task.get("tip")), period=minutes, active=True,
                              rk=int(task.get("rk") or 0) == 1, sb=int(task.get("sb") or 0) == 1,
                              points=svc.points_count(tid))

        await cb.answer()
        await edit(msg, f"⏱ <b>Как часто проверять {title}?</b>\nРядом — примерная стоимость в месяц.",
                   kb.periods(task, page, cost_for))
    elif action == "setperiod":
        if value not in PERIODS:
            await cb.answer("Недопустимое значение", show_alert=True)
            return
        await svc.set_period(tid, value)
        await cb.answer(f"Теперь раз в {value} мин")
        await show_card(msg, svc, tid, page)
    elif action == "pause":
        active = int(task.get("status", 1)) == 1
        await svc.set_active(tid, not active)
        await cb.answer("Мониторинг приостановлен" if active else "Мониторинг включён")
        await show_card(msg, svc, tid, page)
    elif action == "del":
        await cb.answer()
        await edit(msg, f"🗑 Удалить <b>{title}</b> из мониторинга ping-admin?\n"
                        "Задача и история её проверок будут удалены безвозвратно.",
                   kb.confirm_delete(tid, page))
    elif action == "delyes":
        await svc.delete(tid)
        await cb.answer("Удалено")
        await edit(msg, f"🗑 <b>{title}</b> удалён из мониторинга.", kb.back_to_list(page))
    else:
        await cb.answer()
