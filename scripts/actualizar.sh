#!/usr/bin/env bash
# Actualiza la web en el servidor con los últimos cambios de GitHub.
# Uso (por SSH):  bash ~/elgrandragon/scripts/actualizar.sh
set -euo pipefail

cd "$(dirname "$0")/.."

php artisan down --retry=30 || true
git pull --ff-only
# Hostinger desactiva proc_open: los scripts de Composer se ejecutan aparte con PHP.
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
php artisan package:discover
php artisan migrate --force
php artisan optimize
php artisan up

echo "Web actualizada."
