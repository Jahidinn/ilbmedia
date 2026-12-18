#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
[[ $# -eq 2 && "$2" == --confirm-replace ]] || {
    echo 'Gunakan bash scripts/restore.sh DIREKTORI_BACKUP --confirm-replace. Database dan media tujuan akan diganti.' >&2
    exit 1
}
backup=$(realpath "$1")
(cd "$backup" && sha256sum --check SHA256SUMS)
gzip --test "$backup/database.sql.gz"
tar -tzf "$backup/media.tar.gz" >/dev/null
dc stop app
dc up -d --wait mysql redis
dc exec -T mysql sh -ec '
    case "$MYSQL_DATABASE" in *[!a-zA-Z0-9_]*|"") exit 2 ;; esac
    MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysql -uroot -e "DROP DATABASE \`$MYSQL_DATABASE\`; CREATE DATABASE \`$MYSQL_DATABASE\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
'
gzip -dc "$backup/database.sql.gz" | dc exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysql -u "$MYSQL_USER" "$MYSQL_DATABASE"'
dc run --rm -T --no-deps --entrypoint sh app -ec 'cd storage/app; find private public -mindepth 1 -delete; tar -xzf -' < "$backup/media.tar.gz"
dc run --rm -T --no-deps --entrypoint php app artisan up
dc up -d --wait --wait-timeout 240
bash scripts/healthcheck.sh
