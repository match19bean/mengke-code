#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
SHARED_DIR="/var/www/shared"
WEB_USER="www-data"   # 視環境改成 nginx 或 apache
OS_USER="ubuntu"

echo ">>> Verify symlinks"
if [ ! -L "${APP_DIR}/storage" ]; then
  echo "ERROR: ${APP_DIR}/storage is not a symlink"
  exit 1
fi
if [ "$(readlink -f ${APP_DIR}/storage)" != "${SHARED_DIR}/storage" ]; then
  echo "ERROR: ${APP_DIR}/storage does not point to ${SHARED_DIR}/storage"
  exit 1
fi

if [ ! -L "${APP_DIR}/bootstrap/cache" ]; then
  echo "ERROR: ${APP_DIR}/bootstrap/cache is not a symlink"
  exit 1
fi
if [ "$(readlink -f ${APP_DIR}/bootstrap/cache)" != "${SHARED_DIR}/bootstrap/cache" ]; then
  echo "ERROR: ${APP_DIR}/bootstrap/cache does not point to ${SHARED_DIR}/bootstrap/cache"
  exit 1
fi

echo ">>> Rebuild Laravel caches"
pushd "${APP_DIR}" >/dev/null

cleanup() {
  php artisan up || true
}
trap cleanup EXIT

php artisan down --retry=60 || true
php artisan optimize:clear
php artisan view:cache
php artisan optimize
php artisan filament:optimize
php artisan app:generate-sitemap
php artisan google-fonts:fetch
php artisan up
trap - EXIT

# 確認權限
sudo chown -R "${OS_USER}:${WEB_USER}" storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache

popd >/dev/null

echo ">>> Restart services"
# Supervisor / Horizon
sudo supervisorctl reread || true
sudo supervisorctl update || true
php artisan horizon:terminate || true   # 讓 Horizon 重啟載入新程式碼
sudo supervisorctl restart horizon || true

# 驗證 Horizon long-running-queue 啟動
echo ">>> Verify Horizon queues"
sleep 3
if php artisan horizon:list | grep -q "long-running-queue"; then
  echo "  ✓ long-running-queue worker active"
else
  echo "  ⚠️  long-running-queue worker not found"
  echo "  Please check Horizon configuration: config/horizon.php"
fi

sudo systemctl reload php8.4-fpm || sudo systemctl restart php8.4-fpm
sudo systemctl reload nginx      || sudo systemctl restart nginx
