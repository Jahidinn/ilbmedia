#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

dc() {
    local overlay=compose.dev.yaml
    if grep -qx 'APP_ENV=production' .env; then overlay=compose.prod.yaml; fi
    docker compose --env-file .env -f compose.yaml -f "$overlay" "$@"
}

env_value() {
    sed -n "s/^$1=//p" .env | head -n 1
}
