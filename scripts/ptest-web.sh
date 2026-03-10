#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
SAIL="${ROOT_DIR}/vendor/bin/sail"
BROWSER_TIMEOUT_SECONDS="${PTEST_BROWSER_TIMEOUT_SECONDS:-900}"
INTEGRATION_TIMEOUT_SECONDS="${PTEST_INTEGRATION_TIMEOUT_SECONDS:-600}"
INCLUDE_BROWSER_CORE="${PTEST_BROWSER_INCLUDE_CORE:-0}"
INCLUDE_BROWSER_HEAVY="${PTEST_BROWSER_INCLUDE_HEAVY:-0}"

print_playwright_fix() {
  cat <<'EOF'
Playwright preflight failed or browser tests require an update.

Please run:
  ./vendor/bin/sail pnpm add -D playwright@latest
  ./vendor/bin/sail pnpm exec playwright install
EOF
}

print_timeout_fix() {
  local suite="$1"
  local timeout_seconds="$2"

  cat <<EOF
${suite} tests exceeded timeout (${timeout_seconds}s).

Please inspect the slow test directly:
  ./vendor/bin/sail php vendor/bin/pest --compact tests/${suite}

If this duration is expected, rerun with a higher timeout:
  PTEST_${suite^^}_TIMEOUT_SECONDS=<seconds> bash scripts/ptest-web.sh
EOF
}

browser_mode_text() {
  if [[ "${INCLUDE_BROWSER_HEAVY}" == "1" ]]; then
    echo "full (includes browser-core + browser-heavy)"
    return
  fi

  if [[ "${INCLUDE_BROWSER_CORE}" == "1" ]]; then
    echo "core (includes browser-core, excludes browser-heavy)"
    return
  fi

  echo "smoke (excludes browser-core + browser-heavy)"
}

contains_playwright_outdated_error() {
  local text="$1"

  if command -v rg >/dev/null 2>&1; then
    printf '%s\n' "${text}" | rg -qi "PlaywrightOutdatedException|Playwright is outdated|npm install playwright@latest"
    return $?
  fi

  printf '%s\n' "${text}" | grep -Eqi "PlaywrightOutdatedException|Playwright is outdated|npm install playwright@latest"
}

if [[ "${LARAVEL_SAIL:-}" == "1" ]]; then
  PNPM_CMD=(pnpm)
  PEST_CMD=(php vendor/bin/pest)
else
  if [[ ! -x "${SAIL}" ]]; then
    echo "ERROR: sail not found at ${SAIL}" >&2
    exit 1
  fi

  PNPM_CMD=("${SAIL}" pnpm)
  PEST_CMD=("${SAIL}" php vendor/bin/pest)
fi

echo "[1/3] Playwright preflight"
set +e
playwright_version_output="$("${PNPM_CMD[@]}" exec playwright --version 2>&1)"
playwright_version_status=$?
set -e

if [[ ${playwright_version_status} -ne 0 ]]; then
  echo "${playwright_version_output}" >&2
  print_playwright_fix >&2
  exit 1
fi

echo "${playwright_version_output}"

echo "[2/3] Browser tests ($(browser_mode_text))"
browser_args=(--compact tests/Browser)

if [[ "${INCLUDE_BROWSER_HEAVY}" != "1" && "${INCLUDE_BROWSER_CORE}" == "1" ]]; then
  browser_args=(--compact --exclude-group=browser-heavy tests/Browser)
fi

if [[ "${INCLUDE_BROWSER_HEAVY}" != "1" && "${INCLUDE_BROWSER_CORE}" != "1" ]]; then
  browser_args=(--compact --exclude-group=browser-heavy --exclude-group=browser-core tests/Browser)
fi

set +e
if command -v timeout >/dev/null 2>&1; then
  browser_output="$(timeout "${BROWSER_TIMEOUT_SECONDS}" "${PEST_CMD[@]}" "${browser_args[@]}" 2>&1)"
  browser_status=$?
else
  browser_output="$("${PEST_CMD[@]}" "${browser_args[@]}" 2>&1)"
  browser_status=$?
fi
set -e

if [[ ${browser_status} -ne 0 ]]; then
  echo "${browser_output}" >&2

  if [[ ${browser_status} -eq 124 ]]; then
    print_timeout_fix "Browser" "${BROWSER_TIMEOUT_SECONDS}" >&2
  fi

  if contains_playwright_outdated_error "${browser_output}"; then
    print_playwright_fix >&2
  fi

  exit ${browser_status}
fi

echo "${browser_output}"

echo "[3/3] Integration tests"
set +e
if command -v timeout >/dev/null 2>&1; then
  integration_output="$(timeout "${INTEGRATION_TIMEOUT_SECONDS}" "${PEST_CMD[@]}" --compact tests/Integration 2>&1)"
  integration_status=$?
else
  integration_output="$("${PEST_CMD[@]}" --compact tests/Integration 2>&1)"
  integration_status=$?
fi
set -e

if [[ ${integration_status} -ne 0 ]]; then
  echo "${integration_output}" >&2

  if [[ ${integration_status} -eq 124 ]]; then
    print_timeout_fix "Integration" "${INTEGRATION_TIMEOUT_SECONDS}" >&2
  fi

  exit ${integration_status}
fi

echo "${integration_output}"
