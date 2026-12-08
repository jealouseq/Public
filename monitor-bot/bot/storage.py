"""Локальное хранилище бота (SQLite): последние состояния задач, кэш проверок, настройки."""
from __future__ import annotations

import json
import sqlite3
import threading
import time
from pathlib import Path
from typing import Any

_SCHEMA = """
CREATE TABLE IF NOT EXISTS task_state (
    tid INTEGER PRIMARY KEY,
    data TEXT NOT NULL,
    updated_at REAL NOT NULL
);
CREATE TABLE IF NOT EXISTS prefs (
    tid INTEGER PRIMARY KEY,
    data TEXT NOT NULL            -- JSON: servers, points, rk_ip, alerts, expiry
);
CREATE TABLE IF NOT EXISTS expiry (
    kind TEXT NOT NULL,          -- 'ssl' | 'domain'
    name TEXT NOT NULL,          -- хост или домен
    expires_at REAL,             -- unix time
    info TEXT NOT NULL DEFAULT '',
    error TEXT NOT NULL DEFAULT '',
    checked_at REAL NOT NULL DEFAULT 0,
    notified INTEGER,            -- последний порог (в днях), о котором уже сообщили
    PRIMARY KEY (kind, name)
);
CREATE TABLE IF NOT EXISTS kv (
    key TEXT PRIMARY KEY,
    value TEXT NOT NULL
);
"""


class Storage:
    def __init__(self, path: str):
        if path != ":memory:":
            Path(path).parent.mkdir(parents=True, exist_ok=True)
        self._db = sqlite3.connect(path, check_same_thread=False)
        self._db.row_factory = sqlite3.Row
        self._lock = threading.Lock()
        with self._lock:
            self._db.executescript(_SCHEMA)
            self._migrate()
            self._db.commit()

    def _migrate(self) -> None:
        """Перенос настроек из старой таблицы task_prefs (версия 1)."""
        old = self._db.execute("SELECT name FROM sqlite_master WHERE type='table' AND name='task_prefs'").fetchone()
        if not old:
            return
        for row in self._db.execute("SELECT tid, regions, points, rk_ip FROM task_prefs").fetchall():
            data = {"servers": "rueu" if row["regions"] else "auto",
                    "points": [p for p in (row["points"] or "").split(",") if p], "rk_ip": row["rk_ip"]}
            self._db.execute("INSERT OR IGNORE INTO prefs(tid, data) VALUES(?,?)", (row["tid"], json.dumps(data)))
        self._db.execute("DROP TABLE task_prefs")

    def _exec(self, sql: str, args: tuple = ()) -> list[sqlite3.Row]:
        with self._lock:
            cur = self._db.execute(sql, args)
            rows = cur.fetchall()
            self._db.commit()
            return rows

    # ------------------------------------------------------------ состояния задач
    def get_states(self) -> dict[int, dict]:
        return {row["tid"]: json.loads(row["data"]) for row in self._exec("SELECT tid, data FROM task_state")}

    def save_state(self, tid: int, data: dict) -> None:
        self._exec(
            "INSERT INTO task_state(tid, data, updated_at) VALUES(?,?,?) "
            "ON CONFLICT(tid) DO UPDATE SET data=excluded.data, updated_at=excluded.updated_at",
            (tid, json.dumps(data, ensure_ascii=False), time.time()),
        )

    def delete_state(self, tid: int) -> None:
        self._exec("DELETE FROM task_state WHERE tid=?", (tid,))

    # ------------------------------------------------------------ настройки задач
    PREF_DEFAULTS = {
        "servers": "auto",  # auto | ru | eu | rueu — откуда проверяет ping-admin
        "points": [],       # выбранные точки мониторинга (для servers != auto)
        "rk_ip": None,      # режим проверки РКН (ping-admin не всегда возвращает его в списке задач)
        "alerts": True,     # присылать оповещения о падении/восстановлении
        "expiry": True,     # напоминать об окончании SSL-сертификата и домена
    }

    def get_prefs(self, tid: int) -> dict:
        rows = self._exec("SELECT data FROM prefs WHERE tid=?", (tid,))
        prefs = dict(self.PREF_DEFAULTS)
        if rows:
            prefs.update(json.loads(rows[0]["data"]))
        return prefs

    def all_prefs(self) -> dict[int, dict]:
        return {row["tid"]: {**self.PREF_DEFAULTS, **json.loads(row["data"])}
                for row in self._exec("SELECT tid, data FROM prefs")}

    def set_prefs(self, tid: int, **changes: Any) -> None:
        rows = self._exec("SELECT data FROM prefs WHERE tid=?", (tid,))
        data = json.loads(rows[0]["data"]) if rows else {}
        data.update(changes)
        self._exec("INSERT INTO prefs(tid, data) VALUES(?,?) ON CONFLICT(tid) DO UPDATE SET data=excluded.data",
                   (tid, json.dumps(data, ensure_ascii=False)))

    def delete_prefs(self, tid: int) -> None:
        self._exec("DELETE FROM prefs WHERE tid=?", (tid,))

    # ------------------------------------------------------------ сроки SSL / доменов
    def get_expiry(self, kind: str, name: str) -> dict | None:
        rows = self._exec("SELECT * FROM expiry WHERE kind=? AND name=?", (kind, name))
        return dict(rows[0]) if rows else None

    def save_expiry(self, kind: str, name: str, *, expires_at: float | None, info: str = "",
                    error: str = "") -> None:
        old = self.get_expiry(kind, name)
        notified = old["notified"] if old else None
        # Сертификат/домен продлили — начинаем отсчёт порогов заново.
        if old and expires_at and old["expires_at"] and expires_at > old["expires_at"] + 86400:
            notified = None
        self._exec(
            "INSERT INTO expiry(kind, name, expires_at, info, error, checked_at, notified) VALUES(?,?,?,?,?,?,?) "
            "ON CONFLICT(kind, name) DO UPDATE SET expires_at=excluded.expires_at, info=excluded.info, "
            "error=excluded.error, checked_at=excluded.checked_at, notified=excluded.notified",
            (kind, name, expires_at, info, error, time.time(), notified),
        )

    def set_notified(self, kind: str, name: str, level: int | None) -> None:
        self._exec("UPDATE expiry SET notified=? WHERE kind=? AND name=?", (level, kind, name))

    # ------------------------------------------------------------ ключ-значение
    def get(self, key: str, default: Any = None) -> Any:
        rows = self._exec("SELECT value FROM kv WHERE key=?", (key,))
        return json.loads(rows[0]["value"]) if rows else default

    def set(self, key: str, value: Any) -> None:
        self._exec(
            "INSERT INTO kv(key, value) VALUES(?,?) ON CONFLICT(key) DO UPDATE SET value=excluded.value",
            (key, json.dumps(value, ensure_ascii=False)),
        )
