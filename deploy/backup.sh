#!/usr/bin/env bash
# Backup de BuProp: base, archivos de storage y .env. Guarda 14 días en ./backups.
set -euo pipefail
umask 077
cd "$(dirname "$0")"

stamp=$(date +%Y%m%d_%H%M%S)
mkdir -p backups
tmp=$(mktemp -d backups/.tmp.XXXXXX)
trap 'rm -rf "$tmp"' EXIT

docker compose exec -T db sh -c 'pg_dump --clean --if-exists -U "$POSTGRES_USER" "$POSTGRES_DB"' | gzip > "$tmp/db.sql.gz"
docker compose exec -T app tar -czf - -C /var/www/html/storage app logs > "$tmp/storage.tar.gz"
cp .env "$tmp/env"

# Recién con todo completo aparece con su nombre final.
mv "$tmp" "backups/$stamp"
trap - EXIT
find backups -mindepth 1 -maxdepth 1 -type d -name '20*' -mtime +14 -exec rm -rf {} +
echo "Backup listo: backups/$stamp"
