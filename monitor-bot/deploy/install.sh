#!/usr/bin/env bash
# Установка и обновление бота на сервере Ubuntu/Debian (запускать от root).
#
#   curl -fsSL https://raw.githubusercontent.com/jealouseq/Public/claude/youthful-allen-n7cq1k/monitor-bot/deploy/install.sh -o install.sh
#   bash install.sh
#
# Повторный запуск обновляет код и перезапускает бота. .env и data/ не трогаются.
# Если скрипт лежит внутри папки monitor-bot (например, её скопировали на сервер),
# код берётся оттуда, иначе — с GitHub (REPO и BRANCH можно переопределить).
set -euo pipefail

REPO="${REPO:-jealouseq/Public}"
BRANCH="${BRANCH:-claude/youthful-allen-n7cq1k}"
APP_DIR=/opt/monitor-bot
APP_USER=monitorbot
SERVICE=monitor-bot

say() { printf '\n== %s\n' "$*"; }
die() { printf '\nОшибка: %s\n' "$*" >&2; exit 1; }

[ "$(id -u)" -eq 0 ] || die "запустите от root"
command -v apt-get >/dev/null || die "нужен Ubuntu или Debian"

say "Пакеты"
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq python3 python3-venv ca-certificates curl tzdata >/dev/null
python3 -c 'import sys; sys.exit(sys.version_info < (3, 11))' || die "нужен Python 3.11 или новее"

say "Пользователь $APP_USER"
id "$APP_USER" >/dev/null 2>&1 || useradd --system --create-home --shell /usr/sbin/nologin "$APP_USER"

say "Код"
SRC=""
HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" 2>/dev/null && pwd || true)"
if [ -n "$HERE" ] && [ -f "$HERE/../bot/__main__.py" ] && [ "$(cd "$HERE/.." && pwd)" != "$APP_DIR" ]; then
    SRC="$(cd "$HERE/.." && pwd)"
    echo "из папки $SRC"
else
    TMP="$(mktemp -d)"
    trap 'rm -rf "$TMP"' EXIT
    echo "с GitHub: $REPO, ветка $BRANCH"
    curl -fsSL "https://codeload.github.com/$REPO/tar.gz/refs/heads/$BRANCH" \
        | tar -xzf - -C "$TMP" --strip-components=1 --wildcards '*/monitor-bot/*'
    SRC="$TMP/monitor-bot"
    [ -f "$SRC/bot/__main__.py" ] || die "в архиве нет monitor-bot/bot"
fi
mkdir -p "$APP_DIR/data"
if [ "$SRC" != "$APP_DIR" ]; then
    rm -rf "$APP_DIR/bot" "$APP_DIR/deploy"
    cp -a "$SRC/bot" "$SRC/deploy" "$SRC/requirements.txt" "$SRC/.env.example" "$APP_DIR/"
    find "$APP_DIR/bot" -name '__pycache__' -prune -exec rm -rf {} +
    chmod -R u+rwX,go+rX,go-w "$APP_DIR/bot" "$APP_DIR/deploy"
fi

say "Зависимости Python"
[ -x "$APP_DIR/.venv/bin/python" ] || python3 -m venv "$APP_DIR/.venv"
"$APP_DIR/.venv/bin/pip" install -q --upgrade pip
"$APP_DIR/.venv/bin/pip" install -q -r "$APP_DIR/requirements.txt"

say "Настройки (.env)"
ENV_FILE="$APP_DIR/.env"
set_var() {  # set_var NAME VALUE — без вывода значения на экран
    local name="$1" value="$2"
    NAME="$name" VALUE="$value" python3 - "$ENV_FILE" <<'PY'
import os, sys
path, name, value = sys.argv[1], os.environ["NAME"], os.environ["VALUE"]
lines = open(path, encoding="utf-8").read().splitlines()
for i, line in enumerate(lines):
    if line.split("=", 1)[0].strip() == name:
        lines[i] = f"{name}={value}"
        break
else:
    lines.append(f"{name}={value}")
open(path, "w", encoding="utf-8").write("\n".join(lines) + "\n")
PY
}
get_var() { grep -E "^$1=" "$ENV_FILE" 2>/dev/null | tail -n1 | cut -d= -f2- || true; }
ask() {  # ask PROMPT [secret]
    local answer=""
    if (: </dev/tty) 2>/dev/null; then
        if [ "${2:-}" = secret ]; then
            read -r -s -p "$1" answer </dev/tty; echo >/dev/tty
        else
            read -r -p "$1" answer </dev/tty
        fi
    fi
    printf '%s' "$answer" | tr -d '[:space:]'
}

umask 077
if [ ! -f "$ENV_FILE" ]; then
    if [ -f /root/monitor-bot.env ]; then
        cp /root/monitor-bot.env "$ENV_FILE"
        echo "взят /root/monitor-bot.env"
    else
        cp "$APP_DIR/.env.example" "$ENV_FILE"
    fi
fi
[ -n "$(get_var BOT_TOKEN)" ] || [ -z "${BOT_TOKEN:-}" ] || set_var BOT_TOKEN "$BOT_TOKEN"
[ -n "$(get_var PING_ADMIN_API_KEY)" ] || [ -z "${PING_ADMIN_API_KEY:-}" ] || set_var PING_ADMIN_API_KEY "$PING_ADMIN_API_KEY"
[ -n "$(get_var ADMIN_IDS)" ] || [ -z "${ADMIN_IDS:-}" ] || set_var ADMIN_IDS "$ADMIN_IDS"
while [ -z "$(get_var BOT_TOKEN)" ]; do
    v="$(ask 'Токен бота от @BotFather (ввод скрыт): ' secret)"
    [ -n "$v" ] || die "токен не введён"
    set_var BOT_TOKEN "$v"
done
while [ -z "$(get_var PING_ADMIN_API_KEY)" ]; do
    v="$(ask 'API-ключ ping-admin (ввод скрыт): ' secret)"
    [ -n "$v" ] || die "ключ не введён"
    set_var PING_ADMIN_API_KEY "$v"
done
if [ -z "$(get_var ADMIN_IDS)" ]; then
    echo "Ваш Telegram ID (несколько — через запятую). Не знаете — оставьте пустым:"
    echo "бот на /start покажет ID, потом запустите этот скрипт ещё раз."
    v="$(ask 'ADMIN_IDS: ')"
    [ -z "$v" ] || set_var ADMIN_IDS "$v"
fi
# Код принадлежит root, бот может писать только в data/ и читать свой .env.
chown -R root:root "$APP_DIR"
chown -R "$APP_USER:$APP_USER" "$APP_DIR/data"
chown "$APP_USER:$APP_USER" "$ENV_FILE"
chmod 600 "$ENV_FILE"
"$APP_DIR/.venv/bin/python" -m compileall -q "$APP_DIR/bot" >/dev/null || true

say "Проверка доступа к Telegram и ping-admin"
(cd "$APP_DIR" && runuser -u "$APP_USER" -- .venv/bin/python deploy/check.py) \
    || die "бот не сможет работать (причина выше)"

say "Служба $SERVICE"
cp "$APP_DIR/deploy/monitor-bot.service" "/etc/systemd/system/$SERVICE.service"
systemctl daemon-reload
systemctl enable "$SERVICE" >/dev/null 2>&1
systemctl restart "$SERVICE"
sleep 6
if systemctl is-active --quiet "$SERVICE"; then
    echo "работает"
else
    journalctl -u "$SERVICE" -n 30 --no-pager
    die "служба не запустилась (журнал выше)"
fi
journalctl -u "$SERVICE" -n 10 --no-pager -o cat

cat <<EOF

Готово. Напишите боту /start.
  журнал:      journalctl -u $SERVICE -f
  настройки:   nano $ENV_FILE && systemctl restart $SERVICE
  обновление:  bash $APP_DIR/deploy/install.sh   (код берётся с GitHub)
EOF
