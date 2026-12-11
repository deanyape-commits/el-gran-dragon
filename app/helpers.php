<?php

use App\Models\Ajuste;

if (! function_exists('soles')) {
    /** Formatea un monto como "S/ 1,000" (o con decimales si los tiene). */
    function soles($monto): string
    {
        $monto = (float) $monto;
        $decimales = floor($monto) == $monto ? 0 : 2;

        return 'S/ '.number_format($monto, $decimales, '.', ',');
    }
}

if (! function_exists('precio_carta')) {
    /** Precio con el formato de la carta impresa: "S/. 16.⁰⁰" (céntimos en superíndice). */
    function precio_carta($monto): \Illuminate\Support\HtmlString
    {
        [$entero, $decimales] = explode('.', number_format((float) $monto, 2, '.', ','));

        return new \Illuminate\Support\HtmlString(
            '<span class="pc"><small>S/.</small> '.$entero.'<sup>.'.$decimales.'</sup></span>'
        );
    }
}

if (! function_exists('hora_ampm')) {
    /** "14:00" => "2:00 PM" */
    function hora_ampm(?string $hora): string
    {
        if (! $hora) {
            return '';
        }

        return \Carbon\Carbon::createFromFormat('H:i', $hora)->format('g:i A');
    }
}

if (! function_exists('ajuste')) {
    /** Lee un valor de configuración del negocio (tabla ajustes). */
    function ajuste(string $clave, $default = null)
    {
        return Ajuste::valor($clave, $default);
    }
}

if (! function_exists('whatsapp_url')) {
    /** Enlace wa.me a un número peruano con un mensaje opcional. */
    function whatsapp_url(?string $numero = null, ?string $mensaje = null): string
    {
        $numero = preg_replace('/\D/', '', $numero ?? ajuste('whatsapp', '969866679'));
        if (strlen($numero) === 9) {
            $numero = '51'.$numero;
        }

        return 'https://wa.me/'.$numero.($mensaje ? '?text='.rawurlencode($mensaje) : '');
    }
}

if (! function_exists('dias_semana')) {
    /** Nombres de los días según Carbon::dayOfWeek (0 = domingo). */
    function dias_semana(bool $cortos = false): array
    {
        return $cortos
            ? [1 => 'Lun', 2 => 'Mar', 3 => 'Mié', 4 => 'Jue', 5 => 'Vie', 6 => 'Sáb', 0 => 'Dom']
            : [1 => 'lunes', 2 => 'martes', 3 => 'miércoles', 4 => 'jueves', 5 => 'viernes', 6 => 'sábado', 0 => 'domingo'];
    }
}

if (! function_exists('enlace_publico')) {
    /**
     * Enlace completo con el dominio público (APP_URL) para mensajes de WhatsApp y correos.
     * No depende de cómo entró el admin al panel (localhost, IP, etc.): el cliente siempre recibe un enlace que puede abrir.
     */
    function enlace_publico(string $ruta, mixed $parametros = []): string
    {
        return rtrim((string) config('app.url'), '/').route($ruta, $parametros, false);
    }
}
