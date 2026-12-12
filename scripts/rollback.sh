#!/usr/bin/env bash
source "$(dirname "$0")/common.sh"
[[ $# -eq 3 && "$3" == --confirm-replace ]] || {
    echo 'Gunakan bash scripts/rollback.sh TAG_IMAGE_LAMA DIREKTORI_BACKUP --confirm-replace.' >&2
    exit 1
}
export APP_IMAGE_TAG=$1
docker image inspect "ilbmedia-app:$APP_IMAGE_TAG" >/dev/null
exec bash scripts/restore.sh "$2" --confirm-replace
