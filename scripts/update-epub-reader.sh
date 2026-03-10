#!/usr/bin/env bash
set -euo pipefail

echo "🔧 epub-reader 更新工具"
echo ""

# 檢查是否在主專案根目錄
if [ ! -f "composer.json" ]; then
  echo "❌ 錯誤：請在主專案根目錄執行此腳本"
  exit 1
fi

# 檢查 epub-reader 目錄
if [ ! -d "epub-reader" ]; then
  echo "❌ 錯誤：找不到 epub-reader 目錄"
  exit 1
fi

echo "📦 步驟 1/3: 打包 epub-reader 前端資源"
echo "--------------------------------------------"
cd epub-reader

# 檢查是否有 node_modules
if [ ! -d "node_modules" ]; then
  echo "⚠️  epub-reader/node_modules 不存在，執行 npm install..."
  ../vendor/bin/sail npm install
fi

echo "🔨 執行 npm run build..."
../vendor/bin/sail exec laravel.test bash -c "cd /var/www/html/epub-reader && npm run build"

echo ""
echo "✅ 前端打包完成"
echo ""

cd ..

echo "🔄 步驟 2/3: 更新 Composer 套件"
echo "--------------------------------------------"
vendor/bin/sail composer update cptw-and-yunwu/epub-reader

echo ""
echo "✅ Composer 套件已更新到 vendor/"
echo ""

echo "📤 步驟 3/3: 發布靜態資源"
echo "--------------------------------------------"
vendor/bin/sail artisan vendor:publish --tag=epub-reader-assets --force

echo ""
echo "✅ 靜態資源已發布到 public/vendor/epub-reader/"
echo ""

echo "🎉 epub-reader 更新完成！"
echo ""
echo "📝 下一步："
echo "  1. 測試功能：vendor/bin/sail artisan test --filter=EpubReader"
echo "  2. 檢查前端：訪問使用 epub-reader 的頁面"
echo "  3. 提交變更：git add . && git commit -m 'chore: 更新 epub-reader'"
