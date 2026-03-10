#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
ENV_FILE="/var/www/.env"

echo ">>> Verify epub-reader configuration"

# 檢查必要的環境變數
REQUIRED_VARS=(
    "EPUB_READER_CLOUDFRONT_ENABLED"
    "EPUB_READER_CLOUDFRONT_DOMAIN"
    "EPUB_READER_CLOUDFRONT_KEY_PAIR_ID"
    "EPUB_READER_CLOUDFRONT_PRIVATE_KEY_PATH"
    "EPUB_READER_KMS_KEY_ID"
    "PUPPETEER_EXECUTABLE_PATH"
    "EPUB_READER_DISABLE_WEB_SECURITY"
)

MISSING_VARS=()
for VAR in "${REQUIRED_VARS[@]}"; do
    if ! grep -q "^${VAR}=" "${ENV_FILE}" 2>/dev/null; then
        MISSING_VARS+=("$VAR")
    fi
done

if [ ${#MISSING_VARS[@]} -gt 0 ]; then
    echo "⚠️  Warning: Missing environment variables in ${ENV_FILE}:"
    printf '    - %s\n' "${MISSING_VARS[@]}"
    echo ""
    echo "  These variables are required for epub-reader functionality:"
    echo "  - EPUB_READER_KMS_KEY_ID: Required for encrypting new books"
    echo "  - EPUB_READER_CLOUDFRONT_*: Optional, for CDN signed URLs"
    echo "  - PUPPETEER_*: Required for cache generation when uploading books"
else
    echo "  ✓ All required epub-reader environment variables found"
fi

# 檢查 CloudFront 私鑰檔案
CLOUDFRONT_KEY_PATH=$(grep "^EPUB_READER_CLOUDFRONT_PRIVATE_KEY_PATH=" "${ENV_FILE}" | cut -d'=' -f2 | tr -d '"' || echo "")
if [ -n "${CLOUDFRONT_KEY_PATH}" ]; then
    if [ -f "${CLOUDFRONT_KEY_PATH}" ]; then
        echo "  ✓ CloudFront private key found at: ${CLOUDFRONT_KEY_PATH}"
    else
        echo "  ⚠️  CloudFront private key NOT found at: ${CLOUDFRONT_KEY_PATH}"
        echo "     Please upload it to the server before enabling CloudFront"
    fi
fi

# 檢查 Puppeteer Chrome 可執行檔
PUPPETEER_PATH=$(grep "^PUPPETEER_EXECUTABLE_PATH=" "${ENV_FILE}" | cut -d'=' -f2 | tr -d '"' || echo "")
if [ -n "${PUPPETEER_PATH}" ]; then
    if [ -f "${PUPPETEER_PATH}" ]; then
        echo "  ✓ Chrome executable found at: ${PUPPETEER_PATH}"
    else
        echo "  ⚠️  Chrome executable NOT found at: ${PUPPETEER_PATH}"
        echo "     Please install Chrome: apt-get install -y google-chrome-stable"
    fi
fi

# 檢查 epub-reader 路由是否註冊
cd "${APP_DIR}"
ROUTE_COUNT=$(php artisan route:list --json | grep -c "epub-reader" || echo "0")
if [ "$ROUTE_COUNT" -ge 26 ]; then
    echo "  ✓ epub-reader routes registered (${ROUTE_COUNT} routes)"
else
    echo "  ⚠️  epub-reader routes may not be registered (${ROUTE_COUNT} routes, expected 26+)"
fi

# 檢查 epub-reader Artisan 命令
COMMAND_COUNT=$(php artisan list --format=json | grep -c "epub-reader:" || echo "0")
if [ "$COMMAND_COUNT" -ge 4 ]; then
    echo "  ✓ epub-reader commands available (${COMMAND_COUNT} commands)"
else
    echo "  ⚠️  epub-reader commands may not be available (${COMMAND_COUNT} commands, expected 4+)"
fi

echo ""
echo "✅ epub-reader verification complete"

echo ""
echo ">>> Verify epub-reader public assets (commit-based)"

ASSET_DIR="${APP_DIR}/public/vendor/epub-reader"
ES_BUNDLE="${ASSET_DIR}/epub-reader.es.js"
UMD_BUNDLE="${ASSET_DIR}/epub-reader.umd.js"

if [ ! -f "${ES_BUNDLE}" ]; then
    echo "ERROR: Missing ${ES_BUNDLE}"
    exit 1
fi

if [ ! -f "${UMD_BUNDLE}" ]; then
    echo "ERROR: Missing ${UMD_BUNDLE}"
    exit 1
fi

# 防止回歸：舊版 bundle 會打 /epub-reader/reading/{id}
if grep -q "/epub-reader/reading/" "${ES_BUNDLE}"; then
    echo "ERROR: Stale epub-reader.es.js contains '/epub-reader/reading/' path"
    exit 1
fi

echo "  ✓ epub-reader public assets OK"
