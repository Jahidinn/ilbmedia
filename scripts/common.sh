#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "${BASH_SOURCE[0]}")/.."

dc() {
    local overlay=compose.dev.yaml
    if grep -qx 'APP_ENV=production' .env; then
        overlay=compose.prod.yaml
        if [[ -n "$(env_value APP_BIND_IP)" ]]; then
            overlay=compose.tunnel.yaml
        elif [[ "$(env_value COMPOSE_PROJECT_NAME)" == ilbmedia-v2 ]]; then
            echo 'Isi APP_BIND_IP di .env sebelum menjalankan ILB Media V2.' >&2
            return 1
        fi
    fi
    docker compose --env-file .env -f compose.yaml -f "$overlay" "$@"
}

env_value() {
    sed -n "s/^$1=//p" .env | head -n 1
}
