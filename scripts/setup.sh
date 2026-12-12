#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
command -v docker >/dev/null || { echo 'Docker dan Docker Compose v2 dibutuhkan.' >&2; exit 1; }
docker compose version >/dev/null
command -v openssl >/dev/null || { echo 'OpenSSL dibutuhkan untuk membuat secret.' >&2; exit 1; }
umask 077
if [[ ! -f .env ]]; then
    cp .env.docker.example .env
fi
[[ "$(env_value DB_HOST)" == mysql && "$(env_value REDIS_HOST)" == redis ]] || {
    echo 'Gunakan .env.docker.example atau .env.production.example untuk Docker.' >&2
    exit 1
}
fill_secret() {
    local key=$1 value=$2
    if [[ -z "$(env_value "$key")" ]]; then
        sed -i.bak "s|^$key=$|$key=$value|" .env
        rm -f .env.bak
    fi
}
for key in DB_PASSWORD MYSQL_ROOT_PASSWORD REDIS_PASSWORD; do
    fill_secret "$key" "$(openssl rand -hex 24)"
done
fill_secret APP_KEY "base64:$(openssl rand -base64 32)"
dc config -q
dc build app
dc up -d --wait --wait-timeout 180 mysql redis
dc run --rm --no-deps app php artisan migrate --force --seed
dc up -d --wait --wait-timeout 240
dc exec app php artisan ilb:admin:create --if-none
dc exec queue php artisan horizon:status
dc exec scheduler php artisan schedule:list
bash scripts/healthcheck.sh
printf 'Aplikasi tersedia di %s\n' "$(env_value APP_URL)"
