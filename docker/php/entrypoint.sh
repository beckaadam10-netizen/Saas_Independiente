#!/bin/sh
# Arranque de los contenedores PHP (app, cola y programador).
set -e

# Espera a que MySQL acepte conexiones (máx. ~60 s).
i=0
until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";port=".(getenv("DB_PORT") ?: 3306), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }' 2>/dev/null; do
    i=$((i + 1))
    if [ "$i" -ge 30 ]; then
        echo "MySQL no responde; se aborta el arranque." >&2
        exit 1
    fi
    sleep 2
done

# Solo el contenedor principal migra (RUN_MIGRATIONS=true); cola y programador no.
if [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    php artisan migrate --force --no-interaction
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

exec "$@"
