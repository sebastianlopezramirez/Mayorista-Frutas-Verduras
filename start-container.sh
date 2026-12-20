#!/bin/bash
# Spec 003 · Arranque en Railway (reemplaza el de Railpack para Laravel).
# Igual al de Railpack, más los datos iniciales cuando SEED_ON_START=true.
set -e

if [ "$RAILPACK_SKIP_MIGRATIONS" != "true" ]; then
  echo "Migraciones ..."
  php artisan migrate --force
fi

# Datos iniciales (roles, admin, configuración, categorías, zona, productos de ejemplo).
# Solo en el primer despliegue: después se quita la variable SEED_ON_START.
if [ "$SEED_ON_START" = "true" ]; then
  echo "Datos iniciales ..."
  php artisan db:seed --force
fi

php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

echo "Arrancando Laravel ..."
docker-php-entrypoint --config /Caddyfile --adapter caddyfile 2>&1
