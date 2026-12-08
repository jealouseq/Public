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
CREATE TABLE IF NOT EXISTS task_prefs (
    tid INTEGER PRIMARY KEY,
    regions INTEGER NOT NULL DEFAULT 0,
    points TEXT NOT NULL DEFAULT '',
    rk_ip INTEGER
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
            self._db.commit()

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
    def get_prefs(self, tid: int) -> dict:
        rows = self._exec("SELECT regions, points, rk_ip FROM task_prefs WHERE tid=?", (tid,))
        if not rows:
            return {"regions": 0, "points": [], "rk_ip": None}
        row = rows[0]
        return {
            "regions": row["regions"],
            "points": [p for p in row["points"].split(",") if p],
            "rk_ip": row["rk_ip"],
        }

    def set_prefs(self, tid: int, **changes: Any) -> None:
        prefs = self.get_prefs(tid)
        prefs.update(changes)
        self._exec(
            "INSERT INTO task_prefs(tid, regions, points, rk_ip) VALUES(?,?,?,?) "
            "ON CONFLICT(tid) DO UPDATE SET regions=excluded.regions, points=excluded.points, rk_ip=excluded.rk_ip",
            (tid, int(prefs["regions"]), ",".join(prefs["points"]), prefs["rk_ip"]),
        )

    def delete_prefs(self, tid: int) -> None:
        self._exec("DELETE FROM task_prefs WHERE tid=?", (tid,))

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
