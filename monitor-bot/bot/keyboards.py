"""Клавиатуры и callback-данные.

Подписи кнопок начинаются с обычного эмодзи: перед отправкой он заменяется иконкой
из набора (см. icons.py). style — цвет кнопки (Bot API 9.4): success — зелёная,
danger — красная, primary — синяя.
"""
from __future__ import annotations

from aiogram.filters.callback_data import CallbackData
from aiogram.types import InlineKeyboardButton, InlineKeyboardMarkup, KeyboardButton, ReplyKeyboardMarkup

from .costs import money
from .icons import ICONS, menu_variants
from .pingadmin import PERIODS, RK_MODES
from .render import button_label
from .service import SERVERS
from .sites import task_url

PAGE_SIZE = 10
ADD_PERIODS = (1, 3, 5, 10, 15, 30, 60)

BTN_SITES = "📋 Мои сайты"
BTN_ADD = "➕ Добавить"
BTN_CHECK = "⚡ Проверить URL"
BTN_BALANCE = "💰 Баланс"
BTN_REPORT = "📈 Сводка"
BTN_SETTINGS = "⚙️ Настройки"


def menu(text: str) -> set[str]:
    """Тексты, которые присылает кнопка меню: с эмодзи или без него (если на кнопке иконка)."""
    return menu_variants(text)


class SiteCb(CallbackData, prefix="s"):
    action: str
    tid: int
    arg: int = 0


class ListCb(CallbackData, prefix="l"):
    page: int
    problems: int = 0


class CfgCb(CallbackData, prefix="c"):
    key: str


class AddCb(CallbackData, prefix="a"):
    action: str  # ok | cancel | alerts | period | rk | expiry | servers


class QuickCb(CallbackData, prefix="q"):
    action: str  # check | add


class IconCb(CallbackData, prefix="i"):
    action: str  # pick | reload | toggle | reset
    index: int = 0


def onoff(value) -> str:
    return "вкл" if value else "выкл"


def main_menu() -> ReplyKeyboardMarkup:
    return ReplyKeyboardMarkup(
        keyboard=[
            [KeyboardButton(text=BTN_SITES), KeyboardButton(text=BTN_ADD)],
            [KeyboardButton(text=BTN_CHECK), KeyboardButton(text=BTN_BALANCE)],
            [KeyboardButton(text=BTN_REPORT), KeyboardButton(text=BTN_SETTINGS)],
        ],
        resize_keyboard=True,
        is_persistent=True,
    )


def _btn(text: str, data: CallbackData | None = None, *, url: str | None = None,
         style: str | None = None) -> InlineKeyboardButton:
    if url:
        return InlineKeyboardButton(text=text, url=url, style=style)
    return InlineKeyboardButton(text=text, callback_data=data.pack() if data else None, style=style)


def _toggle(text: str, value, data: CallbackData) -> InlineKeyboardButton:
    return _btn(f"{text}: {onoff(value)}", data, style="success" if value else None)


def _markup(rows: list[list[InlineKeyboardButton]]) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[row for row in rows if row])


# --------------------------------------------------------------------------- главный экран и список


def sites_list(tasks: list[dict], page: int, *, problems: bool = False, problems_count: int = 0,
               total: int = 0) -> InlineKeyboardMarkup:
    pages = max(1, (len(tasks) + PAGE_SIZE - 1) // PAGE_SIZE)
    page = min(max(0, page), pages - 1)
    flag = int(problems)
    rows = [[_btn(button_label(t), SiteCb(action="open", tid=t["tid"], arg=page))]
            for t in tasks[page * PAGE_SIZE:(page + 1) * PAGE_SIZE]]
    nav = []
    if page > 0:
        nav.append(_btn("◀️ Назад", ListCb(page=page - 1, problems=flag)))
    nav.append(_btn(f"🔄 {page + 1}/{pages}" if pages > 1 else "🔄 Обновить", ListCb(page=page, problems=flag)))
    if page < pages - 1:
        nav.append(_btn("➡️ Далее", ListCb(page=page + 1, problems=flag)))
    rows.append(nav)
    if problems:
        rows.append([_btn(f"📋 Все сайты ({total})", ListCb(page=0))])
    elif problems_count and len(tasks) > problems_count:
        rows.append([_btn(f"🔴 Только проблемные ({problems_count})", ListCb(page=0, problems=1))])
    rows.append([_btn(BTN_ADD, QuickCb(action="new"), style="success")])
    return _markup(rows)


# --------------------------------------------------------------------------- карточка сайта


def card(task: dict, page: int, prefs: dict) -> InlineKeyboardMarkup:
    tid = task["tid"]
    active = int(task.get("status", 1)) == 1
    rk = int(task.get("rk") or 0) == 1
    url = task_url(task)

    def cb(action: str) -> SiteCb:
        return SiteCb(action=action, tid=tid, arg=page)

    rows = [
        [_btn("🔄 Обновить", cb("open")), _btn("⚡ Проверить сейчас", cb("now"), style="primary")],
        [_btn("📊 Статистика", cb("stats")), _btn("↗️ Открыть сайт", url=url) if url else None],
        [_toggle("🛡 РКН", rk, cb("rk")), _btn(f"🗺 {SERVERS.get(prefs['servers'], 'Авто')}", cb("srv"))],
        [_btn(f"⏱ Раз в {task.get('period')} мин", cb("period")),
         _toggle("🔔 Оповещения", prefs["alerts"], cb("alerts"))],
        [_btn("⚙️ Режим РКН", cb("rkmode")) if rk else None,
         _toggle("🔒 Сроки SSL/домена", prefs["expiry"], cb("expiry"))],
        [_btn("✏️ Название", cb("rename")),
         _btn("⏸ Пауза", cb("pause")) if active else _btn("▶️ Включить", cb("pause"), style="success")],
        [_btn("◀️ К списку", ListCb(page=page)), _btn("🗑 Удалить", cb("del"), style="danger")],
    ]
    return _markup([[b for b in row if b] for row in rows])


def back_to_card(tid: int, page: int) -> InlineKeyboardMarkup:
    return _markup([[_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))]])


def periods(task: dict, page: int, cost_for) -> InlineKeyboardMarkup:
    tid = task["tid"]
    rows, row = [], []
    for minutes in PERIODS:
        current = minutes == int(task.get("period") or 0)
        row.append(_btn(f"{'✔️ ' if current else ''}{minutes} мин · {money(cost_for(minutes) * 30)}",
                        SiteCb(action="setperiod", tid=tid, arg=minutes * 1000 + page),
                        style="success" if current else None))
        if len(row) == 2:
            rows.append(row)
            row = []
    rows.append(row)
    rows.append([_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))])
    return _markup(rows)


SERVER_ORDER = list(SERVERS)


def servers(tid: int, current: str, page: int, monthly: dict[str, float]) -> InlineKeyboardMarkup:
    rows = []
    for index, key in enumerate(SERVER_ORDER):
        mark = "✔️ " if key == current else ""
        rows.append([_btn(f"{mark}{SERVERS[key]} · ≈ {money(monthly[key])}/мес",
                          SiteCb(action="setsrv", tid=tid, arg=index * 1000 + page),
                          style="success" if key == current else None)])
    rows.append([_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))])
    return _markup(rows)


def rk_modes(tid: int, current: int, page: int) -> InlineKeyboardMarkup:
    rows = [[_btn(("✔️ " if mode == current else "") + label,
                  SiteCb(action="setrk", tid=tid, arg=mode * 1000 + page),
                  style="success" if mode == current else None)]
            for mode, label in RK_MODES.items()]
    rows.append([_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))])
    return _markup(rows)


def confirm_delete(tid: int, page: int) -> InlineKeyboardMarkup:
    return _markup([[
        _btn("🗑 Да, удалить", SiteCb(action="delyes", tid=tid, arg=page), style="danger"),
        _btn("✖️ Отмена", SiteCb(action="open", tid=tid, arg=page)),
    ]])


def open_site(tid: int, with_check: bool = True) -> InlineKeyboardMarkup:
    """Кнопки под оповещением/результатом проверки: карточка откроется новым сообщением."""
    row = [_btn("📄 Открыть карточку", SiteCb(action="card", tid=tid))]
    if with_check:
        row.append(_btn("⚡ Проверить", SiteCb(action="now", tid=tid), style="primary"))
    return _markup([row])


def back_to_list(page: int = 0) -> InlineKeyboardMarkup:
    return _markup([[_btn("📋 К списку", ListCb(page=page))]])


# --------------------------------------------------------------------------- добавление


def add_options(opts: dict) -> InlineKeyboardMarkup:
    alerts = opts["alerts"]
    return _markup([
        [_toggle("🔔 Доступность", alerts, AddCb(action="alerts")),
         _btn(f"⏱ Раз в {opts['period']} мин", AddCb(action="period"))],
        [_toggle("🛡 Реестр РКН", opts["rk"], AddCb(action="rk")),
         _toggle("🔒 Сроки SSL/домена", opts["expiry"], AddCb(action="expiry"))],
        [_btn(f"🗺 Серверы: {SERVERS[opts['servers']]}", AddCb(action="servers"))],
        [_btn("✅ Добавить", AddCb(action="ok"), style="success"), _btn("✖️ Отмена", AddCb(action="cancel"))],
    ])


def quick_add() -> InlineKeyboardMarkup:
    return _markup([[_btn("➕ Добавить в мониторинг", QuickCb(action="add"), style="success")]])


def quick_actions(single: bool, known_tid: int | None = None) -> InlineKeyboardMarkup:
    row = []
    if single:
        row.append(_btn("⚡ Проверить сейчас", QuickCb(action="check"), style="primary"))
    if known_tid:
        row.append(_btn("📄 Открыть карточку", SiteCb(action="card", tid=known_tid)))
    else:
        row.append(_btn("➕ Добавить", QuickCb(action="add"), style="success"))
    return _markup([row])


def found_sites(tasks: list[dict]) -> InlineKeyboardMarkup:
    return _markup([[_btn(button_label(t), SiteCb(action="open", tid=t["tid"]))] for t in tasks[:10]])


# --------------------------------------------------------------------------- настройки


def settings(s: dict) -> InlineKeyboardMarkup:
    method = {"auto": "авто", "head": "HEAD", "get": "GET"}.get(s["method"], s["method"])
    hour = s["report_hour"]
    return _markup([
        [_btn(f"⏱ Периодичность: раз в {s['period']} мин", CfgCb(key="period"))],
        [_btn(f"🗺 Серверы: {SERVERS.get(s['servers'], 'Авто')}", CfgCb(key="servers"))],
        [_btn(f"🔎 Метод проверки: {method}", CfgCb(key="method"))],
        [_toggle("🛡 Реестр РКН", s["rk"], CfgCb(key="rk"))],
        [_btn(f"⚙️ Режим РКН: {RK_MODES.get(s['rk_ip'], s['rk_ip'])}", CfgCb(key="rk_ip"))],
        [_toggle("🔒 Проверка SSL в ping-admin", s["ssl"], CfgCb(key="ssl"))],
        [_btn(f"📈 Ежедневная сводка: {f'в {hour}:00' if hour >= 0 else 'выкл'}", CfgCb(key="report_hour"))],
        [_btn("🎨 Иконки", IconCb(action="show")), _btn("🔔 Тест уведомления", CfgCb(key="test"))],
    ])


ICON_LIST = list(ICONS.items())


def icons(enabled: bool, has_overrides: bool) -> InlineKeyboardMarkup:
    rows, row = [], []
    for index, (emoji, (label, _)) in enumerate(ICON_LIST):
        row.append(_btn(f"{emoji} {label}", IconCb(action="pick", index=index)))
        if len(row) == 3:
            rows.append(row)
            row = []
    rows.append(row)
    rows.append([
        _btn("🔄 Перезагрузить наборы", IconCb(action="reload")),
        _btn("⏸ Выключить иконки" if enabled else "▶️ Включить иконки", IconCb(action="toggle"),
             style=None if enabled else "success"),
    ])
    if has_overrides:
        rows.append([_btn("🧹 Вернуть иконки по умолчанию", IconCb(action="reset"))])
    rows.append([_btn("◀️ К настройкам", CfgCb(key="show"))])
    return _markup(rows)
