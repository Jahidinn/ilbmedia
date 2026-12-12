#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
dc exec -T app curl -fsS http://127.0.0.1:8080/up >/dev/null
dc exec -T app php artisan migrate:status --no-ansi >/dev/null
dc exec -T queue php artisan horizon:status
dc exec -T scheduler healthcheck-schedule
