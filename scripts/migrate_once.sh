#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
LOCK_NAME="aitehub:migrate"   # 可加上環境別，例如 aitehub:prod:migrate
LOCK_TIMEOUT=60               # 等待鎖 60 秒（依需求調整）

# 讀取 .env（簡單 parser：忽略註解與空行）
ENV_FILE="${APP_DIR}/.env"
if [ ! -f "${ENV_FILE}" ]; then
  echo "ERROR: ${ENV_FILE} not found"
  exit 1
fi

# 從 .env 取出 DB 連線參數
get_env() {
  local key="$1"
  # 取第一個出現的 key，去掉引號
  grep -m1 -E "^${key}=" "${ENV_FILE}" | sed -E "s/^${key}=//" | sed -E 's/^["'\'']?(.*)["'\'']?$/\1/'
}

DB_HOST="$(get_env DB_HOST)"
DB_PORT="$(get_env DB_PORT)"
DB_NAME="$(get_env DB_DATABASE)"
DB_USER="$(get_env DB_USERNAME)"
DB_PASS="$(get_env DB_PASSWORD)"

# 預設值
DB_PORT="${DB_PORT:-3306}"

# 建 mysql 連線參數（避免在 ps 看到密碼，使用 MYSQL_PWD 環境變數）
export MYSQL_PWD="${DB_PASS}"
MYSQL_CMD=(mysql -N -B -h "${DB_HOST}" -P "${DB_PORT}" -u "${DB_USER}" "${DB_NAME}")

# 先嘗試取得 named lock
echo ">>> Try acquiring DB named lock: '${LOCK_NAME}' (${LOCK_TIMEOUT}s timeout)"
LOCK_RESULT="$("${MYSQL_CMD[@]}" -e "SELECT GET_LOCK('${LOCK_NAME}', ${LOCK_TIMEOUT});" || echo "ERR")"

if [ "${LOCK_RESULT}" != "1" ]; then
  echo "Skip migration (lock not acquired or error). Result: ${LOCK_RESULT}"
  exit 0
fi

# 確保釋放鎖
release_lock() {
  "${MYSQL_CMD[@]}" -e "SELECT RELEASE_LOCK('${LOCK_NAME}');" >/dev/null 2>&1 || true
}
trap release_lock EXIT

# 跑 migrate（只在拿到鎖的這台跑）
echo ">>> Lock acquired → running migrations"
pushd "${APP_DIR}" >/dev/null
php artisan migrate --force
popd >/dev/null

echo ">>> Migration done, releasing lock"
# trap EXIT 會自動釋放；也可主動釋放一次
release_lock
