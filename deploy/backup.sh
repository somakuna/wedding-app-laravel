#!/usr/bin/env bash
# Dnevni backup baze i učitanih fotografija. Čuva zadnjih 30 dana.
# Pristupni podaci za bazu čitaju se iz ~/.my.cnf (vidi README), ne iz naredbe.
set -euo pipefail

APP_DIR="${APP_DIR:-/var/www/pozivnica}"
BACKUP_DIR="${BACKUP_DIR:-/var/backups/pozivnica}"
DB_NAME="${DB_NAME:-lara_antonio}"
KEEP_DAYS="${KEEP_DAYS:-30}"

umask 077
mkdir -p "$BACKUP_DIR"
stamp="$(date +%Y-%m-%d_%H%M%S)"

mysqldump --single-transaction --quick --no-tablespaces --default-character-set=utf8mb4 "$DB_NAME" \
    | gzip > "$BACKUP_DIR/.baza-$stamp.tmp"
mv "$BACKUP_DIR/.baza-$stamp.tmp" "$BACKUP_DIR/baza-$stamp.sql.gz"

tar -czf "$BACKUP_DIR/slike-$stamp.tar.gz" -C "$APP_DIR/storage/app" public

find "$BACKUP_DIR" -maxdepth 1 -type f \( -name 'baza-*.sql.gz' -o -name 'slike-*.tar.gz' -o -name '.baza-*.tmp' \) \
    -mtime +"$KEEP_DAYS" -delete

echo "Backup spremljen: $BACKUP_DIR (oznaka $stamp)"
