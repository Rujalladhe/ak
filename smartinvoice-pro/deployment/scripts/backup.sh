#!/usr/bin/env bash
# Daily Mongo + storage backup → S3 with 30-day retention.
set -euo pipefail
TS=$(date -u +%Y%m%dT%H%M%SZ)
BACKUP_DIR=/tmp/smartinvoice-backup-$TS
mkdir -p "$BACKUP_DIR"

mongodump --uri="$MONGO_DB_URI" --db="$MONGO_DB_DATABASE" --out="$BACKUP_DIR/mongo"
tar -C /var/www/html -czf "$BACKUP_DIR/storage.tgz" storage/

aws s3 cp --recursive "$BACKUP_DIR" "s3://$BACKUP_BUCKET/$TS/"
aws s3 ls "s3://$BACKUP_BUCKET/" | awk '{print $2}' | head -n -30 | xargs -I{} aws s3 rm --recursive "s3://$BACKUP_BUCKET/{}"
rm -rf "$BACKUP_DIR"
echo "Backup $TS complete."
