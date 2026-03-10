#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
SHARED_DIR="/var/www/shared"
WEB_USER="www-data"   # 視環境改成 nginx 或 apache
OS_USER="ubuntu"

export APP_ENV=production

echo ">>> Ensure APP_DIR exists"
sudo mkdir -p "${APP_DIR}"

echo ">>> Ensure SHARED_DIR structure exists"
sudo mkdir -p "${SHARED_DIR}/storage/framework"/{cache,data,sessions,views}
sudo mkdir -p "${SHARED_DIR}/storage/logs"
sudo mkdir -p "${SHARED_DIR}/bootstrap/cache"
sudo mkdir -p "${SHARED_DIR}/storage/app/puppeteer-cache"
sudo mkdir -p "${SHARED_DIR}/storage/app/puppeteer-tmp"
sudo mkdir -p "${SHARED_DIR}/storage/app/aws"

# 權限設定
sudo chown -R "${OS_USER}:${WEB_USER}" "${SHARED_DIR}"
sudo chmod -R ug+rwX "${SHARED_DIR}"

echo ">>> Check .env"
if [ ! -f "/var/www/.env" ]; then
  echo "ERROR: /var/www/.env not found. Please provide it before deployment."
  exit 1
fi

echo ">>> Check CloudFront private key"
CLOUDFRONT_KEY_PATH="${SHARED_DIR}/storage/app/aws/cloudfront_private_key.pem"
if [ ! -f "${CLOUDFRONT_KEY_PATH}" ]; then
  echo "WARNING: CloudFront private key not found at: ${CLOUDFRONT_KEY_PATH}"
  echo "  Please upload it before enabling CloudFront."
  echo "  You can upload with: aws s3 cp cloudfront_private_key.pem s3://your-config-bucket/"
else
  echo "  ✓ CloudFront private key found"
  sudo chmod 600 "${CLOUDFRONT_KEY_PATH}"
fi


# 可選：備份現有 APP_DIR（保留 5 份）
#if [ -d "${APP_DIR}" ]; then
#  TS="$(date +%Y%m%d%H%M%S)"
#  BACKUP="/var/www/aitehub_backup_${TS}.tar.gz"
#  sudo tar -C /var/www -czf "${BACKUP}" "aitehub" || true
#  sudo ls -1t /var/www/aitehub_backup_*.tar.gz 2>/dev/null | tail -n +6 | xargs -r sudo rm -f
#  echo ">>> Backup current to: ${BACKUP}"
#fi
