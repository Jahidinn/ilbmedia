#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
umask 077
dest="${1:-$PWD/backups/$(date -u +%Y%m%dT%H%M%SZ)}"
mkdir -p "$(dirname "$dest")"
mkdir "$dest"
trap 'printf "Backup belum selesai. Periksa %s\n" "$dest" >&2' ERR
dc exec -T mysql sh -ec 'MYSQL_PWD="$MYSQL_PASSWORD" mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF --column-statistics=0 -u "$MYSQL_USER" "$MYSQL_DATABASE"' | gzip -c > "$dest/database.sql.gz"
dc run --rm -T --no-deps --entrypoint tar app -czf - -C /var/www/html/storage/app private public > "$dest/media.tar.gz"
(cd "$dest" && sha256sum database.sql.gz media.tar.gz > SHA256SUMS)
printf '%s\n' "$dest"
