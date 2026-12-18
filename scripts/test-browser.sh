#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

temp_dir=$(mktemp -d)
server=
cleanup() {
    if [[ -n "$server" ]]; then
        kill "$server" 2>/dev/null || true
        for _ in {1..20}; do
            kill -0 "$server" 2>/dev/null || break
            sleep .1
        done
        kill -KILL "$server" 2>/dev/null || true
        wait "$server" 2>/dev/null || true
    fi
    rm -rf -- "$temp_dir"
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

limit() {
    if command -v timeout >/dev/null; then
        timeout --kill-after=5s "$@"
    else
        # macOS ships Perl without GNU timeout. Durations here use seconds or minutes.
        perl -e 'my $t = shift; $t =~ /^(\d+)([sm])$/ or die; alarm($1 * ($2 eq "m" ? 60 : 1)); exec @ARGV or die $!' "$@"
    fi
}
port="${ILB_BROWSER_PORT:-8010}"
[[ "$port" =~ ^[0-9]{4,5}$ && $port -ge 1024 && $port -le 65535 ]] || { echo 'Port uji salah.' >&2; exit 2; }

export APP_ENV=local APP_DEBUG=false APP_LOCALE=id APP_URL="http://127.0.0.1:$port"
export ILB_TEST_URL=$APP_URL
export DB_CONNECTION=sqlite DB_DATABASE="$temp_dir/browser.sqlite" DB_URL=
export APP_CONFIG_CACHE="$temp_dir/config.php" APP_ROUTES_CACHE="$temp_dir/routes.php"
export VIEW_COMPILED_PATH="$temp_dir/views" ILB_PRIVATE_ROOT="$temp_dir/private"
export CACHE_STORE=array MAIL_MAILER=array QUEUE_CONNECTION=sync
export SESSION_DRIVER=file
export ILB_PAYMENT_PROVIDER=midtrans MIDTRANS_MODE=test MIDTRANS_TEST_KEY=browser-fixture MIDTRANS_CHANNELS=QRIS,BCA_VA,BNI_VA,BRI_VA,CIMB_VA,PERMATA_VA,MANDIRI_BILL,GOPAY,SHOPEEPAY
export ILB_BROWSER_ADMIN_EMAIL="browser@example.test"
export APP_KEY ILB_BROWSER_ADMIN_PASSWORD
APP_KEY="$(limit 5s php -r 'echo "base64:".base64_encode(random_bytes(32));')"
ILB_BROWSER_ADMIN_PASSWORD="$(limit 5s php -r 'echo bin2hex(random_bytes(20));')"
[[ "$APP_KEY" =~ ^base64:[A-Za-z0-9+/]{43}=$ ]] || { echo 'Kunci pengujian tidak valid.' >&2; exit 2; }
mkdir -p "$VIEW_COMPILED_PATH" "$ILB_PRIVATE_ROOT"
touch "$DB_DATABASE"
limit 30s php artisan migrate --seed --force
limit 20s php artisan db:seed --class=DemoSeeder --force
limit 20s php tests/Browser/setup.php
(cd public && exec php -S "127.0.0.1:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php) > "$temp_dir/server.log" 2>&1 &
server=$!
for _ in {1..10}; do
    if ! kill -0 "$server" 2>/dev/null; then break; fi
    if curl --noproxy '*' --connect-timeout 1 --max-time 2 -fsS "$APP_URL/up" >/dev/null 2>&1; then
        if limit 10m ./node_modules/.bin/playwright test --output "${ILB_BROWSER_OUTPUT:-test-results/browser}" "$@"; then
            exit 0
        else
            result=$?
            tail -40 "$temp_dir/server.log" >&2
            exit "$result"
        fi
    fi
    sleep 1
done
tail -40 "$temp_dir/server.log" >&2
exit 1
