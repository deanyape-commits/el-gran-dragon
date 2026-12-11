{{-- Página de error sin base de datos (sirve aunque falle el servidor o la base de datos). Variables: $codigo, $titulo, $texto --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $titulo }} — El Gran Dragón</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('img/favicon-48.png') }}">
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}?v=3.57.0">
    <link rel="stylesheet" href="{{ asset('css/publico.css') }}">
</head>
<body>
<main class="container error-page" style="min-height:100vh">
    <div>
        <img src="{{ asset('img/logo.webp') }}" alt="El Gran Dragón" width="90" height="117" style="margin:0 auto 1rem">
        <div class="codigo-error">{{ $codigo }}</div>
        <h1>{{ $titulo }}</h1>
        <p>{{ $texto }}</p>
        <div class="cta" style="display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap">
            <a href="{{ url('/') }}" class="btn btn-primary"><i class="ti ti-refresh"></i> Intentar de nuevo</a>
            @php
                // El número sale de la configuración; si la base de datos no responde, se usa el predeterminado
                try { $wa = whatsapp_url(); } catch (\Throwable) { $wa = 'https://wa.me/51'.\App\Models\Ajuste::DEFAULTS['whatsapp']; }
            @endphp
            <a href="{{ $wa }}" class="btn btn-ghost" target="_blank" rel="noopener"><i class="ti ti-brand-whatsapp"></i> WhatsApp</a>
        </div>
    </div>
</main>
</body>
</html>
