#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
PROCESSES="${PROCESSES:-14}"
BASE_REF="${BASE_REF:-HEAD}"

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

cd "${ROOT_DIR}"

mapfile -t changed_files < <(
  {
    git diff --name-only --diff-filter=ACMR "${BASE_REF}"
    git diff --name-only --cached --diff-filter=ACMR
  } | sed '/^$/d' | sort -u
)

if [[ ${#changed_files[@]} -eq 0 ]]; then
  echo "No changed files detected. Fallback to ptest-fast."
  exec bash "${ROOT_DIR}/scripts/ptest-fast.sh"
fi

declare -A selected=()

for changed in "${changed_files[@]}"; do
  if [[ "${changed}" == *"/__tmp_"* ]]; then
    continue
  fi

  if [[ "${changed}" == tests/*Test.php ]]; then
    selected["${changed}"]=1
    continue
  fi

  base_name="$(basename "${changed}")"
  class_name="${base_name%.php}"

  if [[ -z "${class_name}" || "${class_name}" == "${base_name}" ]]; then
    continue
  fi

  while IFS= read -r matched; do
    [[ -n "${matched}" ]] && selected["${matched}"]=1
  done < <(find tests -type f -name "${class_name}*Test.php" -not -path '*/__tmp_*/*' | sort)
done

if [[ ${#selected[@]} -eq 0 ]]; then
  echo "No mapped tests from changed files. Fallback to ptest-fast."
  exec bash "${ROOT_DIR}/scripts/ptest-fast.sh"
fi

mapfile -t test_targets < <(printf '%s\n' "${!selected[@]}" | sort)

echo "Running ${#test_targets[@]} mapped tests (processes=${PROCESSES})"

overall_status=0
for rel_path in "${test_targets[@]}"; do
  echo " - ${rel_path}"
  if ! "${PEST_CMD[@]}" --compact --parallel --processes="${PROCESSES}" "${rel_path}"; then
    overall_status=1
  fi
done

exit "${overall_status}"
