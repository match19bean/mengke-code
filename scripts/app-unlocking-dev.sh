#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ADB_PATH="${ADB_PATH:-/mnt/d/AndroidStudio/platform-tools/adb.exe}"
APK_PATH="${APK_PATH:-$ROOT_DIR/android/app/build/outputs/apk/debug/unlocking-dev.apk}"

cd "$ROOT_DIR"
vendor/bin/sail artisan optimize
# Use shell mode so node_modules/.bin (vite) is resolved correctly in Sail.
vendor/bin/sail bash -lc 'pnpm run build'
vendor/bin/sail npx cap sync android

cd "$ROOT_DIR/android"
./gradlew assembleDebug

if [ ! -x "$ADB_PATH" ]; then
  echo "ADB_PATH not found: $ADB_PATH" >&2
  exit 1
fi

if [ ! -f "$APK_PATH" ]; then
  echo "APK not found: $APK_PATH" >&2
  exit 1
fi

"$ADB_PATH" install -r "$(wslpath -w "$APK_PATH")"
