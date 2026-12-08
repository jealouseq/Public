"""Обработчики Telegram: всё управление мониторингом — внутри бота."""
from __future__ import annotations

import asyncio
import logging
from urllib.parse import urlsplit

from aiogram import Bot, F, Router
from aiogram.exceptions import TelegramBadRequest
from aiogram.filters import Command, CommandObject, CommandStart, ExceptionTypeFilter, StateFilter
from aiogram.fsm.context import FSMContext
from aiogram.fsm.state import State, StatesGroup
from aiogram.types import CallbackQuery, ErrorEvent, InlineKeyboardMarkup, Message

from . import keyboards as kb
from . import render
from .checks import check_http
from .costs import daily_cost, money
from .icons import ICONS, Icons
from .pingadmin import PERIODS, RK_MODES, PingAdminError
from .report import balance_text, build_report
from .service import PER_REGION, SERVER_HINTS, SERVERS, Service
from .sites import SiteInput, normalize_url, parse_sites, task_host, task_title, task_url, to_display_host

log = logging.getLogger(__name__)
router = Router(name="main")
# Сообщения — только в личке: в группе для оповещений бот не отвечает на обычную переписку.
# Кнопки (в том числе под оповещениями в группе) работают везде.
router.message.filter(F.chat.type == "private")


class AddStates(StatesGroup):
    waiting = State()
    confirm = State()


class CheckStates(StatesGroup):
    waiting = State()


class RenameStates(StatesGroup):
    waiting = State()


class IconStates(StatesGroup):
    waiting = State()


WELCOME = """👋 <b>Мониторинг сайтов через ping-admin.com</b>

Что умеет бот:
• 🔔 следит, работает ли сайт, и сразу пишет, если он упал или поднялся;
• 🛡 раз в час ищет домен и IP в реестре Роскомнадзора и сообщает о блокировке;
• 🗺 проверяет с серверов в России, в Европе или и там, и там — видно блокировку провайдерами;
• 🔒 напоминает об окончании SSL-сертификата и оплаты домена;
• ⚡ мгновенно проверяет любой адрес, показывает 💰 баланс и 📈 сводку.

Пришлите адрес сайта (или список) — бот предложит проверить его или поставить на мониторинг.
Команды: /sites /add /check /balance /report /settings /help"""

HELP = """<b>Как пользоваться</b>

<b>➕ Добавить</b> — пришлите адрес или список, по одному в строке. Название — через «|»:
<code>example.com | Магазин
https://shop.example.ru/catalog</code>
Перед добавлением выберите, что отслеживать: доступность, реестр РКН, сроки SSL и домена, серверы.
Бот покажет стоимость и добавит сайт только после подтверждения.

<b>📋 Мои сайты</b> — все задачи ping-admin, проблемные сверху. В карточке сайта — статус,
РКН, серверы, SSL, домен, статистика, «⚡ Проверить сейчас» и все настройки сайта.

<b>🛡 РКН</b> — ping-admin раз в час ищет домен и IP из A-записей в реестре Роскомнадзора.
Бот пишет, когда сайт попал в реестр и когда исключён.

<b>🗺 Серверы</b> — откуда проверять: Авто, Россия, Европа или Россия + Европа.
Если из России сайт не открывается, а из Европы работает, — бот подскажет, что похоже на блокировку.

<b>⚡ Проверить URL</b> — разовая проверка с сервера бота (баланс ping-admin не тратит).

Значки: 🟢 работает · 🔴 не работает · ⏸ пауза · 🚫 найден в реестре
Можно просто написать часть названия сайта — бот найдёт его в списке.
/icons — иконки, /cancel — отменить текущее действие."""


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


def callback_message(cb: CallbackQuery) -> Message | None:
    return cb.message if isinstance(cb.message, Message) else None


def problem_tasks(tasks: list[dict]) -> list[dict]:
    return [t for t in tasks if render.status_icon(t) == "🔴" or render.is_blocked(t)]


async def card_view(svc: Service, tid: int, page: int) -> tuple[str, InlineKeyboardMarkup] | None:
    task = await svc.task(tid)
    if task is None:
        return None
    prefs = svc.store.get_prefs(tid)
    ssl_info, domain_info = (await svc.expiry_for_task(task)) if prefs["expiry"] else (None, None)
    regions = None
    if prefs["servers"] != "auto":
        try:
            regions = await svc.region_status(tid)
        except PingAdminError:
            regions = []
    servers = SERVERS.get(prefs["servers"], "Авто")
    text = render.card(
        task,
        now=svc.now(),
        since=svc.parse_api_time(task.get("log_data")),
        cost_day=svc.task_cost(task),
        rk_mode=svc.rk_mode(task),
        ssl_info=ssl_info,
        domain_info=domain_info,
        prefs=prefs,
        servers=servers,
        regions=regions,
    )
    return text, kb.card(task, page, prefs)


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


def _cycle(options: list, current):
    """Следующее значение по кругу; для значения не из списка — ближайшее большее."""
    if current in options:
        return options[(options.index(current) + 1) % len(options)]
    if isinstance(current, (int, float)):
        return next((o for o in options if isinstance(o, (int, float)) and o > current), options[0])
    return options[0]


PENDING_KEEP = 5


async def remember_pending(state: FSMContext, message: Message, value: dict) -> None:
    """Запоминает ввод для кнопок под конкретным сообщением бота (не «последний ввод вообще»)."""
    data = await state.get_data()
    pending = dict(data.get("pending") or {})
    pending[str(message.message_id)] = value
    pending = dict(list(pending.items())[-PENDING_KEEP:])
    await state.update_data(pending=pending)


async def pending_for(state: FSMContext, message: Message) -> dict | None:
    return (await state.get_data()).get("pending", {}).get(str(message.message_id))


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
# Кнопки меню и команды зарегистрированы раньше шагов диалогов: нажатие кнопки меню
# посреди добавления сайта не должно восприниматься как адрес.


@router.message(CommandStart())
async def cmd_start(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    try:
        tasks = await svc.tasks(max_age=0)
    except PingAdminError:
        tasks = []
    if not tasks:
        await message.answer(WELCOME, reply_markup=kb.main_menu())
        return
    lines = ["👋 <b>Мониторинг сайтов</b>", "", f"Сайтов: {len(tasks)} — {render.summary_counts(tasks)}"]
    problems = problem_tasks(tasks)
    for task in problems[:8]:
        why = "🚫 в реестре РКН" if render.is_blocked(task) else f"не работает с {render.short_time(task.get('log_data'))}"
        lines.append(f"{render.status_icon(task)} {render.e(task_title(task))} — {why}")
    if not problems:
        lines.append("✅ Все сайты работают.")
    lines += ["", await balance_text(svc, tasks), "", "Меню — кнопками внизу, справка — /help"]
    await message.answer("\n".join(lines), reply_markup=kb.main_menu())


@router.message(Command("help"))
async def cmd_help(message: Message, state: FSMContext) -> None:
    await state.clear()
    await message.answer(HELP, reply_markup=kb.main_menu())


@router.message(Command("cancel"))
async def cmd_cancel(message: Message, state: FSMContext) -> None:
    await state.clear()
    await message.answer("Отменено.", reply_markup=kb.main_menu())


async def send_list(message: Message, svc: Service, page: int = 0, problems: bool = False, *,
                    new: bool = True, max_age: float = 0) -> None:
    tasks = await svc.tasks(max_age=max_age)
    bad = problem_tasks(tasks)
    shown = bad if problems else tasks
    pages = max(1, (len(shown) + kb.PAGE_SIZE - 1) // kb.PAGE_SIZE)
    page = min(max(0, page), pages - 1)
    text = render.sites_list(shown, page, pages, only_problems=problems)
    markup = kb.sites_list(shown, page, problems=problems, problems_count=len(bad), total=len(tasks))
    if new:
        await message.answer(text, reply_markup=markup)
    else:
        await edit(message, text, markup)


@router.message(Command("sites"))
@router.message(F.text.in_(kb.menu(kb.BTN_SITES)))
async def cmd_sites(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    await send_list(message, svc)


@router.message(Command("balance"))
@router.message(F.text.in_(kb.menu(kb.BTN_BALANCE)))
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
@router.message(F.text.in_(kb.menu(kb.BTN_REPORT)))
async def cmd_report(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    wait = await message.answer("⏳ Собираю сводку…")
    await edit(wait, await build_report(svc))


SETTINGS_TEXT = (
    "⚙️ <b>Настройки для новых сайтов</b>\n"
    "Уже добавленные сайты настраиваются в их карточке, а перед добавлением можно выбрать "
    "другие значения. Нажатие на кнопку переключает значение.\n\n"
    "• <b>Серверы</b>: откуда ping-admin проверяет сайт (Авто, Россия, Европа или оба региона).\n"
    "• <b>Метод</b>: HEAD дешевле, GET надёжнее (некоторые сайты не отвечают на HEAD); "
    "«авто» — бот сам проверит перед добавлением.\n"
    "• <b>Проверка SSL в ping-admin</b>: считать сайт неработающим при недействительном сертификате."
)


@router.message(Command("settings"))
@router.message(F.text.in_(kb.menu(kb.BTN_SETTINGS)))
async def cmd_settings(message: Message, state: FSMContext, svc: Service) -> None:
    await state.clear()
    await message.answer(SETTINGS_TEXT, reply_markup=kb.settings(svc.settings()))


@router.message(Command("add"))
async def cmd_add(message: Message, command: CommandObject, state: FSMContext, svc: Service) -> None:
    if command.args:
        await prepare_add(message, command.args, state, svc)
    else:
        await ask_add(message, state)


@router.message(F.text.in_(kb.menu(kb.BTN_ADD)))
async def btn_add(message: Message, state: FSMContext) -> None:
    await ask_add(message, state)


@router.message(Command("check"))
async def cmd_check(message: Message, command: CommandObject, state: FSMContext, svc: Service) -> None:
    if command.args:
        await do_check(message, command.args, state, svc)
    else:
        await ask_check(message, state)


@router.message(F.text.in_(kb.menu(kb.BTN_CHECK)))
async def btn_check(message: Message, state: FSMContext) -> None:
    await ask_check(message, state)


@router.message(Command("icons"))
async def cmd_icons(message: Message, state: FSMContext, icons: Icons) -> None:
    await state.clear()
    await message.answer(icons_text(icons), reply_markup=kb.icons(icons.user_enabled, bool(icons.overrides())))


# --------------------------------------------------------------------------- настройки


@router.callback_query(kb.CfgCb.filter())
async def cb_settings(cb: CallbackQuery, callback_data: kb.CfgCb, svc: Service, monitor) -> None:
    msg = callback_message(cb)
    s = svc.settings()
    key = callback_data.key
    if key == "test":
        await cb.answer("Отправляю…")
        sent = await monitor.notify("🔔 Тестовое уведомление: бот на связи и сможет прислать оповещение.")
        if msg:
            total = len(monitor.chat_ids)
            await msg.answer(f"🔔 Доставлено в {sent} из {total} чатов." if sent == total and total else
                             f"⚠️ Доставлено в {sent} из {total} чатов. Проверьте ALERT_CHAT_IDS и что бот "
                             "добавлен в эти чаты (подробности — в логе бота).")
        return
    if key == "show":
        await cb.answer()
        if msg:
            await edit(msg, SETTINGS_TEXT, kb.settings(s))
        return
    if key == "period":
        s = svc.update_settings(period=_cycle([1, 2, 3, 5, 10, 15, 30, 60], s["period"]))
    elif key == "servers":
        s = svc.update_settings(servers=_cycle(list(SERVERS), s["servers"]))
    elif key == "method":
        s = svc.update_settings(method=_cycle(["auto", "head", "get"], s["method"]))
    elif key in ("rk", "ssl"):
        s = svc.update_settings(**{key: not s[key]})
    elif key == "rk_ip":
        s = svc.update_settings(rk_ip=_cycle(list(RK_MODES), s["rk_ip"]))
    elif key == "report_hour":
        s = svc.update_settings(report_hour=_cycle([-1, 8, 9, 10, 12, 18, 21], s["report_hour"]))
    await cb.answer()
    if msg:
        await edit(msg, SETTINGS_TEXT, kb.settings(s))


# --------------------------------------------------------------------------- иконки


def icons_text(icons: Icons) -> str:
    lines = ["🎨 <b>Иконки</b>", ""]
    if icons.pack_info:
        packs = []
        for pack in icons.pack_info:
            link = f'<a href="https://t.me/addemoji/{render.e(pack["name"])}">{render.e(pack["name"])}</a>'
            packs.append(f"{link} — {pack['count']} шт." if "count" in pack else f"{link} — не загрузился")
        lines.append("Наборы: " + ", ".join(packs))
    if not icons.packs:
        lines.append("⏸ Иконки выключены в .env (ICON_PACKS пуст).")
    elif not icons.user_enabled:
        lines.append("⏸ Иконки выключены — бот использует обычные эмодзи.")
    elif icons.failed:
        lines.append(f"⛔ Telegram не принял иконки: «{render.e(icons.failed)}».\n"
                     "Кастомные эмодзи в ботах работают, только если у владельца бота есть Telegram Premium. "
                     "После подключения Premium нажмите «▶️ Включить иконки».")
    else:
        lines.append("✅ Иконки включены: значки в сообщениях и на кнопках берутся из наборов.")
    plain = [emoji for emoji in ICONS if not icons.icon_id(emoji)]
    if plain:
        lines.append("Без иконки (обычный эмодзи): " + " ".join(plain))
    custom = len(icons.overrides())
    lines += ["", "Чтобы заменить значок, нажмите на него и пришлите любой эмодзи из Premium-набора."
              + (f"\nЗаменено вручную: {custom}." if custom else "")]
    return "\n".join(lines)


async def show_icons(message: Message, icons: Icons, *, new: bool = False) -> None:
    text, markup = icons_text(icons), kb.icons(icons.user_enabled, bool(icons.overrides()))
    if new:
        await message.answer(text, reply_markup=markup)
    else:
        await edit(message, text, markup)


@router.callback_query(kb.IconCb.filter())
async def cb_icons(cb: CallbackQuery, callback_data: kb.IconCb, state: FSMContext, icons: Icons, bot: Bot) -> None:
    msg = callback_message(cb)
    action = callback_data.action
    if not msg:
        await cb.answer()
        return
    if action == "pick":
        if not 0 <= callback_data.index < len(kb.ICON_LIST):
            await cb.answer("Устаревшая кнопка", show_alert=True)
            return
        emoji, (label, _) = kb.ICON_LIST[callback_data.index]
        await state.set_state(IconStates.waiting)
        await state.set_data({"emoji": emoji})
        await cb.answer()
        await msg.answer(f"{emoji} <b>{render.e(label)}</b>\n"
                         "Пришлите один эмодзи из любого Premium-набора — он заменит этот значок.\n"
                         "«-» — вернуть значок по умолчанию, /cancel — отмена.")
        return
    if action == "reload":
        await cb.answer("Загружаю наборы…")
        await icons.load(bot)
    elif action == "toggle":
        icons.set_enabled(not icons.user_enabled)
        await cb.answer("Иконки включены" if icons.user_enabled else "Иконки выключены")
    elif action == "reset":
        icons.reset_overrides()
        await cb.answer("Иконки по умолчанию")
    else:
        await cb.answer()
    await show_icons(msg, icons)


# --------------------------------------------------------------------------- добавление сайтов


async def ask_add(message: Message, state: FSMContext) -> None:
    await state.set_state(AddStates.waiting)
    await message.answer(
        "➕ Пришлите адрес сайта или список — по одному в строке.\n"
        "Название можно указать через «|»: <code>example.com | Магазин</code>\n"
        "Затем выберите, что отслеживать. Отмена — /cancel"
    )


def add_text(data: dict, svc: Service) -> str:
    sites, dup, bad, opts = data["sites"], data.get("dup", []), data.get("bad", []), data["opts"]
    lines = [f"➕ <b>Добавить в мониторинг ({len(sites)}):</b>"]
    for site in sites[:30]:
        host = urlsplit(site["url"]).hostname or site["url"]
        line = f"• {render.e(to_display_host(host))}"
        path = site["url"].split(host, 1)[-1]
        if path not in ("/", ""):
            line += render.e(path)
        if site.get("name"):
            line += f" — {render.e(site['name'])}"
        lines.append(line)
    if len(sites) > 30:
        lines.append(f"… и ещё {len(sites) - 30}")
    if dup:
        lines.append("Уже на мониторинге (пропускаю): " + ", ".join(render.e(x[:60]) for x in dup[:10])
                     + (f" и ещё {len(dup) - 10}" if len(dup) > 10 else ""))
    if bad:
        lines.append("Не понял: " + ", ".join(render.e(x[:60]) for x in bad[:10])
                     + (f" и ещё {len(bad) - 10}" if len(bad) > 10 else ""))

    def mark(on) -> str:
        return "✅" if on else "✖️"

    lines += [
        "",
        "<b>Что отслеживать</b> (нажимайте кнопки, чтобы включить или выключить):",
        f"{mark(opts['alerts'])} Доступность — "
        + (f"оповещение, если сайт упал или поднялся; проверка раз в {opts['period']} мин"
           if opts["alerts"] else f"без оповещений, проверка раз в {opts['period']} мин (нужна для РКН)"),
        f"{mark(opts['rk'])} Реестр РКН — раз в час: домен и IP в реестре Роскомнадзора",
        f"{mark(opts['expiry'])} Сроки SSL и домена — напомнить заранее (бесплатно, проверяет бот)",
        f"🗺 Серверы: <b>{SERVERS[opts['servers']]}</b> — {render.e(SERVER_HINTS[opts['servers']])}",
    ]
    per_site = svc.options_cost(opts)
    lines.append("")
    lines.append(f"💸 ≈ {money(per_site * 30)}/мес за сайт"
                 + (f", всего ≈ {money(per_site * 30 * len(sites))}/мес" if len(sites) > 1 else ""))
    return render.fit("\n".join(line if len(line) < 300 else line[:297] + "…" for line in lines))


async def prepare_add(message: Message, text: str, state: FSMContext, svc: Service) -> None:
    sites, bad = parse_sites(text)
    if not sites:
        await message.answer("Не нашёл ни одного адреса. Пример: <code>example.com</code> или "
                             "<code>https://example.com/page</code>. Отмена — /cancel")
        return
    tasks = await svc.tasks()
    new = [s for s in sites if not svc.find_same(tasks, s.url)]
    dup = [to_display_host(s.host) for s in sites if s not in new]
    if not new:
        await state.clear()
        known = svc.find_same(tasks, sites[0].url)
        await message.answer(render.fit("Уже на мониторинге: " + ", ".join(render.e(x) for x in dup[:50])),
                             reply_markup=kb.open_site(known["tid"]) if known and len(sites) == 1 else None)
        return
    data = {
        "sites": [{"url": x.url, "scheme_given": x.scheme_given, "name": x.name} for x in new],
        "dup": dup, "bad": bad, "opts": svc.add_options(),
    }
    await state.set_state(AddStates.confirm)
    sent = await message.answer(add_text(data, svc), reply_markup=kb.add_options(data["opts"]))
    data["msg_id"] = sent.message_id
    await state.set_data(data)


@router.callback_query(kb.AddCb.filter())
async def cb_add(cb: CallbackQuery, callback_data: kb.AddCb, state: FSMContext, svc: Service) -> None:
    msg = callback_message(cb)
    action = callback_data.action
    data = await state.get_data() if await state.get_state() == AddStates.confirm.state else {}
    current = bool(msg and data.get("sites") and data.get("msg_id") == msg.message_id)
    if action == "cancel":
        if current:  # отмена под старым сообщением не должна сбрасывать новое действие
            await state.clear()
        await cb.answer("Отменено")
        if msg:
            await edit(msg, "Добавление отменено.")
        return
    if not current or not msg:
        await cb.answer("Список устарел — пришлите адреса заново.", show_alert=True)
        return
    opts = data["opts"]
    if action != "ok":
        if action == "alerts":
            opts["alerts"] = not opts["alerts"]
            if opts["alerts"]:
                opts["period"] = data.pop("period_before", svc.settings()["period"])
            else:  # без оповещений частые проверки не нужны — экономим
                data["period_before"] = opts["period"]
                opts["period"] = 60
        elif action == "period":
            opts["period"] = _cycle(list(kb.ADD_PERIODS), opts["period"])
        elif action in ("rk", "expiry"):
            opts[action] = not opts[action]
        elif action == "servers":
            opts["servers"] = _cycle(list(SERVERS), opts["servers"])
        await state.set_data(data)
        await cb.answer()
        if msg:
            await edit(msg, add_text(data, svc), kb.add_options(opts))
        return

    await state.clear()
    await cb.answer()
    sites = [SiteInput(**item) for item in data["sites"]]
    if msg:
        await edit(msg, f"⏳ Добавляю {len(sites)} … это может занять до минуты.")
    results = await svc.add_sites(sites, opts)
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
        lines.append("\nПервая проверка — в течение нескольких минут"
                     + (", проверка по реестру РКН — в течение часа" if opts["rk"] else "")
                     + ". Об изменениях бот напишет сам.")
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
    raw = (text.split() or [""])[0]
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
        # Для «➕ Добавить» сохраняем исходный ввод: без схемы бот сам выберет http или https.
        await remember_pending(state, wait, {"text": raw, "url": url})
        markup = kb.quick_add()
    await edit(wait, text_out, markup)


# --------------------------------------------------------------------------- шаги диалогов


@router.message(StateFilter(AddStates.waiting, AddStates.confirm), F.text)
async def got_sites(message: Message, state: FSMContext, svc: Service) -> None:
    await prepare_add(message, message.text or "", state, svc)


@router.message(CheckStates.waiting, F.text)
async def got_check(message: Message, state: FSMContext, svc: Service) -> None:
    await do_check(message, message.text or "", state, svc)


@router.message(RenameStates.waiting, F.text)
async def got_name(message: Message, state: FSMContext, svc: Service) -> None:
    data = await state.get_data()
    await state.clear()
    name = (message.text or "").strip()
    name = "" if name == "-" else name
    await svc.rename(int(data["tid"]), name)
    await message.answer("✏️ Название сохранено." if name else "✏️ Название убрано.")
    await show_card(message, svc, int(data["tid"]), int(data.get("page", 0)), new=True)


@router.message(IconStates.waiting)
async def got_icon(message: Message, state: FSMContext, icons: Icons) -> None:
    emoji = (await state.get_data()).get("emoji", "")
    text = (message.text or "").strip()
    custom = next((ent.custom_emoji_id for ent in message.entities or [] if ent.type == "custom_emoji"), None)
    if text == "-":
        icons.set_override(emoji, None)
    elif custom:
        icons.set_override(emoji, custom)
    else:
        await message.answer("Это обычный эмодзи. Пришлите эмодзи из Premium-набора "
                             "(например, из https://t.me/addemoji/tgmacicons), «-» или /cancel.")
        return
    await state.clear()
    await message.answer(f"{emoji} Значок обновлён." if custom else f"{emoji} Вернул значок по умолчанию.")
    await show_icons(message, icons, new=True)


# --------------------------------------------------------------------------- свободный текст


@router.message(StateFilter(None), F.text)
async def free_text(message: Message, state: FSMContext, svc: Service) -> None:
    text = (message.text or "").strip()
    sites, _ = parse_sites(text) if not text.startswith("/") else ([], [])
    if not sites:
        query = text.lower()
        found = []
        if len(query) >= 2 and not text.startswith("/"):
            found = [t for t in await svc.tasks() if query in task_title(t).lower() or query in task_host(t)]
        if found:
            await message.answer(f"🔎 Нашёл сайтов: {len(found)}", reply_markup=kb.found_sites(found))
        else:
            await message.answer("Не понял. Пришлите адрес сайта, часть его названия или воспользуйтесь меню. "
                                 "/help — подсказка.", reply_markup=kb.main_menu())
        return
    known = svc.find_same(await svc.tasks(), sites[0].url) if len(sites) == 1 else None
    if known:
        what = f"{render.e(task_title(known))} уже на мониторинге."
    else:
        what = f"Что сделать с {render.e(to_display_host(sites[0].host))}?" if len(sites) == 1 \
            else f"Что сделать с {len(sites)} адресами?"
    sent = await message.answer(what, reply_markup=kb.quick_actions(len(sites) == 1, known["tid"] if known else None))
    await remember_pending(state, sent, {"text": text, "url": sites[0].url})


@router.callback_query(kb.QuickCb.filter())
async def cb_quick(cb: CallbackQuery, callback_data: kb.QuickCb, state: FSMContext, svc: Service) -> None:
    msg = callback_message(cb)
    if callback_data.action == "new":
        await cb.answer()
        if msg:
            await ask_add(msg, state)
        return
    pending = await pending_for(state, msg) if msg else None
    if not pending or not msg:
        await cb.answer("Пришлите адрес ещё раз.", show_alert=True)
        return
    await cb.answer()
    try:
        await msg.edit_reply_markup(reply_markup=None)
    except TelegramBadRequest:
        pass
    if callback_data.action == "check":
        await do_check(msg, pending["url"], state, svc)
    else:
        await prepare_add(msg, pending["text"], state, svc)


# --------------------------------------------------------------------------- список и карточка


@router.callback_query(kb.ListCb.filter())
async def cb_list(cb: CallbackQuery, callback_data: kb.ListCb, svc: Service) -> None:
    msg = callback_message(cb)
    if not msg:
        await cb.answer("Сообщение устарело — нажмите «📋 Мои сайты».", show_alert=True)
        return
    await cb.answer()
    await send_list(msg, svc, callback_data.page, bool(callback_data.problems), new=False, max_age=3)


def server_costs(svc: Service, task: dict) -> dict[str, float]:
    def monthly(points: int) -> float:
        return 30 * daily_cost(tip=str(task.get("tip")), period=int(task.get("period") or 5), active=True,
                               rk=int(task.get("rk") or 0) == 1, sb=int(task.get("sb") or 0) == 1, points=points)

    return {"auto": monthly(1), "ru": monthly(PER_REGION), "eu": monthly(PER_REGION), "rueu": monthly(2 * PER_REGION)}


@router.callback_query(kb.SiteCb.filter())
async def cb_site(cb: CallbackQuery, callback_data: kb.SiteCb, state: FSMContext, svc: Service) -> None:
    msg = callback_message(cb)
    if not msg:
        await cb.answer("Сообщение устарело — нажмите «📋 Мои сайты».", show_alert=True)
        return
    action, tid, arg = callback_data.action, callback_data.tid, callback_data.arg
    value, page = divmod(arg, 1000) if action in ("setperiod", "setrk", "setsrv") else (0, arg)
    # Отвечаем сразу: ping-admin может отвечать долго, а Telegram ждёт ответа на нажатие недолго.
    # Ошибки ping-admin после этого придут сообщением (см. on_api_error).
    await cb.answer("Проверяю…" if action == "now" else None)

    if action in ("open", "card"):
        # Кнопка под оповещением открывает карточку отдельным сообщением, не затирая оповещение.
        await show_card(msg, svc, tid, page, new=action == "card")
        return

    task = await svc.task(tid)
    if task is None:
        await msg.answer("❔ Задача не найдена — возможно, её удалили в ping-admin.", reply_markup=kb.back_to_list())
        return
    title = render.e(task_title(task))
    prefs = svc.store.get_prefs(tid)

    if action == "now":
        url = task_url(task)
        if not url:
            await msg.answer("Для этого типа проверки разовая HTTP-проверка недоступна.")
            return
        await msg.answer(await direct_check(svc, url, task), reply_markup=kb.open_site(tid, with_check=False))
    elif action == "stats":
        await edit(msg, render.stats(task, await svc.stats(tid)), kb.back_to_card(tid, page))
    elif action == "srv":
        hints = "\n".join(f"• <b>{SERVERS[k]}</b> — {render.e(v)}" for k, v in SERVER_HINTS.items())
        await edit(msg, f"🗺 <b>Откуда проверять {title}?</b>\n\n{hints}\n\n"
                        "Проверка из нескольких точек тарифицируется за каждую точку — цена рядом.",
                   kb.servers(tid, prefs["servers"], page, server_costs(svc, task)))
    elif action == "setsrv":
        if not 0 <= value < len(kb.SERVER_ORDER):
            return
        await svc.set_servers(tid, kb.SERVER_ORDER[value], task)
        await show_card(msg, svc, tid, page)
    elif action == "rk":
        await svc.set_rk(tid, int(task.get("rk") or 0) != 1, task)
        await show_card(msg, svc, tid, page)
    elif action == "rkmode":
        await edit(msg, f"⚙️ <b>Режим проверки по чёрным спискам: {title}</b>\n\n"
                        "«IP» — искать в реестре и IP-адреса сайта (на общем хостинге/CDN IP может быть "
                        "заблокирован из-за чужого сайта, но и ваш сайт тогда будет недоступен).\n"
                        "«Spamhaus и др.» — дополнительно спам-базы (важно для почты, а не для блокировок).",
                   kb.rk_modes(tid, svc.rk_mode(task), page))
    elif action == "setrk":
        if value not in RK_MODES:
            return
        await svc.set_rk_mode(tid, value)
        await show_card(msg, svc, tid, page)
    elif action in ("alerts", "expiry"):
        svc.store.set_prefs(tid, **{action: not prefs[action]})
        await show_card(msg, svc, tid, page)
    elif action == "period":
        def cost_for(minutes: int) -> float:
            return daily_cost(tip=str(task.get("tip")), period=minutes, active=True,
                              rk=int(task.get("rk") or 0) == 1, sb=int(task.get("sb") or 0) == 1,
                              points=svc.points_count(tid))

        await edit(msg, f"⏱ <b>Как часто проверять {title}?</b>\nРядом — примерная стоимость в месяц.",
                   kb.periods(task, page, cost_for))
    elif action == "setperiod":
        if value not in PERIODS:
            return
        await svc.set_period(tid, value, task)
        await show_card(msg, svc, tid, page)
    elif action == "rename":
        await state.set_state(RenameStates.waiting)
        await state.set_data({"tid": tid, "page": page})
        await msg.answer(f"✏️ Пришлите новое название для {title}.\n«-» — убрать название, /cancel — отмена.")
    elif action == "pause":
        await svc.set_active(tid, int(task.get("status", 1)) != 1, task)
        await show_card(msg, svc, tid, page)
    elif action == "del":
        await edit(msg, f"🗑 Удалить <b>{title}</b> из мониторинга ping-admin?\n"
                        "Задача и история её проверок будут удалены безвозвратно.",
                   kb.confirm_delete(tid, page))
    elif action == "delyes":
        await svc.delete(tid)
        await edit(msg, f"🗑 <b>{title}</b> удалён из мониторинга.", kb.back_to_list(page))
