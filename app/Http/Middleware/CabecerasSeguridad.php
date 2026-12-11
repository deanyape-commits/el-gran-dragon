<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cabeceras de seguridad estándar en todas las respuestas:
 * - Impide que otra web muestre la nuestra dentro de un marco (clickjacking).
 * - Impide que el navegador "adivine" el tipo de un archivo (p. ej. un comprobante subido).
 * - No envía la dirección completa de nuestras páginas a otros sitios.
 * - Bloquea el acceso a cámara, micrófono, etc. que la web no usa.
 * - En HTTPS, obliga al navegador a usar siempre la conexión segura.
 * - Las páginas del panel no se guardan en la caché del navegador (datos personales).
 */
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
