<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script>document.documentElement.classList.add('js')</script>
    <title>@yield('titulo', 'El Gran Dragón — Retos extremos de comida')</title>
    <meta name="description" content="@yield('descripcion', 'Retos extremos de comida en El Gran Dragón. Termina el plato a tiempo y gana hasta S/ 2,000. Reserva tu reto online.')">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="El Gran Dragón">
    <meta property="og:locale" content="es_PE">
    <meta property="og:title" content="@yield('titulo', 'El Gran Dragón — Retos extremos de comida')">
    <meta property="og:description" content="@yield('descripcion', '¿Tienes lo que se necesita para vencer al Dragón? Gana hasta S/ 2,000.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('img/og-portada.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="El Gran Dragón: ¿puedes vencer al Dragón? Retos extremos de comida con premio">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="theme-color" content="#0e0c0b">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('img/favicon-48.png') }}">
    <link rel="preload" href="{{ asset('fonts/poppins-400-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}?v=3.57.0">
    <link rel="apple-touch-icon" href="{{ asset('img/apple-touch-icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/publico.css') }}?v={{ filemtime(public_path('css/publico.css')) }}">
    <script type="application/ld+json">
        {!! json_encode(array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Restaurant',
            'name' => 'El Gran Dragón',
            'url' => route('home'),
            'image' => asset('img/og-portada.jpg'),
            'logo' => asset('img/logo.png'),
            'hasMenu' => route('home').'#carta',
            'telephone' => '+51'.$ajustes['whatsapp'],
            'servesCuisine' => ['Comida rápida', 'Peruana'],
            'priceRange' => 'S/',
            'address' => $ajustes['direccion'] ? ['@type' => 'PostalAddress', 'streetAddress' => $ajustes['direccion'], 'addressCountry' => 'PE'] : null,
            'hasMap' => $ajustes['maps_url'] ?: null,
            'sameAs' => $redesSociales->pluck('url')->values()->all() ?: null,
        ]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
    @stack('head')
</head>
<body>
<a href="#contenido" class="skip-link">Saltar al contenido</a>
<div id="progreso" aria-hidden="true"></div>

<div class="topbar-redes">
    <div class="container">
        <span class="topbar-texto">Síguenos</span>
        @foreach ($redesSociales as $red)
            <a href="{{ $red->url }}" target="_blank" rel="noopener" style="--color-red:{{ $red->color }}" aria-label="{{ $red->nombre }}" title="{{ $red->nombre }}"><i class="ti ti-{{ $red->icono }}"></i></a>
        @endforeach
        <a href="{{ whatsapp_url(null, 'Hola, quiero información sobre El Gran Dragón') }}" target="_blank" rel="noopener" style="--color-red:#25d366" aria-label="WhatsApp" title="WhatsApp"><i class="ti ti-brand-whatsapp"></i></a>
    </div>
</div>

<nav>
    <div class="container">
        <a href="{{ route('home') }}" class="brand" aria-label="El Gran Dragón, inicio">
            <img src="{{ asset('img/logo-nav.webp') }}" alt="" width="38" height="50">
            <div><small>El Gran</small><strong>Dragón</strong></div>
        </a>
        <div class="nav-links" id="nav-links">
            <a href="{{ route('home') }}#carta">Carta</a>
            <a href="{{ route('home') }}#retos">Retos</a>
            <a href="{{ route('home') }}#salon">Salón de la Fama</a>
            <a href="{{ route('home') }}#faq">Preguntas</a>
        </div>
        <a href="{{ route('reservas.create') }}" class="btn btn-primary nav-cta"><i class="ti ti-flame"></i> Reservar reto</a>
        <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-controls="nav-links" aria-expanded="false"><i class="ti ti-menu-2"></i></button>
    </div>
</nav>

<main id="contenido">
    @yield('contenido')
</main>

<footer>
    <div class="container footer-grid">
        <div>
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('img/logo-nav.webp') }}" alt="" width="38" height="50" loading="lazy">
                <div><small>El Gran</small><strong>Dragón</strong></div>
            </a>
            <p class="footer-desc">Retos extremos de comida y lo mejor de la comida rápida. ¿Te atreves a vencer al Dragón?</p>
            <div class="socials">
                @foreach ($redesSociales as $red)
                    <a href="{{ $red->url }}" target="_blank" rel="noopener" aria-label="{{ $red->nombre }}" title="{{ $red->nombre }}"><i class="ti ti-{{ $red->icono }}"></i></a>
                @endforeach
                <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="ti ti-brand-whatsapp"></i></a>
            </div>
        </div>
        <div>
            <h6>Navegación</h6>
            <a href="{{ route('home') }}#retos">Retos</a>
            <a href="{{ route('home') }}#salon">Salón de la Fama</a>
            <a href="{{ route('reservas.create') }}">Reservar</a>
            <a href="{{ route('home') }}#carta">Carta</a>
            <a href="{{ route('home') }}#ubicacion">Ubicación</a>
        </div>
        <div>
            <h6>Legal</h6>
            <a href="{{ route('bases') }}">Bases y condiciones de los retos</a>
            <a href="{{ route('privacidad') }}">Política de privacidad</a>
            <a href="{{ route('reclamos.create') }}">Libro de Reclamaciones</a>
        </div>
        <div>
            <a href="{{ route('reclamos.create') }}" class="libro-badge">
                <i class="ti ti-book-2"></i>
                <span><b>Libro de Reclamaciones</b><small>Conforme al Código de Protección y Defensa del Consumidor</small></span>
            </a>
        </div>
    </div>
</footer>

<a href="{{ whatsapp_url(null, 'Hola, quiero información sobre los retos de El Gran Dragón') }}" class="wa-float" target="_blank" rel="noopener" aria-label="Escríbenos por WhatsApp" title="Escríbenos por WhatsApp">
    <img src="{{ asset('img/whatsapp-logo.jpg') }}" alt="" width="60" height="60">
</a>
<button type="button" id="arriba" class="arriba" aria-label="Volver arriba"><i class="ti ti-arrow-up"></i></button>
@if (request()->routeIs('home'))
    <div class="cta-movil"><a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="ti ti-flame"></i> Reservar mi reto</a></div>
@endif
<div id="toast" class="toast" role="status" aria-live="polite"></div>

<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
@stack('scripts')
</body>
</html>
