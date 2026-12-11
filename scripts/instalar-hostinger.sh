#!/usr/bin/env bash
# Instala El Gran Dragón en un hosting compartido de Hostinger (se ejecuta UNA vez, por SSH).
#
# Uso:
#   cd ~ && git clone https://github.com/deanyape-commits/el-gran-dragon.git elgrandragon
#   bash ~/elgrandragon/scripts/instalar-hostinger.sh tudominio.com
#
# El código queda en ~/elgrandragon (fuera de la web) y ~/domains/<dominio>/public_html
# apunta a ~/elgrandragon/public, así nadie puede ver desde internet .env, la base de datos, etc.
set -euo pipefail

DOMINIO="${1:?Indica el dominio, p. ej.: bash instalar-hostinger.sh tudominio.com}"
APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEB_DIR="$HOME/domains/$DOMINIO"

cd "$APP_DIR"

echo "==> PHP: $(php -r 'echo PHP_VERSION;')"
php -r 'exit(version_compare(PHP_VERSION, "8.2.0", ">=") ? 0 : 1);' \
  || { echo "Se necesita PHP 8.2 o superior: cámbialo en hPanel → Avanzado → Configuración de PHP."; exit 1; }

echo "==> Instalando dependencias"
# Hostinger desactiva proc_open: los scripts de Composer se ejecutan aparte con PHP.
composer install --no-dev --optimize-autoloader --no-interaction --no-scripts
php artisan package:discover

if [ ! -f .env ]; then
  echo "==> Creando .env de producción"
  cp .env.example .env
  sed -i \
    -e 's/^APP_NAME=.*/APP_NAME="El Gran Dragón"/' \
    -e 's/^APP_ENV=.*/APP_ENV=production/' \
    -e 's/^APP_DEBUG=.*/APP_DEBUG=false/' \
    -e "s|^APP_URL=.*|APP_URL=https://$DOMINIO|" \
    -e 's/^APP_LOCALE=.*/APP_LOCALE=es/' \
    -e 's/^LOG_LEVEL=.*/LOG_LEVEL=warning/' \
    .env
  grep -q '^SESSION_SECURE_COOKIE=' .env || echo 'SESSION_SECURE_COOKIE=true' >> .env
  php artisan key:generate --force
  chmod 600 .env
fi

echo "==> Base de datos"
mkdir -p database
touch database/database.sqlite
php artisan migrate --force
# Si ADMIN_PASSWORD está vacía, el seeder genera una contraseña: se guarda en un archivo privado.
php artisan db:seed --force | grep -i 'contraseña' | sed 's/.*: //' > "$HOME/clave-inicial-panel.txt" || true
chmod 600 "$HOME/clave-inicial-panel.txt"

echo "==> Enlace de archivos subidos"
ln -sfn "$APP_DIR/storage/app/public" "$APP_DIR/public/storage"

echo "==> Publicando la carpeta public/"
if [ -d "$WEB_DIR/public_html" ] && [ ! -L "$WEB_DIR/public_html" ]; then
  mv "$WEB_DIR/public_html" "$HOME/public_html.original-$DOMINIO"
fi
ln -sfn "$APP_DIR/public" "$WEB_DIR/public_html"

php artisan optimize

echo
echo "Listo. Falta:"
echo "  1. Completar el correo (MAIL_*) en $APP_DIR/.env y ejecutar: php artisan optimize"
echo "  2. Cron en hPanel (cada hora): /usr/bin/php $APP_DIR/artisan schedule:run"
echo "  3. Contraseña inicial del panel: $HOME/clave-inicial-panel.txt (cámbiala y borra el archivo)"
