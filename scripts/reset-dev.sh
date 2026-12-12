#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
[[ "$(env_value APP_ENV)" == local && "${1:-}" == --confirm-dev-reset ]] || {
    echo 'Reset hanya untuk APP_ENV=local dan membutuhkan --confirm-dev-reset.' >&2
    exit 1
}
dc exec -T app php artisan migrate:fresh --seed --force
