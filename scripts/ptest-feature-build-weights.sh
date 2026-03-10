#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
JUNIT_FILE="${1:-${ROOT_DIR}/tmp/ptest-feature-junit.xml}"
OUTPUT_FILE="${2:-${ROOT_DIR}/tmp/ptest-feature-durations.tsv}"

if [[ ! -f "${JUNIT_FILE}" ]]; then
  echo "ERROR: junit file not found: ${JUNIT_FILE}" >&2
  echo "Usage: $(basename "$0") [junit_file] [output_file]" >&2
  exit 1
fi

mkdir -p "$(dirname "${OUTPUT_FILE}")"

awk -F'"' '
  /<testcase / {
    filePath = ""
    classname = ""
    time = ""

    for (i = 1; i <= NF; i++) {
      if (index($i, "file=") > 0) {
        filePath = $(i + 1)
      }
      if (index($i, "classname=") > 0) {
        classname = $(i + 1)
      }
      if (index($i, "time=") > 0) {
        time = $(i + 1)
      }
    }

    if (filePath ~ /^tests\/Feature\/.+\.php(::.*)?$/) {
      split(filePath, fileParts, "::")
      path = fileParts[1]
      duration[path] += time + 0
      next
    }

    if (classname ~ /^Tests\\Feature\\/ || classname ~ /^Tests\.Feature\./) {
      gsub(/\\/, "/", classname)
      gsub(/\./, "/", classname)
      path = "tests/" substr(classname, 7) ".php"
      duration[path] += time + 0
    }
  }
  END {
    for (path in duration) {
      printf "%s\t%.6f\n", path, duration[path]
    }
  }
' "${JUNIT_FILE}" | sort -t $'\t' -k2,2nr -k1,1 > "${OUTPUT_FILE}"

echo "Feature weight file generated: ${OUTPUT_FILE}"
echo "Source junit: ${JUNIT_FILE}"
