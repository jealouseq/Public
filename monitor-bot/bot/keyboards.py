"""Клавиатуры и callback-данные."""
from __future__ import annotations

from aiogram.filters.callback_data import CallbackData
from aiogram.types import InlineKeyboardButton, InlineKeyboardMarkup, KeyboardButton, ReplyKeyboardMarkup

from .costs import money
from .pingadmin import PERIODS, RK_MODES
from .render import button_label

PAGE_SIZE = 10

BTN_SITES = "📋 Мои сайты"
BTN_ADD = "➕ Добавить"
BTN_CHECK = "⚡ Проверить URL"
BTN_BALANCE = "💰 Баланс"
BTN_REPORT = "📈 Сводка"
BTN_SETTINGS = "⚙️ Настройки"


class SiteCb(CallbackData, prefix="s"):
    action: str
    tid: int
    arg: int = 0


class ListCb(CallbackData, prefix="l"):
    page: int


class CfgCb(CallbackData, prefix="c"):
    key: str


class AddCb(CallbackData, prefix="a"):
    action: str  # ok | cancel


class QuickCb(CallbackData, prefix="q"):
    action: str  # check | add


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


def _btn(text: str, data: CallbackData) -> InlineKeyboardButton:
    return InlineKeyboardButton(text=text, callback_data=data.pack())


def sites_list(tasks: list[dict], page: int) -> InlineKeyboardMarkup:
    pages = max(1, (len(tasks) + PAGE_SIZE - 1) // PAGE_SIZE)
    page = min(max(0, page), pages - 1)
    rows = [[_btn(button_label(t), SiteCb(action="open", tid=t["tid"], arg=page))]
            for t in tasks[page * PAGE_SIZE:(page + 1) * PAGE_SIZE]]
    nav = []
    if page > 0:
        nav.append(_btn("◀️", ListCb(page=page - 1)))
    nav.append(_btn("🔄 Обновить", ListCb(page=page)))
    if page < pages - 1:
        nav.append(_btn("▶️", ListCb(page=page + 1)))
    rows.append(nav)
    return InlineKeyboardMarkup(inline_keyboard=rows)


def card(task: dict, page: int, regions_enabled: bool) -> InlineKeyboardMarkup:
    tid = task["tid"]
    active = int(task.get("status", 1)) == 1
    rk = int(task.get("rk") or 0) == 1
    sb = int(task.get("sb") or 0) == 1
    rows = [
        [_btn("🔄 Обновить", SiteCb(action="open", tid=tid, arg=page)),
         _btn("⚡ Проверить сейчас", SiteCb(action="now", tid=tid, arg=page))],
        [_btn("📊 Статистика", SiteCb(action="stats", tid=tid, arg=page)),
         _btn(f"🌍 Из России: {'вкл' if regions_enabled else 'выкл'}", SiteCb(action="regions", tid=tid, arg=page))],
        [_btn(f"🛡 РКН: {'вкл' if rk else 'выкл'}", SiteCb(action="rk", tid=tid, arg=page)),
         _btn(f"🦠 Вирусы: {'вкл' if sb else 'выкл'}", SiteCb(action="sb", tid=tid, arg=page))],
        [_btn(f"⏱ Раз в {task.get('period')} мин", SiteCb(action="period", tid=tid, arg=page)),
         _btn("⏸ Пауза" if active else "▶️ Включить", SiteCb(action="pause", tid=tid, arg=page))],
    ]
    second = []
    if rk:
        second.append(_btn("⚙️ Режим РКН", SiteCb(action="rkmode", tid=tid, arg=page)))
    second.append(_btn("🗑 Удалить", SiteCb(action="del", tid=tid, arg=page)))
    rows.append(second)
    rows.append([_btn("◀️ К списку", ListCb(page=page))])
    return InlineKeyboardMarkup(inline_keyboard=rows)


def back_to_card(tid: int, page: int) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))]])


def periods(task: dict, page: int, cost_for) -> InlineKeyboardMarkup:
    tid = task["tid"]
    rows, row = [], []
    for minutes in PERIODS:
        mark = "✅ " if minutes == int(task.get("period") or 0) else ""
        row.append(_btn(f"{mark}{minutes} мин · {money(cost_for(minutes) * 30)}",
                        SiteCb(action="setperiod", tid=tid, arg=minutes * 1000 + page)))
        if len(row) == 2:
            rows.append(row)
            row = []
    if row:
        rows.append(row)
    rows.append([_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))])
    return InlineKeyboardMarkup(inline_keyboard=rows)


def rk_modes(tid: int, current: int, page: int) -> InlineKeyboardMarkup:
    rows = [[_btn(("✅ " if mode == current else "") + label, SiteCb(action="setrk", tid=tid, arg=mode * 1000 + page))]
            for mode, label in RK_MODES.items()]
    rows.append([_btn("◀️ Назад", SiteCb(action="open", tid=tid, arg=page))])
    return InlineKeyboardMarkup(inline_keyboard=rows)


def confirm_delete(tid: int, page: int) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[
        _btn("🗑 Да, удалить", SiteCb(action="delyes", tid=tid, arg=page)),
        _btn("Отмена", SiteCb(action="open", tid=tid, arg=page)),
    ]])


def confirm_add() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[
        _btn("✅ Добавить", AddCb(action="ok")),
        _btn("✖️ Отмена", AddCb(action="cancel")),
    ]])


def open_site(tid: int, with_check: bool = True) -> InlineKeyboardMarkup:
    row = [_btn("📄 Открыть", SiteCb(action="open", tid=tid))]
    if with_check:
        row.append(_btn("⚡ Проверить сейчас", SiteCb(action="now", tid=tid)))
    return InlineKeyboardMarkup(inline_keyboard=[row])


def settings(s: dict) -> InlineKeyboardMarkup:
    method = {"auto": "авто", "head": "HEAD", "get": "GET"}.get(s["method"], s["method"])
    hour = s["report_hour"]
    rows = [
        [_btn(f"⏱ Периодичность: раз в {s['period']} мин", CfgCb(key="period"))],
        [_btn(f"🔎 Метод проверки: {method}", CfgCb(key="method"))],
        [_btn(f"🛡 Реестр РКН: {'вкл' if s['rk'] else 'выкл'}", CfgCb(key="rk"))],
        [_btn(f"⚙️ Режим: {RK_MODES.get(s['rk_ip'], s['rk_ip'])}", CfgCb(key="rk_ip"))],
        [_btn(f"🦠 Проверка на вирусы: {'вкл' if s['sb'] else 'выкл'}", CfgCb(key="sb"))],
        [_btn(f"🔒 Проверка SSL ping-admin: {'вкл' if s['ssl'] else 'выкл'}", CfgCb(key="ssl"))],
        [_btn(f"📈 Ежедневная сводка: {f'в {hour}:00' if hour >= 0 else 'выкл'}", CfgCb(key="report_hour"))],
        [_btn("🔔 Тестовое уведомление", CfgCb(key="test"))],
    ]
    return InlineKeyboardMarkup(inline_keyboard=rows)


def confirm_regions(tid: int, page: int) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[
        _btn("✅ Включить", SiteCb(action="regyes", tid=tid, arg=page)),
        _btn("Отмена", SiteCb(action="open", tid=tid, arg=page)),
    ]])


def back_to_list(page: int = 0) -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[_btn("📋 К списку", ListCb(page=page))]])


def quick_add() -> InlineKeyboardMarkup:
    return InlineKeyboardMarkup(inline_keyboard=[[_btn("➕ Добавить в мониторинг", QuickCb(action="add"))]])


def quick_actions(single: bool) -> InlineKeyboardMarkup:
    row = []
    if single:
        row.append(_btn("⚡ Проверить сейчас", QuickCb(action="check")))
    row.append(_btn("➕ Добавить в мониторинг", QuickCb(action="add")))
    return InlineKeyboardMarkup(inline_keyboard=[row])
