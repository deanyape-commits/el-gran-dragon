<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('titulo', 'Panel') — El Gran Dragón</title>
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('img/favicon-48.png') }}">
    <link rel="preload" href="{{ asset('fonts/poppins-400-latin.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('fonts/fonts.css') }}?v=1">
    <link rel="stylesheet" href="{{ asset('vendor/tabler/tabler-icons.min.css') }}?v=3.57.0">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
</head>
<body>

<div class="mobile-bar">
    <b>El Gran Dragón</b>
    <button type="button" onclick="document.getElementById('sidebar').classList.toggle('open')" aria-label="Menú"><i class="ti ti-menu-2"></i></button>
</div>

<div class="app">
    <aside id="sidebar">
        <div class="brand"><img src="{{ asset('img/logo-nav.webp') }}" alt=""><div><b>El Gran Dragón</b><small>Panel de administración</small></div></div>

        <div class="menu-title">General</div>
        <a href="{{ route('admin.dashboard') }}" @class(['active' => request()->routeIs('admin.dashboard')])><i class="ti ti-layout-dashboard"></i> Resumen</a>
        <a href="{{ route('admin.reservas.index') }}" @class(['active' => request()->routeIs('admin.reservas.*')])>
            <i class="ti ti-calendar-event"></i> Reservas
            <span class="count" id="contador-reservas" @if (! $menuContadores['reservas']) hidden @endif>{{ $menuContadores['reservas'] }}</span>
        </a>

        <div class="menu-title">Contenido</div>
        <a href="{{ route('admin.destacados.index') }}" @class(['active' => request()->routeIs('admin.destacados.*')])><i class="ti ti-photo-star"></i> Portada</a>
        <a href="{{ route('admin.retos.index') }}" @class(['active' => request()->routeIs('admin.retos.*')])><i class="ti ti-flame"></i> Retos</a>
        <a href="{{ route('admin.salon.index') }}" @class(['active' => request()->routeIs('admin.salon.*')])><i class="ti ti-trophy"></i> Salón de la Fama</a>
        <a href="{{ route('admin.videos.index') }}" @class(['active' => request()->routeIs('admin.videos.*')])><i class="ti ti-movie"></i> Videos ganadores</a>
        <a href="{{ route('admin.platos.index') }}" @class(['active' => request()->routeIs('admin.platos.*')])><i class="ti ti-tools-kitchen-2"></i> Carta</a>

        <div class="menu-title">Atención</div>
        <a href="{{ route('admin.reclamos.index') }}" @class(['active' => request()->routeIs('admin.reclamos.*')])>
            <i class="ti ti-book-2"></i> Reclamos
            @if ($menuContadores['reclamos'])<span class="count">{{ $menuContadores['reclamos'] }}</span>@endif
        </a>

        <div class="menu-title">Negocio</div>
        <a href="{{ route('admin.locales.index') }}" @class(['active' => request()->routeIs('admin.locales.*')])><i class="ti ti-building-store"></i> Locales</a>
        <a href="{{ route('admin.redes.index') }}" @class(['active' => request()->routeIs('admin.redes.*')])><i class="ti ti-share"></i> Redes sociales</a>

        <div class="menu-title">Sistema</div>
        <a href="{{ route('admin.configuracion') }}" @class(['active' => request()->routeIs('admin.configuracion*')])><i class="ti ti-settings"></i> Configuración</a>
        <a href="{{ route('home') }}" target="_blank"><i class="ti ti-external-link"></i> Ver sitio web</a>

        <div class="user">
            <div class="av">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
            <div>{{ auth()->user()->name }}<small>Administrador</small></div>
            <form method="POST" action="{{ route('admin.logout') }}" style="margin-left:auto">
                @csrf
                <button class="switch-btn" title="Cerrar sesión" style="color:var(--side-text);font-size:1.2rem"><i class="ti ti-logout"></i></button>
            </form>
        </div>
    </aside>

    <main>
        @if (session('ok'))
            <div class="alert alert-ok"><i class="ti ti-circle-check"></i><div>{{ session('ok') }}</div>
                @if (session('whatsapp'))
                    <a href="{{ session('whatsapp') }}" target="_blank" rel="noopener" class="btn btn-ok btn-sm"><i class="ti ti-brand-whatsapp"></i> {{ session('whatsapp_abierto') ? '¿No se abrió WhatsApp? Enviar mensaje' : 'Avisar al cliente por WhatsApp' }}</a>
                @endif
            </div>
        @endif
        @if (session('error'))
            <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ session('error') }}</div></div>
        @endif

        @yield('contenido')
    </main>
</div>

<div id="avisos" aria-live="polite"></div>

<script>
// Novedades en vivo: pagos del saldo enviados desde la web y reservas nuevas (sin recargar la página)
(() => {
    const url = @json(route('admin.novedades'));
    const recargable = @json(request()->routeIs('admin.reservas.index', 'admin.reservas.show', 'admin.dashboard'));
    const contador = document.getElementById('contador-reservas');
    const avisos = document.getElementById('avisos');
    const tituloBase = document.title;
    let version = null;
    let conocidos = JSON.parse(sessionStorage.getItem('novedades') || 'null');

    const sonar = () => {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            [0, .18].forEach((t, i) => {
                const o = ctx.createOscillator(), g = ctx.createGain();
                o.frequency.value = i ? 1046 : 784; o.connect(g); g.connect(ctx.destination);
                g.gain.setValueAtTime(.25, ctx.currentTime + t); g.gain.exponentialRampToValueAtTime(.001, ctx.currentTime + t + .35);
                o.start(ctx.currentTime + t); o.stop(ctx.currentTime + t + .4);
            });
        } catch (e) {}
    };

    // Los avisos se guardan unos segundos para que sigan visibles si la pantalla se recarga sola
    const guardados = () => JSON.parse(sessionStorage.getItem('avisos') || '[]').filter(i => Date.now() - i.ts < 15000);
    const avisar = (item, guardar = true) => {
        if (guardar) sessionStorage.setItem('avisos', JSON.stringify([...guardados(), { ...item, ts: Date.now() }]));
        const a = document.createElement('a');
        a.href = item.url;
        a.className = 'aviso aviso-' + item.tipo;
        a.innerHTML = `<i class="ti ti-${item.tipo === 'saldo' ? 'cash' : 'calendar-plus'}"></i><div><b>${item.tipo === 'saldo' ? 'Pago del saldo recibido' : 'Reserva nueva'}</b><span></span><small>Toca para revisar</small></div>`;
        a.querySelector('span').textContent = item.texto;
        avisos.prepend(a);
        const resta = 15000 - (Date.now() - (item.ts || Date.now()));
        setTimeout(() => a.classList.add('saliendo'), Math.max(resta, 3000));
        setTimeout(() => a.remove(), Math.max(resta, 3000) + 600);
    };

    const ocupado = () => {
        const el = document.activeElement;
        return el && (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && el.type !== 'radio' && el.value)) ;
    };

    const revisar = async () => {
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (!r.ok) return;
            const d = await r.json();

            contador.textContent = d.reservas;
            contador.hidden = !d.reservas;
            document.title = d.saldos ? `(${d.saldos}) Pago por verificar · ${tituloBase}` : tituloBase;

            const claves = d.items.map(i => i.clave);
            if (conocidos !== null) {
                const nuevos = d.items.filter(i => !conocidos.includes(i.clave));
                if (nuevos.length) { nuevos.forEach(i => avisar(i)); sonar(); }
            }
            conocidos = claves;
            sessionStorage.setItem('novedades', JSON.stringify(claves));

            if (version !== null && d.version !== version && recargable && !ocupado()) {
                setTimeout(() => location.reload(), 1200);
            }
            version = d.version;
        } catch (e) { /* sin conexión: se reintenta */ }
    };

    guardados().forEach(i => avisar(i, false));
    revisar();
    setInterval(revisar, 6000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) revisar(); });
})();
</script>
@stack('scripts')
</body>
</html>
