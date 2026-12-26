#!/bin/bash
# Respaldo diario a la hora BACKUP_HOUR (America/La_Paz). Guarda en /backups:
#   db-YYYYMMDD-HHMM.sql.gz     volcado consistente de MySQL (--single-transaction)
#   files-YYYYMMDD-HHMM.tar.gz  archivos privados (comprobantes, certificaciones) y públicos
# Borra los respaldos con más de BACKUP_RETENTION_DAYS días.
# IMPORTANTE: copia /backups fuera del servidor (ver docs/DEPLOYMENT.md).
set -euo pipefail

run_backup() {
    local stamp
    stamp="$(date +%Y%m%d-%H%M)"
    echo "[$(date)] Respaldo $stamp iniciado"

    mysqldump --host="$DB_HOST" --user="$DB_USERNAME" --password="$DB_PASSWORD" \
        --single-transaction --quick --routines --triggers --no-tablespaces \
        "$DB_DATABASE" | gzip -9 > "/backups/db-$stamp.sql.gz.tmp"
    mv "/backups/db-$stamp.sql.gz.tmp" "/backups/db-$stamp.sql.gz"

    tar -czf "/backups/files-$stamp.tar.gz.tmp" -C /data storage_private storage_public
    mv "/backups/files-$stamp.tar.gz.tmp" "/backups/files-$stamp.tar.gz"

    find /backups -name 'db-*.sql.gz' -mtime +"${BACKUP_RETENTION_DAYS}" -delete
    find /backups -name 'files-*.tar.gz' -mtime +"${BACKUP_RETENTION_DAYS}" -delete
    echo "[$(date)] Respaldo $stamp terminado"
}

if [ "${1:-}" = "now" ]; then
    run_backup
    exit 0
fi

while true; do
    now=$(date +%s)
    next=$(date -d "today ${BACKUP_HOUR}:00" +%s)
    [ "$now" -ge "$next" ] && next=$(date -d "tomorrow ${BACKUP_HOUR}:00" +%s)
    sleep $((next - now))
    run_backup || echo "[$(date)] ERROR en el respaldo" >&2
done
