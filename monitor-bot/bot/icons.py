"""Иконки из Premium-наборов кастомных эмодзи Telegram.

Наборы: https://t.me/addemoji/tgmacicons и https://t.me/addemoji/TgAndroidIcons.

Как это устроено:
* тексты и кнопки бот пишет обычными эмодзи (📋, ⚙️, 🛡…) — так код проще читать,
  а без Premium всё остаётся рабочим;
* перед отправкой middleware заменяет известные эмодзи на иконки из наборов:
  в тексте — тегом <tg-emoji>, в кнопках — полем icon_custom_emoji_id;
* иконки подобраны вручную по смыслу (ICONS); при запуске бот загружает наборы и
  проверяет, что иконки на месте; если автор набора что-то удалит, бот возьмёт
  другую иконку с тем же базовым эмодзи или оставит обычный эмодзи;
* любую иконку можно заменить прямо в боте: ⚙️ Настройки → 🎨 Иконки;
* если Telegram откажет (у владельца бота нет Premium), сообщение уходит заново
  с обычными эмодзи, а иконки выключаются — об этом видно в том же разделе.

Цветные значки статуса (🟢 🔴 🟠 ⏸) не заменяются: иконки в наборах одноцветные
и перекрашиваются в цвет текста, а статус должен различаться цветом.
"""
from __future__ import annotations

import logging
import re
from typing import Any

from aiogram import Bot
from aiogram.client.default import Default
from aiogram.client.session.middlewares.base import BaseRequestMiddleware, NextRequestMiddlewareType
from aiogram.exceptions import TelegramAPIError, TelegramBadRequest
from aiogram.methods import EditMessageReplyMarkup, EditMessageText, SendMessage, TelegramMethod
from aiogram.methods.base import Response, TelegramType
from aiogram.types import InlineKeyboardMarkup, ReplyKeyboardMarkup

log = logging.getLogger(__name__)

DEFAULT_PACKS = ("tgmacicons", "TgAndroidIcons")

# Эмодзи в текстах бота → (подпись для раздела «Иконки», ID иконки из набора).
ICONS: dict[str, tuple[str, str]] = {
    "📋": ("Мои сайты", "5875462364110787088"),        # TgAndroidIcons
    "➕": ("Добавить", "5258108352008823107"),          # tgmacicons
    "⚡": ("Проверить", "5258152182150077732"),         # tgmacicons
    "🔎": ("Метод проверки", "5429571366384842791"),    # tgmacicons
    "💰": ("Баланс", "5258204546391351475"),            # tgmacicons
    "💸": ("Стоимость", "5992430854909989581"),         # TgAndroidIcons
    "📈": ("Сводка", "5258391025281408576"),            # tgmacicons
    "📊": ("Статистика", "5931472654660800739"),        # TgAndroidIcons
    "⚙️": ("Настройки", "5258096772776991776"),         # tgmacicons
    "🔄": ("Обновить", "5258420634785947640"),          # tgmacicons
    "◀️": ("Назад", "5877629862306385808"),             # TgAndroidIcons
    "➡️": ("Далее", "5875506366050734240"),             # TgAndroidIcons
    "🗑": ("Удалить", "5258130763148172425"),           # tgmacicons
    "❌": ("Ошибка", "5260342697075416641"),            # tgmacicons
    "✖️": ("Отмена", "5778527486270770928"),            # TgAndroidIcons
    "✅": ("Готово", "5260416304224936047"),            # tgmacicons
    "✔️": ("Выбрано", "5260726538302660868"),           # tgmacicons
    "🛡": ("Реестр РКН", "5931409969613116639"),        # TgAndroidIcons
    "🚫": ("Блокировка", "5258318620722733379"),        # tgmacicons
    "⛔": ("Истёк / закрыто", "5275969776668134187"),   # tgmacicons
    "🔒": ("SSL", "5258476306152038031"),               # tgmacicons
    "🔓": ("Без SSL", "6034962180875490251"),           # TgAndroidIcons
    "🌐": ("Домен", "5879585266426973039"),             # TgAndroidIcons
    "🗺": ("Серверы", "5985479497586053461"),           # TgAndroidIcons
    "📍": ("Точка", "5258509201306557640"),             # tgmacicons
    "⏱": ("Периодичность", "5258258882022612173"),     # tgmacicons
    "⏳": ("Ожидание", "5900104897885376843"),          # TgAndroidIcons
    "🕒": ("Время", "5776213190387961618"),             # TgAndroidIcons
    "⚠️": ("Внимание", "5881702736843511327"),          # TgAndroidIcons
    "❗": ("Важно", "5258474669769497337"),             # tgmacicons
    "ℹ️": ("Справка", "5258503720928288433"),           # tgmacicons
    "❔": ("Нет данных", "5873121512445187130"),        # TgAndroidIcons
    "🔔": ("Оповещения", "5909201569898827582"),        # TgAndroidIcons
    "🔕": ("Без оповещений", "5260264520080695245"),    # tgmacicons
    "✏️": ("Название", "5879841310902324730"),          # TgAndroidIcons
    "🔗": ("Ссылка", "5877465816030515018"),            # TgAndroidIcons
    "🤖": ("Бот", "5258093637450866522"),               # tgmacicons
    "👋": ("Привет", "5994750571041525522"),            # TgAndroidIcons
    "📡": ("ping-admin", "5924681813149618024"),        # TgAndroidIcons
    "🎨": ("Иконки", "5814690801665446789"),            # TgAndroidIcons
    "🧹": ("Сбросить", "6007942490076745785"),          # TgAndroidIcons
    "📄": ("Страница", "5257965810634202885"),          # tgmacicons
    "↗️": ("Открыть сайт", "5257991477358763590"),      # tgmacicons
    "📅": ("Дата", "5258105663359294787"),              # tgmacicons
    "🧭": ("IP-адреса", "5967432491684860012"),         # TgAndroidIcons
    "↪️": ("Редирект", "5877468380125990242"),          # TgAndroidIcons
}

_VS = re.compile("[\ufe0e\ufe0f]")
_TAG = re.compile(r"(<[^>]*>)")
_TAG_NAME = re.compile(r"</?\s*([a-zA-Z-]+)")
_SKIP_TAGS = {"code", "pre", "tg-emoji"}


def norm(emoji: str) -> str:
    """Эмодзи без вариационных селекторов: «⚙️» и «⚙» — один и тот же значок."""
    return _VS.sub("", emoji or "")


_KEYS = sorted({norm(e) for e in ICONS}, key=len, reverse=True)
_ANY = re.compile("(?:" + "|".join(re.escape(k) for k in _KEYS) + ")\ufe0f?")
_LEADING = re.compile(r"^\s*((?:" + "|".join(re.escape(k) for k in _KEYS) + r")\ufe0f?)\s+(\S.*)$", re.S)


class Icons:
    """Текущее соответствие «обычный эмодзи → иконка из набора» и его настройки."""

    def __init__(self, store: Any = None, packs: tuple[str, ...] | list[str] = DEFAULT_PACKS):
        self.store = store
        self.packs = [p for p in packs if p]
        self.pack_info: list[dict] = []
        self.failed: str | None = None
        self._auto: dict[str, str] = {norm(e): cid for e, (_, cid) in ICONS.items()}
        self._map: dict[str, str] = {}
        self._rebuild()

    # ------------------------------------------------------------------ состояние
    @property
    def user_enabled(self) -> bool:
        if not self.packs:
            return False
        return bool(self.store.get("icons_enabled", True)) if self.store else True

    @property
    def active(self) -> bool:
        return self.user_enabled and not self.failed and bool(self._map)

    def overrides(self) -> dict[str, str]:
        return dict(self.store.get("icon_overrides", {})) if self.store else {}

    def icon_id(self, emoji: str) -> str | None:
        return self._map.get(norm(emoji))

    def source(self, emoji: str) -> str:
        key = norm(emoji)
        if key in self.overrides():
            return "своя"
        return "набор" if key in self._map else "обычный"

    def _rebuild(self) -> None:
        mapping = dict(self._auto)
        mapping.update({norm(k): v for k, v in self.overrides().items() if v})
        self._map = mapping

    # ------------------------------------------------------------------ управление
    def set_enabled(self, enabled: bool) -> None:
        if self.store:
            self.store.set("icons_enabled", bool(enabled))
        if enabled:
            self.failed = None

    def set_override(self, emoji: str, custom_emoji_id: str | None) -> None:
        overrides = self.overrides()
        if custom_emoji_id:
            overrides[norm(emoji)] = custom_emoji_id
        else:
            overrides.pop(norm(emoji), None)
        if self.store:
            self.store.set("icon_overrides", overrides)
        self._rebuild()

    def reset_overrides(self) -> None:
        if self.store:
            self.store.set("icon_overrides", {})
        self._rebuild()

    def fail(self, reason: str) -> None:
        if not self.failed:
            log.warning("Telegram отклонил кастомные эмодзи (%s) — отправляю обычные. "
                        "Иконкам нужен Telegram Premium у владельца бота.", reason)
        self.failed = reason

    async def load(self, bot: Bot) -> None:
        """Загружает наборы и сверяет с ними выбранные иконки."""
        info: list[dict] = []
        ids: set[str] = set()
        by_emoji: dict[str, str] = {}
        for name in self.packs:
            try:
                sticker_set = await bot.get_sticker_set(name=name)
            except Exception as exc:  # сеть, неверное имя набора, неожиданный ответ
                info.append({"name": name, "error": str(exc)[:200]})
                log.warning("Не удалось загрузить набор иконок %s: %s", name, exc)
                continue
            count = 0
            for sticker in sticker_set.stickers:
                if not sticker.custom_emoji_id:
                    continue
                count += 1
                ids.add(sticker.custom_emoji_id)
                by_emoji.setdefault(norm(sticker.emoji or ""), sticker.custom_emoji_id)
            info.append({"name": sticker_set.name, "title": sticker_set.title, "count": count})
        self.pack_info = info
        if ids:
            auto: dict[str, str] = {}
            for emoji, (_, cid) in ICONS.items():
                key = norm(emoji)
                if cid in ids:
                    auto[key] = cid
                elif key in by_emoji:  # иконку убрали из набора — берём похожую
                    auto[key] = by_emoji[key]
            self._auto = auto
        self._rebuild()

    # ------------------------------------------------------------------ подстановка
    def decorate_text(self, html: str) -> str:
        """Заменяет эмодзи в HTML-тексте на <tg-emoji>, не трогая теги и блоки <code>/<pre>."""
        out: list[str] = []
        skip = 0
        for part in _TAG.split(html):
            if part.startswith("<") and part.endswith(">"):
                match = _TAG_NAME.match(part)
                if match and match.group(1).lower() in _SKIP_TAGS:
                    skip = max(0, skip - 1) if part.startswith("</") else skip + 1
                out.append(part)
            elif skip or not part:
                out.append(part)
            else:
                out.append(_ANY.sub(self._replace, part))
        return "".join(out)

    def _replace(self, match: re.Match) -> str:
        cid = self._map.get(norm(match.group()))
        if not cid:
            return match.group()
        return f'<tg-emoji emoji-id="{cid}">{match.group()}</tg-emoji>'

    def decorate_button(self, button):
        if getattr(button, "icon_custom_emoji_id", None):
            return button
        match = _LEADING.match(button.text or "")
        if not match:
            return button
        cid = self._map.get(norm(match.group(1)))
        if not cid:
            return button
        return button.model_copy(update={"text": match.group(2), "icon_custom_emoji_id": cid})

    def decorate_markup(self, markup):
        if isinstance(markup, InlineKeyboardMarkup):
            rows = [[self.decorate_button(b) for b in row] for row in markup.inline_keyboard]
            return markup.model_copy(update={"inline_keyboard": rows})
        if isinstance(markup, ReplyKeyboardMarkup):
            rows = [[self.decorate_button(b) if not isinstance(b, str) else b for b in row]
                    for row in markup.keyboard]
            return markup.model_copy(update={"keyboard": rows})
        return markup

    def decorate(self, method: TelegramMethod, bot: Bot) -> TelegramMethod:
        if not self.active or not isinstance(method, (SendMessage, EditMessageText, EditMessageReplyMarkup)):
            return method
        update: dict[str, Any] = {}
        if isinstance(method, (SendMessage, EditMessageText)) and not method.entities:
            parse_mode = method.parse_mode
            if isinstance(parse_mode, Default):
                parse_mode = bot.default[parse_mode.name]
            if str(parse_mode or "").lower() == "html":
                text = self.decorate_text(method.text)
                if text != method.text:
                    update["text"] = text
        markup = getattr(method, "reply_markup", None)
        if markup is not None:
            new_markup = self.decorate_markup(markup)
            if new_markup != markup:
                update["reply_markup"] = new_markup
        return method.model_copy(update=update) if update else method


def menu_variants(text: str) -> set[str]:
    """Все варианты текста кнопки меню: с эмодзи, без него (кнопка с иконкой) и без VS16."""
    variants = {text, norm(text)}
    match = _LEADING.match(text)
    if match:
        variants.add(match.group(2))
    return variants


class IconMiddleware(BaseRequestMiddleware):
    """Подставляет иконки в исходящие сообщения; при отказе Telegram отправляет без них."""

    def __init__(self, icons: Icons):
        self.icons = icons

    async def __call__(self, make_request: NextRequestMiddlewareType[TelegramType], bot: Bot,
                       method: TelegramMethod[TelegramType]) -> Response[TelegramType]:
        decorated = self.icons.decorate(method, bot)
        if decorated is method:
            return await make_request(bot, method)
        try:
            return await make_request(bot, decorated)
        except TelegramBadRequest as exc:
            if "not modified" in exc.message.lower():
                raise
            try:
                response = await make_request(bot, method)
            except TelegramAPIError:
                raise exc from None
            # Без иконок прошло — значит, дело было в них.
            self.icons.fail(exc.message)
            return response
