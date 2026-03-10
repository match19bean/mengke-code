#!/bin/bash

# EPUB 效能測量腳本

EBOOK_ID="${1:-01K8Q6B6RQHDCAX7R0K90SE1WB}"

echo "=== EPUB 效能測量 ==="
echo "書籍 ID: $EBOOK_ID"
echo ""

# 清除快取
echo "清除快取..."
docker exec aitehub-laravel.test-1 php artisan cache:clear > /dev/null

# 測量首次載入（冷快取）
echo "測量首次載入（冷快取）..."
START=$(date +%s%3N)
docker exec aitehub-laravel.test-1 curl -s "http://localhost/api/v1/epub-reader/${EBOOK_ID}/onekey" \
  -H "Authorization: Bearer ${API_TOKEN}" \
  -X POST > /dev/null 2>&1
COLD_TIME=$(($(date +%s%3N) - START))

echo "首次載入時間: ${COLD_TIME}ms"

# 測量第二次載入（快取命中）
echo "測量第二次載入（快取命中）..."
START=$(date +%s%3N)
docker exec aitehub-laravel.test-1 curl -s "http://localhost/api/v1/epub-reader/${EBOOK_ID}/onekey" \
  -H "Authorization: Bearer ${API_TOKEN}" \
  -X POST > /dev/null 2>&1
HOT_TIME=$(($(date +%s%3N) - START))

echo "快取命中時間: ${HOT_TIME}ms"

# 計算改善比例
if [ $COLD_TIME -gt 0 ]; then
  IMPROVEMENT=$(echo "scale=2; ($COLD_TIME - $HOT_TIME) / $COLD_TIME * 100" | bc 2>/dev/null || echo "N/A")
else
  IMPROVEMENT="N/A"
fi

echo ""
echo "=== 結果 ==="
echo "快取改善: ${IMPROVEMENT}%"

if [ $HOT_TIME -lt 100 ]; then
  echo "目標達成: ✓ 是 (< 100ms)"
else
  echo "目標達成: ✗ 否 (目標: < 100ms, 實際: ${HOT_TIME}ms)"
fi
