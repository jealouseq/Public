"""Настройки бота из переменных окружения (.env)."""
from __future__ import annotations

import os
from dataclasses import dataclass, field
from pathlib import Path


def _load_dotenv(path: Path) -> None:
    """Минимальный загрузчик .env без внешних зависимостей.

    Уже заданные переменные окружения не перезаписываются.
    """
    if not path.is_file():
        return
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        key = key.strip()
        value = value.strip()
        if len(value) >= 2 and value[0] == value[-1] and value[0] in "\"'":
            value = value[1:-1]
        os.environ.setdefault(key, value)


def _int(name: str, default: int) -> int:
    value = os.environ.get(name, "").strip()
    return int(value) if value else default


def _bool(name: str, default: bool) -> bool:
    value = os.environ.get(name, "").strip().lower()
    if not value:
        return default
    return value in {"1", "true", "yes", "on", "да"}


def _list(name: str) -> list[str]:
    value = os.environ.get(name, "")
    return [part.strip() for part in value.replace(";", ",").split(",") if part.strip()]


@dataclass
class Config:
    bot_token: str
    api_key: str
    admin_ids: set[int]
    alert_chat_ids: list[int] = field(default_factory=list)
    telegram_proxy: str = ""
    db_path: str = "data/bot.db"
    poll_interval: int = 60
    timezone: str = "Europe/Moscow"
    pingadmin_url: str = "https://ping-admin.com/"
    pingadmin_input_encoding: str = "cp1251"
    telegram_api_url: str = ""
    # Значения по умолчанию для новых сайтов (меняются в боте: ⚙️ Настройки).
    default_period: int = 5
    default_method: str = "auto"  # auto | head | get
    default_rk: bool = True
    default_rk_ip: int = 3
    default_sb: bool = False
    default_ssl: bool = True
    # Резервные уведомления от самого ping-admin (контакты должны быть заведены в кабинете).
    notify_mails: list[str] = field(default_factory=list)
    notify_ims: list[str] = field(default_factory=list)
    # Отчёты и пороги.
    daily_report_hour: int = 10  # -1 — не присылать
    low_balance_days: int = 7
    region_points: list[str] = field(default_factory=list)
    check_timeout: int = 15


def load_config(env_file: str | None = None) -> Config:
    _load_dotenv(Path(env_file or os.environ.get("ENV_FILE", ".env")))

    token = os.environ.get("BOT_TOKEN", "").strip()
    api_key = os.environ.get("PING_ADMIN_API_KEY", "").strip()
    missing = [name for name, value in (("BOT_TOKEN", token), ("PING_ADMIN_API_KEY", api_key)) if not value]
    if missing:
        raise SystemExit(
            "Не заданы обязательные переменные: " + ", ".join(missing) + ". Скопируйте .env.example в .env и заполните."
        )

    admin_ids: set[int] = set()
    for part in _list("ADMIN_IDS"):
        try:
            admin_ids.add(int(part))
        except ValueError:
            raise SystemExit(f"ADMIN_IDS: «{part}» не похоже на числовой Telegram ID")

    alert_chats: list[int] = []
    for part in _list("ALERT_CHAT_IDS"):
        try:
            alert_chats.append(int(part))
        except ValueError:
            raise SystemExit(f"ALERT_CHAT_IDS: «{part}» не похоже на числовой ID чата")

    rk_ip = _int("DEFAULT_RK_IP", 3)
    method = os.environ.get("DEFAULT_METHOD", "auto").strip().lower() or "auto"
    if method not in {"auto", "head", "get"}:
        raise SystemExit("DEFAULT_METHOD должен быть auto, head или get")

    return Config(
        bot_token=token,
        api_key=api_key,
        admin_ids=admin_ids,
        alert_chat_ids=alert_chats,
        telegram_proxy=os.environ.get("TELEGRAM_PROXY", "").strip(),
        db_path=os.environ.get("DB_PATH", "data/bot.db"),
        poll_interval=max(30, _int("POLL_INTERVAL", 60)),
        timezone=os.environ.get("TIMEZONE", "Europe/Moscow"),
        pingadmin_url=os.environ.get("PING_ADMIN_URL", "https://ping-admin.com/"),
        pingadmin_input_encoding=os.environ.get("PING_ADMIN_INPUT_ENCODING", "cp1251"),
        telegram_api_url=os.environ.get("TELEGRAM_API_URL", "").strip(),
        default_period=_int("DEFAULT_PERIOD", 5),
        default_method=method,
        default_rk=_bool("DEFAULT_RKN", True),
        default_rk_ip=rk_ip,
        default_sb=_bool("DEFAULT_VIRUS", False),
        default_ssl=_bool("DEFAULT_SSL_CHECK", True),
        notify_mails=_list("PING_ADMIN_NOTIFY_MAILS"),
        notify_ims=_list("PING_ADMIN_NOTIFY_IMS"),
        daily_report_hour=_int("DAILY_REPORT_HOUR", 10),
        low_balance_days=_int("LOW_BALANCE_DAYS", 7),
        region_points=_list("REGION_POINTS"),
        check_timeout=_int("CHECK_TIMEOUT", 15),
    )
