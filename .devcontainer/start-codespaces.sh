#!/usr/bin/env bash
set -euo pipefail

if ! php -r '$socket = @fsockopen("127.0.0.1", 8081); if ($socket) { fclose($socket); exit(0); } exit(1);'; then
    nohup php -S 0.0.0.0:8081 -t /workspace /workspace/tests/runtime/router.php \
        >/tmp/koreisha-codespaces-php.log 2>&1 &
fi

for attempt in $(seq 1 30); do
    if php -r '$socket = @fsockopen("127.0.0.1", 8081); if ($socket) { fclose($socket); exit(0); } exit(1);'; then
        exit 0
    fi
    sleep 1
done

cat /tmp/koreisha-codespaces-php.log >&2
exit 1
