#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
[[ -s .env && -n "$(env_value APP_KEY)" ]] || { echo 'Selesaikan setup dahulu.' >&2; exit 1; }
dc config -q
dc build app
dc stop queue scheduler
dc exec -T app php artisan down --retry=60
bash scripts/backup.sh
dc run --rm -T --no-deps app php artisan migrate --force
dc up -d --force-recreate app queue scheduler
dc exec -T app php artisan up
dc up -d --wait --wait-timeout 240
bash scripts/healthcheck.sh
