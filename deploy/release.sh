#!/usr/bin/env bash
# Despliega una versión de BuProp en el VPS. Lo ejecuta el workflow deploy-prod.yml:
#   release.sh <imagen:tag> <usuario-ghcr>     (el token de GHCR llega por stdin)
set -euo pipefail
cd "$(dirname "$0")"

image=$1
user=$2
repo=${image%:*}
read -r token

# Credenciales en una carpeta temporal propia: el ~/.docker de este usuario tiene
# el login con el que se actualizan los otros proyectos del VPS y no se toca.
auth=$(mktemp -d)
trap 'rm -rf "$auth"' EXIT
printf '%s' "$token" | docker --config "$auth" login ghcr.io -u "$user" --password-stdin > /dev/null
docker --config "$auth" pull "$image"

# Si ya está corriendo, backup antes de que la versión nueva migre la base.
if [ -n "$(docker compose ps -q --status running app)" ]; then
    bash ./backup.sh
fi

docker tag "$image" "$repo:prod"
docker compose up -d --wait --wait-timeout 180

# Conserva las 5 últimas versiones de BuProp para poder volver atrás.
docker image ls "$repo" --format '{{.Tag}}' | { grep '^sha-' || true; } | tail -n +6 \
    | while read -r tag; do docker image rm "$repo:$tag" || true; done

docker compose ps
