#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROCESSES="${PROCESSES:-14}"
FAST_FEATURE_COUNT="${FAST_FEATURE_COUNT:-12}"

if [[ "${LARAVEL_SAIL:-}" == "1" ]]; then
  ARTISAN_CMD=(php artisan)
  PEST_CMD=(php vendor/bin/pest)
else
  SAIL="${ROOT_DIR}/vendor/bin/sail"

  if [[ ! -x "${SAIL}" ]]; then
    echo "ERROR: sail not found at ${SAIL}" >&2
    exit 1
  fi

  ARTISAN_CMD=("${SAIL}" artisan)
  PEST_CMD=("${SAIL}" php vendor/bin/pest)
fi

echo "[1/3] Unit (pure logic)"
"${ARTISAN_CMD[@]}" test --compact --parallel --processes="${PROCESSES}" --testsuite=Unit

echo "[2/3] Light"
"${ARTISAN_CMD[@]}" test --compact --parallel --processes="${PROCESSES}" --testsuite=Light

if [[ "${FAST_FEATURE_COUNT}" == "0" ]]; then
  echo "[3/3] Feature smoke skipped (FAST_FEATURE_COUNT=0)"
  exit 0
fi

mapfile -t fast_feature_tests < <(
  find "${ROOT_DIR}/tests/Feature" -type f -name '*Test.php' \
    -not -path '*/__tmp_*/*' \
    | sed "s#^${ROOT_DIR}/##" \
    | sort \
    | head -n "${FAST_FEATURE_COUNT}"
)

if [[ ${#fast_feature_tests[@]} -eq 0 ]]; then
  echo "[3/3] No feature tests found; skip"
  exit 0
fi

echo "[3/3] Feature smoke (${#fast_feature_tests[@]} files)"
feature_class_parts=()
for rel_path in "${fast_feature_tests[@]}"; do
  class_name="${rel_path%.php}"
  class_name="${class_name//\//\\}"
  class_name="Tests\\${class_name#tests\\}"
  class_name="${class_name//\\/\\\\}"
  feature_class_parts+=("${class_name}")
done

feature_filter="$(IFS='|'; printf '%s' "${feature_class_parts[*]}")"
"${PEST_CMD[@]}" --compact --parallel --processes="${PROCESSES}" --testsuite=Feature --filter="^(${feature_filter})(::|\\b)"
