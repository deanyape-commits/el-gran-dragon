#!/usr/bin/env bash
# Actualiza la web en el servidor con los últimos cambios de GitHub.
# Uso (por SSH):  bash ~/domains/tudominio.com/app/scripts/actualizar.sh
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --retry=30 || true
git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize
php artisan up

echo "Web actualizada."
