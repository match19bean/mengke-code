#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
RUNS="${RUNS:-3}"
PROCESSES="${PROCESSES:-14}"
TIMESTAMP="$(date +%Y%m%d-%H%M%S)"
REPORT_DIR="${ROOT_DIR}/tmp"
REPORT_FILE="${REPORT_DIR}/test-baseline-${TIMESTAMP}.txt"
PTEST_CMD=(bash "${ROOT_DIR}/scripts/ptest-run.sh")
export PROCESSES

mkdir -p "${REPORT_DIR}"

if [[ ! -x "${ROOT_DIR}/scripts/ptest-run.sh" ]]; then
  echo "ERROR: ptest runner not found or not executable: ${ROOT_DIR}/scripts/ptest-run.sh" >&2
  exit 1
fi

cpu_info="$(nproc 2>/dev/null || echo 'unknown')"
mem_info="$(free -h 2>/dev/null | awk '/^Mem:/ {print $2}' || echo 'unknown')"
kernel_info="$(uname -sr 2>/dev/null || echo 'unknown')"

printf "# Test Baseline (%s)\n" "${TIMESTAMP}" | tee "${REPORT_FILE}"
printf -- "- command: bash scripts/ptest-run.sh (Unit -> UnitDb -> Feature -> Light, --parallel --processes=%s)\n" "${PROCESSES}" | tee -a "${REPORT_FILE}"
printf -- "- runs: %s\n" "${RUNS}" | tee -a "${REPORT_FILE}"
printf -- "- env: kernel=%s cpu=%s memory=%s\n\n" "${kernel_info}" "${cpu_info}" "${mem_info}" | tee -a "${REPORT_FILE}"
printf "run\telapsed_s\tpassed\tskipped\tfailed\tstatus\n" | tee -a "${REPORT_FILE}"

all_ok=1
declare -a elapsed_values=()

detect_metric() {
  local text="$1"
  local pattern="$2"
  local values

  if command -v rg >/dev/null 2>&1; then
    values="$(printf '%s\n' "${text}" | rg -o "${pattern}" | awk '{print $1}')"
  else
    values="$(printf '%s\n' "${text}" | grep -Eo "${pattern}" | awk '{print $1}')"
  fi

  if [[ -z "${values}" ]]; then
    echo "0"
  else
    printf '%s\n' "${values}" | awk '{sum += $1} END {print sum + 0}'
  fi
}

for run in $(seq 1 "${RUNS}"); do
  start_ts="$(date +%s.%N 2>/dev/null || date +%s)"
  set +e
  raw_output="$("${PTEST_CMD[@]}" 2>&1)"
  status=$?
  set -e
  end_ts="$(date +%s.%N 2>/dev/null || date +%s)"

  clean_output="$(printf '%s\n' "${raw_output}" | sed -r $'s/\x1B\\[[0-9;]*[A-Za-z]//g')"

  elapsed="$(
    awk -v s="${start_ts}" -v e="${end_ts}" '
      BEGIN {
        if (s ~ /^[0-9]+([.][0-9]+)?$/ && e ~ /^[0-9]+([.][0-9]+)?$/) {
          printf "%.2f", (e - s)
        } else {
          print 0
        }
      }
    '
  )"
  passed="$(detect_metric "${clean_output}" '[0-9]+ passed')"
  skipped="$(detect_metric "${clean_output}" '[0-9]+ skipped')"
  failed="$(detect_metric "${clean_output}" '[0-9]+ failed')"

  if [[ -z "${elapsed}" ]]; then
    elapsed="0"
  fi

  elapsed_values+=("${elapsed}")

  if [[ ${status} -eq 0 ]]; then
    run_status="ok"
  else
    run_status="failed"
    all_ok=0
  fi

  printf "%s\t%s\t%s\t%s\t%s\t%s\n" \
    "${run}" "${elapsed}" "${passed}" "${skipped}" "${failed}" "${run_status}" | tee -a "${REPORT_FILE}"
done

median="$(printf '%s\n' "${elapsed_values[@]}" | sort -n | awk '
  { a[NR] = $1 }
  END {
    if (NR == 0) {
      print 0
    } else if (NR % 2 == 1) {
      print a[(NR + 1) / 2]
    } else {
      print (a[NR / 2] + a[(NR / 2) + 1]) / 2
    }
  }
')"

printf "\nmedian_elapsed_s\t%s\n" "${median}" | tee -a "${REPORT_FILE}"
printf "report\t%s\n" "${REPORT_FILE}" | tee -a "${REPORT_FILE}"

if [[ ${all_ok} -eq 1 ]]; then
  exit 0
fi

exit 1
