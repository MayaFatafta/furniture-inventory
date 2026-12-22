#!/bin/sh
# Dated backup for macOS/Linux XAMPP installs. Adjust MYSQLDUMP if XAMPP lives elsewhere.
MYSQLDUMP=${MYSQLDUMP:-/Applications/XAMPP/xamppfiles/bin/mysqldump}
# If root has a password, run with FIS_DB_PASS=yourpassword (MariaDB reads it as MYSQL_PWD).
[ -n "${FIS_DB_PASS:-}" ] && export MYSQL_PWD="$FIS_DB_PASS"
OUT="$(dirname "$0")/../backups"; mkdir -p "$OUT"
FILE="$OUT/furniture_inventory_$(date +%Y-%m-%d_%H%M).sql"
"$MYSQLDUMP" -u root --single-transaction --databases furniture_inventory > "$FILE" && echo "Backup saved to $FILE"
