#!/usr/bin/env bash
# Apply (or remove) the dev test data in the birthday dev sites, from the host via the DB ports.
#
# Usage: dev/fixture.sh [-c] [5|6 ...]
#   no version   both sites (J5, J6)
#   -c           only remove the test data (cleanup.sql)
# Without -c it runs cleanup.sql first, so it can be repeated (birthdays are relative to today).
set -euo pipefail

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
CLEAN_ONLY=0
while getopts c opt; do
    case $opt in
        c) CLEAN_ONLY=1 ;;
        *) exit 2 ;;
    esac
done
shift $((OPTIND - 1))
VERSIONS=("${@:-5 6}")
# shellcheck disable=SC2206
VERSIONS=(${VERSIONS[*]})

for v in "${VERSIONS[@]}"; do
    case $v in
        5) port=43311 ;;
        6) port=43321 ;;
        *) echo "Unknown Joomla version $v" >&2; exit 2 ;;
    esac
    db=(mariadb -h127.0.0.1 -P"$port" -ujdev -pjdevpw jdevdb)
    # Community Builder part only where CB is installed
    has_cb=$("${db[@]}" -N -e "SHOW TABLES LIKE 'jos_comprofiler'")
    "${db[@]}" < "$HERE/cleanup.sql"
    [[ -n $has_cb ]] && "${db[@]}" < "$HERE/cleanup-cb.sql"
    if [[ $CLEAN_ONLY == 0 ]]; then
        "${db[@]}" < "$HERE/fixture.sql"
        [[ -n $has_cb ]] && "${db[@]}" < "$HERE/fixture-cb.sql"
        echo "J$v: test data applied${has_cb:+ (with Community Builder)}"
    else
        echo "J$v: test data removed"
    fi
done
