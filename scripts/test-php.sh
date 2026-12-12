#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
command -v timeout >/dev/null || { echo 'Jalankan pengujian dengan GNU coreutils timeout.' >&2; exit 2; }
if [[ "${DB_CONNECTION:-sqlite}" == mysql && "${DB_DATABASE:-}" != *_test ]]; then
    echo 'Pengujian MySQL membutuhkan database khusus dengan nama berakhiran _test.' >&2
    exit 2
fi
export APP_ENV=testing
export APP_KEY="${APP_KEY:-$(timeout --kill-after=2s 5s php -r 'echo "base64:".base64_encode(random_bytes(32));')}"
exec timeout --kill-after=10s 4m php vendor/bin/phpunit "$@"
