#!/usr/bin/env bash
# expect-status.sh <base url> <path>=<status>...
# Waits for the server to come up, then checks each path.
set -euo pipefail

base="$1"
shift

for _ in $(seq 60); do
    curl -sf -o /dev/null "$base/up" && break
    sleep 1
done

failed=0
for check in "$@"; do
    path="${check%=*}"
    expected="${check##*=}"
    actual="$(curl -s -o /dev/null -w '%{http_code}' "$base$path" || true)"
    echo "$path: $actual (expected $expected)"
    [ "$actual" = "$expected" ] || failed=1
done

exit "$failed"
