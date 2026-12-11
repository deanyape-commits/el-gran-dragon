#!/usr/bin/env bash
# Actualiza la web en el servidor con los últimos cambios de GitHub.
# Uso (por SSH):  bash ~/elgrandragon/scripts/actualizar.sh
set -euo pipefail

# Todo va dentro de main() para que bash lea el script completo antes de ejecutarlo:
# así un "git pull" que cambie este mismo archivo no lo rompe a mitad de camino.
main() {
  cd "$(dirname "$0")/.."

  php artisan down --retry=30 || true
  trap 'php artisan up' EXIT   # la web vuelve a estar en línea aunque algo falle

  git pull --ff-only
  # Hostinger desactiva proc_open: los scripts de Composer se ejecutan aparte con PHP.
  composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
  php artisan package:discover
  php artisan migrate --force
  php artisan optimize

  echo "Web actualizada."
}

main "$@"
