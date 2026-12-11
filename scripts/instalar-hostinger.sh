#!/usr/bin/env bash
# Instala El Gran Dragón en un hosting compartido de Hostinger (se ejecuta UNA vez, por SSH).
#
# Uso (desde la carpeta de tu dominio, p. ej. ~/domains/tudominio.com):
#   git clone https://github.com/deanyape-commits/el-gran-dragon.git app
#   bash app/scripts/instalar-hostinger.sh
#
# Deja la web en ./app y hace que ./public_html apunte a ./app/public,
# así nadie puede ver desde internet los archivos internos (.env, base de datos, etc.).
set -euo pipefail

DOMINIO_DIR="$(pwd)"
APP_DIR="$DOMINIO_DIR/app"

cd "$APP_DIR"

echo "==> PHP: $(php -r 'echo PHP_VERSION;')"
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' \
  || { echo "Se necesita PHP 8.2 o superior: cámbialo en hPanel → Avanzado → Configuración de PHP."; exit 1; }

echo "==> Instalando dependencias"
composer install --no-dev --optimize-autoloader --no-interaction

if [ ! -f .env ]; then
  echo "==> Creando .env de producción"
  cp .env.example .env
  sed -i \
    -e 's/^APP_ENV=.*/APP_ENV=production/' \
    -e 's/^APP_DEBUG=.*/APP_DEBUG=false/' \
    -e 's/^LOG_LEVEL=.*/LOG_LEVEL=warning/' \
    .env
  grep -q '^SESSION_SECURE_COOKIE=' .env || echo 'SESSION_SECURE_COOKIE=true' >> .env
  php artisan key:generate --force
  echo
  echo "   IMPORTANTE: edita app/.env y completa APP_URL, el correo (MAIL_*) y ADMIN_PASSWORD."
  echo
fi

echo "==> Base de datos"
mkdir -p database
touch database/database.sqlite
php artisan migrate --force --seed

echo "==> Enlace de archivos subidos"
php artisan storage:link || true

echo "==> Publicando la carpeta public/"
if [ -d "$DOMINIO_DIR/public_html" ] && [ ! -L "$DOMINIO_DIR/public_html" ]; then
  mv "$DOMINIO_DIR/public_html" "$DOMINIO_DIR/public_html.original-$(date +%Y%m%d%H%M%S)"
fi
ln -sfn "$APP_DIR/public" "$DOMINIO_DIR/public_html"

php artisan optimize

echo
echo "Listo. Falta:"
echo "  1. Completar app/.env (APP_URL, MAIL_*) y luego ejecutar: cd app && php artisan optimize"
echo "  2. Crear el cron en hPanel (cada minuto): cd $APP_DIR && php artisan schedule:run"
