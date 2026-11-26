#!/bin/sh
# Inicialización de MySQL dentro del contenedor.
# Se ejecuta solo la primera vez (cuando el volumen db_data está vacío).
# Reemplaza el nombre de BD por defecto del SQL con MYSQL_DATABASE para que
# DB_NAME en .env funcione aunque se cambie antes del primer arranque.
set -eu

SQL_TEMPLATE=/docker-entrypoint-initdb.d/01-init.sql.template

if [ ! -f "$SQL_TEMPLATE" ]; then
    echo "No se encontró $SQL_TEMPLATE" >&2
    exit 1
fi

DB="${MYSQL_DATABASE:-edcin_mobile_db}"

sed "s/edcin_mobile_db/${DB}/g" "$SQL_TEMPLATE" \
    | mysql --default-character-set=utf8mb4 -uroot -p"${MYSQL_ROOT_PASSWORD:-rootpass}"
