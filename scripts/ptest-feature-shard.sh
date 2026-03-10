#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROCESSES="${PROCESSES:-14}"
SHARD_INPUT="a"
DRY_RUN="${DRY_RUN:-0}"
WEIGHT_FILE="${WEIGHT_FILE:-${ROOT_DIR}/tmp/ptest-feature-durations.tsv}"
DEFAULT_WEIGHT_MS="${DEFAULT_WEIGHT_MS:-1000}"

usage() {
  cat <<'EOF' >&2
Usage: ptest-feature-shard.sh [a|b|1|2] [--dry-run] [--weights=/path/to/weights.tsv]

weights file format (tab-separated):
tests/Feature/FooTest.php    12.34
EOF
}

for arg in "$@"; do
  case "${arg}" in
    a|A|1|b|B|2)
      SHARD_INPUT="${arg}"
      ;;
    --dry-run)
      DRY_RUN=1
      ;;
    --weights=*)
      WEIGHT_FILE="${arg#*=}"
      ;;
    *)
      usage
      exit 1
      ;;
  esac
done

case "${SHARD_INPUT}" in
  a|A|1)
    shard_name="a"
    ;;
  b|B|2)
    shard_name="b"
    ;;
esac

if [[ "${LARAVEL_SAIL:-}" == "1" ]]; then
  PEST_CMD=(php vendor/bin/pest)
else
  SAIL="${ROOT_DIR}/vendor/bin/sail"

  if [[ ! -x "${SAIL}" ]]; then
    echo "ERROR: sail not found at ${SAIL}" >&2
    exit 1
  fi

  PEST_CMD=("${SAIL}" php vendor/bin/pest)
fi

mapfile -t feature_tests < <(
  find "${ROOT_DIR}/tests/Feature" -type f -name '*Test.php' \
    -not -path '*/__tmp_*/*' \
    | sort
)

if [[ ${#feature_tests[@]} -eq 0 ]]; then
  echo "ERROR: no feature tests found" >&2
  exit 1
fi

if ! [[ "${DEFAULT_WEIGHT_MS}" =~ ^[0-9]+$ ]]; then
  echo "ERROR: DEFAULT_WEIGHT_MS must be a positive integer" >&2
  exit 1
fi

normalize_weight_path() {
  local raw="$1"
  raw="${raw//$'\r'/}"
  raw="${raw//[$'\t\n']}"

  if [[ -z "${raw}" ]]; then
    return 1
  fi

  if [[ "${raw}" == "${ROOT_DIR}/"* ]]; then
    raw="${raw#${ROOT_DIR}/}"
  fi

  if [[ "${raw}" == Tests\\* ]]; then
    raw="${raw//\\//}"
    raw="tests/${raw#Tests/}"
  fi

  if [[ "${raw}" != tests/Feature/* ]]; then
    return 1
  fi

  if [[ "${raw}" != *.php ]]; then
    raw="${raw}.php"
  fi

  printf '%s\n' "${raw}"
}

declare -A weight_ms_by_test=()
weight_source="default(${DEFAULT_WEIGHT_MS}ms)"

if [[ -f "${WEIGHT_FILE}" ]]; then
  while IFS=$'\t' read -r raw_path raw_seconds _; do
    [[ -z "${raw_path}" ]] && continue
    [[ "${raw_path}" =~ ^# ]] && continue

    if ! rel_path="$(normalize_weight_path "${raw_path}")"; then
      continue
    fi

    seconds="$(printf '%s' "${raw_seconds}" | tr -d '[:space:]')"
    weight_ms="$(
      awk -v s="${seconds}" -v d="${DEFAULT_WEIGHT_MS}" '
        BEGIN {
          if (s ~ /^[0-9]+([.][0-9]+)?$/) {
            printf "%.0f", (s * 1000)
          } else {
            print d
          }
        }
      '
    )"

    if [[ -n "${weight_ms}" ]] && [[ "${weight_ms}" =~ ^[0-9]+$ ]]; then
      weight_ms_by_test["${rel_path}"]="${weight_ms}"
    fi
  done < "${WEIGHT_FILE}"

  if [[ ${#weight_ms_by_test[@]} -gt 0 ]]; then
    weight_source="file:${WEIGHT_FILE}"
  fi
fi

declare -a weighted_lines=()
for full_path in "${feature_tests[@]}"; do
  rel_path="${full_path#${ROOT_DIR}/}"
  weight_ms="${weight_ms_by_test[${rel_path}]:-${DEFAULT_WEIGHT_MS}}"
  weighted_lines+=("${weight_ms}"$'\t'"${rel_path}")
done

mapfile -t weighted_sorted < <(printf '%s\n' "${weighted_lines[@]}" | sort -t $'\t' -k1,1nr -k2,2)

declare -a shard_a_tests=()
declare -a shard_b_tests=()
sum_a_ms=0
sum_b_ms=0

for line in "${weighted_sorted[@]}"; do
  weight_ms="${line%%$'\t'*}"
  rel_path="${line#*$'\t'}"

  if (( sum_a_ms < sum_b_ms )); then
    shard_a_tests+=("${rel_path}")
    ((sum_a_ms += weight_ms))
    continue
  fi

  if (( sum_b_ms < sum_a_ms )); then
    shard_b_tests+=("${rel_path}")
    ((sum_b_ms += weight_ms))
    continue
  fi

  if (( ${#shard_a_tests[@]} <= ${#shard_b_tests[@]} )); then
    shard_a_tests+=("${rel_path}")
    ((sum_a_ms += weight_ms))
  else
    shard_b_tests+=("${rel_path}")
    ((sum_b_ms += weight_ms))
  fi
done

if [[ "${shard_name}" == "a" ]]; then
  selected_tests=("${shard_a_tests[@]}")
else
  selected_tests=("${shard_b_tests[@]}")
fi

if [[ ${#selected_tests[@]} -eq 0 ]]; then
  echo "ERROR: shard '${shard_name}' selected 0 tests" >&2
  exit 1
fi

a_secs="$(awk -v n="${sum_a_ms}" 'BEGIN { printf "%.2f", (n / 1000) }')"
b_secs="$(awk -v n="${sum_b_ms}" 'BEGIN { printf "%.2f", (n / 1000) }')"

feature_class_parts=()
for rel_path in "${selected_tests[@]}"; do
  class_name="${rel_path%.php}"
  class_name="${class_name//\//\\}"
  class_name="Tests\\${class_name#tests\\}"
  class_name="${class_name//\\/\\\\}"
  feature_class_parts+=("${class_name}")
done

echo "Sharding strategy: weighted (${weight_source})"
echo "Shard A: ${#shard_a_tests[@]} files, estimated ${a_secs}s"
echo "Shard B: ${#shard_b_tests[@]} files, estimated ${b_secs}s"

if [[ "${DRY_RUN}" == "1" ]]; then
  echo
  echo "Dry run shard '${shard_name}' (${#selected_tests[@]} files)"
  printf '%s\n' "${selected_tests[@]}"
  exit 0
fi

echo "Running feature shard '${shard_name}' with ${#selected_tests[@]} files (processes=${PROCESSES})"
feature_filter="$(IFS='|'; printf '%s' "${feature_class_parts[*]}")"
"${PEST_CMD[@]}" --compact --parallel --processes="${PROCESSES}" --testsuite=Feature --filter="^(${feature_filter})(::|\\b)"
