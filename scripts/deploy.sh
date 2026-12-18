#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
[[ -s .env && -n "$(env_value APP_KEY)" ]] || { echo 'Selesaikan setup dahulu.' >&2; exit 1; }
dc config -q
dc build app
dc exec -T app php artisan horizon:pause
dc exec -T app php artisan down --retry=60
dc stop app
if ! bash scripts/backup.sh; then
    dc start app
    dc exec -T app php artisan up
    exit 1
fi
dc run --rm -T --no-deps --entrypoint php app artisan migrate --force
dc up -d --no-deps --force-recreate app
dc exec -T app php artisan up
dc up -d --wait --wait-timeout 240
bash scripts/healthcheck.sh
