#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
SHARED_DIR="/var/www/shared"
PUBLIC_DIR="${APP_DIR}/public"
WEB_USER="www-data"
OS_USER="ubuntu"

echo ">>> Verify essential artifacts"
test -f "${APP_DIR}/public/build/manifest.json" || { echo "ERROR: Vite assets missing"; exit 1; }
test -d "${APP_DIR}/vendor" || { echo "ERROR: vendor missing"; exit 1; }

echo ">>> Ensure Node runtime dependencies for EPUB scripts"
cd "${APP_DIR}"
export APP_ENV=production
export NODE_ENV=production
export CI=true
export PNPM_SKIP_UPDATE_CHECK=true

if [ -f "pnpm-lock.yaml" ]; then
  install_with_npm() {
    npm install --omit=dev --no-audit --no-fund --ignore-scripts
  }

  if command -v pnpm >/dev/null 2>&1; then
    if ! pnpm install --frozen-lockfile --prod --ignore-workspace --force --reporter=append-only --ignore-scripts; then
      echo "WARNING: pnpm install failed, fallback to npm install"
      install_with_npm
    fi
  elif command -v corepack >/dev/null 2>&1; then
    if ! corepack pnpm install --frozen-lockfile --prod --ignore-workspace --force --reporter=append-only --ignore-scripts; then
      echo "WARNING: corepack pnpm install failed, fallback to npm install"
      install_with_npm
    fi
  elif command -v npm >/dev/null 2>&1; then
    install_with_npm
  else
    echo "ERROR: Neither pnpm/corepack/npm is available on host"
    exit 1
  fi
fi

test -d node_modules/@aws-sdk/client-s3 || { echo "ERROR: @aws-sdk/client-s3 missing after install"; exit 1; }
test -d node_modules/adm-zip || { echo "ERROR: adm-zip missing after install"; exit 1; }
test -d node_modules/xml2js || { echo "ERROR: xml2js missing after install"; exit 1; }

node -e "Promise.all([import('@aws-sdk/client-s3'), import('adm-zip'), import('xml2js')]).catch((error) => { console.error(error); process.exit(1); });" >/dev/null

echo ">>> Prepare shared storage"
sudo mkdir -p "${SHARED_DIR}/storage/framework"/{cache,data,sessions,views}
sudo mkdir -p "${SHARED_DIR}/storage/logs"
sudo mkdir -p "${SHARED_DIR}/bootstrap/cache"
sudo mkdir -p "${SHARED_DIR}/storage/app/puppeteer-cache" "${SHARED_DIR}/storage/app/puppeteer-tmp" "${SHARED_DIR}/storage/app/aws"

sudo rm -rf "${APP_DIR}/storage"
sudo ln -sfn "${SHARED_DIR}/storage" "${APP_DIR}/storage"

sudo rm -rf "${APP_DIR}/bootstrap/cache"
sudo ln -sfn "${SHARED_DIR}/bootstrap/cache" "${APP_DIR}/bootstrap/cache"

echo ">>> Link .env"
if [ -f "/var/www/.env" ]; then
  sudo ln -sfn "/var/www/.env" "${APP_DIR}/.env"
else
  echo "WARNING: /var/www/.env not found. Creating empty .env to avoid artisan failures."
  sudo touch "${APP_DIR}/.env"
  sudo chmod 640 "${APP_DIR}/.env"
fi

echo ">>> Check epub-reader installation"
cd "${APP_DIR}"
if [ ! -f "config/epub-reader.php" ]; then
  echo "  → First-time setup: Publishing epub-reader assets..."
  sudo -u "${OS_USER}" php artisan epub-reader:install --no-interaction
else
  echo "  ✓ epub-reader already installed"
fi

echo ">>> Permissions for shared dirs"
sudo chown -h "${OS_USER}:${WEB_USER}" "${APP_DIR}/storage" "${APP_DIR}/bootstrap/cache"
sudo chown -R "${OS_USER}:${WEB_USER}" "${SHARED_DIR}"
sudo chmod -R ug+rwX "${SHARED_DIR}"

# --- EC2 Instance ID (IMDSv2) ---
echo ">>> Write instance-id.txt"
INSTANCE_ID="unknown"
TOKEN="$(curl -sS -m 2 -X PUT "http://169.254.169.254/latest/api/token" \
  -H "X-aws-ec2-metadata-token-ttl-seconds: 60" || true)"
if [[ -n "${TOKEN}" ]]; then
  IID="$(curl -sS -m 2 -H "X-aws-ec2-metadata-token: ${TOKEN}" \
    http://169.254.169.254/latest/meta-data/instance-id || true)"
  [[ -n "${IID}" ]] && INSTANCE_ID="${IID}"
fi
echo -n "${INSTANCE_ID}" > "${PUBLIC_DIR}/instance-id.txt"
echo "Wrote ${PUBLIC_DIR}/instance-id.txt = ${INSTANCE_ID}"

# --- Version: ALWAYS overwrite public/version.txt (never reuse old disk file) ---
echo ">>> Write version.txt (always overwrite)"
VERSION_FILE="${PUBLIC_DIR}/version.txt"
VERSION="unknown"

if [[ -f "${APP_DIR}/build-info.json" ]]; then
  if command -v python3 >/dev/null 2>&1; then
    VERSION="$(python3 - <<'PY'
import json
d=json.load(open("/var/www/aitehub/build-info.json"))
print(d.get("commit") or d.get("sourceVersion") or "unknown")
PY
)"
  else
    # 超保底（沒 python3）：粗略抓 commit 欄位
    VERSION="$(grep -oE '"commit"\s*:\s*"[^"]+"' "${APP_DIR}/build-info.json" | head -n 1 | cut -d'"' -f4 || true)"
    [[ -z "${VERSION}" ]] && VERSION="unknown"
  fi
  echo "Using version from build-info.json: ${VERSION}"

elif [[ -d "${APP_DIR}/.git" ]]; then
  VERSION="$(cd "${APP_DIR}" && git rev-parse HEAD 2>/dev/null || echo unknown)"
  echo "Using version from .git: ${VERSION}"

else
  VERSION="unknown-$(date -u +%Y%m%dT%H%M%SZ)"
  echo "Using fallback version: ${VERSION}"
fi

echo -n "${VERSION}" > "${VERSION_FILE}"
echo "Wrote ${VERSION_FILE} = ${VERSION}"

sudo chown "${OS_USER}:${WEB_USER}" "${PUBLIC_DIR}/instance-id.txt" "${VERSION_FILE}"
sudo chmod 664 "${PUBLIC_DIR}/instance-id.txt" "${VERSION_FILE}"
