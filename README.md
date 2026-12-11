# El Gran Dragón — Web y panel de reservas

Laravel 12 · PHP 8.2 · Blade + CSS propio (sin compilación) · Tabler Icons

## Iniciar en local

```bash
php artisan serve
```

- Web: http://127.0.0.1:8000
- Panel: http://127.0.0.1:8000/admin
  - Usuario inicial: `admin@elgrandragon.pe`. La contraseña inicial es la de `ADMIN_PASSWORD` en `.env`
    (si la dejas vacía, `php artisan db:seed` genera una y la muestra en la consola) → **cámbiala en Configuración**

## Reiniciar la base de datos con los datos iniciales

```bash
php artisan migrate:fresh --seed
```

(Borra todas las reservas y reclamos.)

## Pruebas

```bash
php artisan test
```

## Pasar de SQLite a MySQL (XAMPP)

1. Crear la base `el_gran_dragon` (utf8mb4) en phpMyAdmin.
2. En `.env`:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=el_gran_dragon
   DB_USERNAME=root
   DB_PASSWORD=tu_contraseña
   ```
3. `php artisan migrate --seed`

## Correo (Libro de Reclamaciones)

Por defecto `MAIL_MAILER=log`: los correos se escriben en `storage/logs/laravel.log`.
Para enviarlos de verdad, configurar SMTP en `.env` (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).

## Estructura

| Parte | Archivos |
|---|---|
| Rutas | `routes/web.php` |
| Sitio público | `app/Http/Controllers/{Home,Reserva,Reclamo}Controller.php`, `resources/views/{home,layouts/publico,legal/*,reservas/*}` |
| Panel | `app/Http/Controllers/Admin/*`, `resources/views/admin/*`, `resources/views/layouts/admin.blade.php` |
| Modelos | `Reto`, `Reserva`, `Categoria`, `Plato`, `Reclamo`, `Ajuste` (configuración del negocio) |
| Estilos | `public/css/publico.css`, `public/css/admin.css` |
| Comprobantes | `storage/app/private/comprobantes` (privados, solo visibles desde el panel) |

## Publicar (producción) — para que no se trabe con muchos usuarios

Probado con 50, 100 y 150 visitantes simultáneos sin errores. Para mantenerlo así:

1. En el `.env` del servidor: `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_DRIVER=file`, `CACHE_STORE=file`.
2. Activar **OPcache** en el `php.ini` del servidor (`zend_extension=opcache`, `opcache.enable=1`).
3. Después de cada subida de cambios:

   ```bash
   php artisan optimize
   ```

   Guarda la configuración, rutas y vistas ya procesadas. **Es obligatorio en Apache de Windows/XAMPP**:
   sin esto, con muchas visitas a la vez algunas fallan con "No application encryption key".
   Si luego cambias el `.env`, vuelve a ejecutarlo.
4. **No** ejecutes `php artisan optimize` en tu PC de desarrollo (o usa `php artisan optimize:clear` antes de `php artisan test`).

SQLite ya viene configurado en modo WAL con espera de 10 s (`config/database.php`), así que aguanta
muchas reservas guardándose a la vez. Si el negocio crece mucho (cientos de usuarios simultáneos), pasar a MySQL.

### Checklist al publicar en el hosting

1. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://tu-dominio.pe` (el sitemap, el robots.txt y la imagen para compartir usan este dominio).
   - Seguridad: `SESSION_SECURE_COOKIE=true` (la sesión del panel solo viaja por HTTPS), `LOG_LEVEL=warning`
     y un `APP_KEY` propio (`php artisan key:generate`). **Nunca** subas el `.env` al repositorio.
   - Cambia la contraseña del panel en **Configuración** apenas entres por primera vez.
2. Correo (para el aviso de reservas nuevas y el Libro de Reclamaciones): configurar `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`, y poner el correo del negocio en **Panel → Configuración**.
3. Tarea programada (cron) cada minuto para las copias de seguridad diarias:

   ```
   * * * * * cd /ruta/al/proyecto && php artisan schedule:run >> /dev/null 2>&1
   ```

   En Windows: Programador de tareas → `php artisan schedule:run` cada minuto.
4. Si usa Cloudflare o un proxy: `TRUSTED_PROXIES=*` en el `.env`.
5. `php artisan storage:link` y `php artisan optimize`.
6. Registrar `https://tu-dominio.pe/sitemap.xml` en Google Search Console.

### Instalar en Hostinger (hosting compartido)

1. hPanel → **Avanzado → Configuración de PHP**: elegir PHP 8.2 o superior.
2. hPanel → **Avanzado → Acceso SSH**: activar SSH y anotar host, puerto y usuario.
3. Conectarse por SSH y ejecutar (cambia `tudominio.com`):

   ```bash
   cd ~ && git clone https://github.com/deanyape-commits/el-gran-dragon.git elgrandragon
   bash ~/elgrandragon/scripts/instalar-hostinger.sh tudominio.com
   ```

4. Editar `~/elgrandragon/.env` (el script ya pone `APP_URL`, producción y la clave) y completar el correo
   (hPanel → Emails → crear `reservas@tudominio.com`; SMTP: `MAIL_MAILER=smtp`, `MAIL_HOST=smtp.hostinger.com`,
   `MAIL_PORT=465`, `MAIL_SCHEME=smtps`, `MAIL_USERNAME`/`MAIL_FROM_ADDRESS` = el correo, `MAIL_PASSWORD` = su contraseña).
   Luego: `cd ~/elgrandragon && php artisan optimize`.
5. hPanel → **Avanzado → Cron Jobs** (PHP, "Cada hora"): `elgrandragon/artisan schedule:run`.
6. hPanel → **Seguridad → SSL**: activar el certificado gratis y forzar HTTPS.

Para publicar cambios hechos después: `git push` en tu PC y, por SSH, `bash ~/elgrandragon/scripts/actualizar.sh`.

### Copias de seguridad

- Automáticas a las 3:00 a. m. (necesita el cron del paso 3); se guardan las últimas 14 en `storage/app/respaldos`.
- Manual: **Panel → Configuración → Copias de seguridad** o `php artisan respaldo:crear`.
- Incluyen base de datos, comprobantes y fotos (no los videos). Descarga una de vez en cuando y guárdala fuera del servidor.
