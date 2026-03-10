#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROCESSES="${PROCESSES:-14}"
SUITE="${1:-}"

if [[ "${LARAVEL_SAIL:-}" == "1" ]]; then
  ARTISAN_CMD=(php artisan)
else
  SAIL="${ROOT_DIR}/vendor/bin/sail"

  if [[ ! -x "${SAIL}" ]]; then
    echo "ERROR: sail not found at ${SAIL}" >&2
    exit 1
  fi

  ARTISAN_CMD=("${SAIL}" artisan)
fi

run_suite() {
  local suite="$1"

  echo "[$suite]"
  "${ARTISAN_CMD[@]}" test --compact --parallel --processes="${PROCESSES}" --testsuite="${suite}"
}

if [[ -n "${SUITE}" ]]; then
  run_suite "${SUITE}"
  exit 0
fi

run_suite "Unit"
run_suite "UnitDb"
run_suite "Feature"
run_suite "Light"
