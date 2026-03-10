#!/usr/bin/env bash
set -Eeuo pipefail

APP_DIR="/var/www/aitehub"
PUBLIC_DIR="${APP_DIR}/public"

# 就地自檢（綠機本地）
curl -fsS http://127.0.0.1/up

# 驗證檔案存在且非空
for f in instance-id.txt version.txt; do
  if [[ ! -s "${PUBLIC_DIR}/${f}" ]]; then
    echo "ERROR: ${PUBLIC_DIR}/${f} missing or empty"
    exit 1
  fi
done

# （選配）透過 ALB 測試 Host 規則（若你設了 preview 路由）
# ALB_DNS="your-alb-xxxxxxxx.ap-northeast-1.elb.amazonaws.com"
# curl -fsS -H "Host: preview.example.com" "https://${ALB_DNS}/"

echo "Validate OK"