#!/bin/sh
# Dated backup for macOS/Linux XAMPP installs. Adjust MYSQLDUMP if XAMPP lives elsewhere.
MYSQLDUMP=${MYSQLDUMP:-/Applications/XAMPP/xamppfiles/bin/mysqldump}
OUT="$(dirname "$0")/../backups"; mkdir -p "$OUT"
FILE="$OUT/furniture_inventory_$(date +%Y-%m-%d_%H%M).sql"
"$MYSQLDUMP" -u root --single-transaction --databases furniture_inventory > "$FILE" && echo "Backup saved to $FILE"
