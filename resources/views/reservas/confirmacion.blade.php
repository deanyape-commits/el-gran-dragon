@extends('layouts.publico')

@section('titulo', 'Reserva '.$reserva->codigo.' — El Gran Dragón')

@php
    $estados = [
        'pendiente' => ['ti-hourglass', '¡Reserva recibida!', 'Estamos validando tu pago. Te confirmaremos por WhatsApp.'],
        'confirmada' => ['ti-circle-check', '¡Reserva confirmada!', 'Tu adelanto fue validado. Al llegar paga el saldo desde esta misma página y quedas listo para el reto.'],
        'lista' => ['ti-rosette-discount-check', '¡Pago verificado!', 'Tu pago está completo y verificado. Estás listo para empezar el reto. ¡A vencer al Dragón!'],
        'rechazada' => ['ti-circle-x', 'Reserva no confirmada', 'No pudimos validar tu pago. Escríbenos por WhatsApp para resolverlo.'],
        'completada' => ['ti-trophy', 'Reto completado', 'Gracias por enfrentar al Dragón.'],
        'no_asistio' => ['ti-calendar-x', 'Reserva no asistida', 'Escríbenos si quieres reprogramar.'],
    ];
    [$icono, $titulo, $texto] = $estados[$reserva->estado] ?? $estados['pendiente'];
    if ($reserva->saldo_por_verificar) {
        [$icono, $titulo, $texto] = ['ti-hourglass', 'Pago enviado', 'Recibimos el comprobante de tu saldo. El restaurante lo está verificando: esta página se actualizará sola.'];
    }
@endphp

@section('contenido')
<div class="container confirm-wrap">
    <div class="confirm-card">
        <div class="icono-ok"><i class="ti {{ $icono }}"></i></div>
        <h1>{{ $titulo }}</h1>
        <p style="color:var(--muted)">{{ $texto }}</p>
        <div class="codigo">{{ $reserva->codigo }}</div>
        @if ($reserva->estado === 'lista')
            <div class="saldo-listo"><i class="ti ti-discount-check"></i> Verificado · Listo para empezar el reto</div>
        @endif

        <div class="confirm-datos">
            <div><small>Nombre</small>{{ $reserva->nombre_completo }}</div>
            <div><small>Reto</small>{{ $reserva->reto->nombre }}</div>
            <div><small>Fecha</small>{{ ucfirst($reserva->fecha->translatedFormat('l j \d\e F')) }}</div>
            <div><small>Hora</small>{{ hora_ampm($reserva->hora) }}</div>
            <div><small>Adelanto enviado (50%)</small>{{ soles($reserva->adelanto) }}</div>
            <div><small>{{ $reserva->pagado_completo ? 'Saldo pagado (50%)' : ($reserva->saldo_por_verificar ? 'Saldo enviado (50%)' : 'Pagas al llegar (50%)') }}</small>{{ soles($reserva->saldo) }}</div>
            @php $localRetos = \App\Models\Ajuste::localRetos(); @endphp
            @if ($localRetos['direccion'])
                <div class="confirm-lugar">
                    <small>Lugar del reto</small>
                    <b>{{ $localRetos['nombre'] }}</b> · {{ $localRetos['direccion'] }}
                    @if ($localRetos['maps_url'])<a href="{{ $localRetos['maps_url'] }}" target="_blank" rel="noopener" class="link"><i class="ti ti-map-2"></i> Cómo llegar</a>@endif
                </div>
            @endif
        </div>

        @include('reservas.partials.pago-saldo')

        @if ($reserva->estado === 'pendiente')
            <ul class="confirm-pasos">
                <li><i class="ti ti-shield-check"></i>Revisaremos tu comprobante y te escribiremos al <strong>{{ $reserva->celular }}</strong>.</li>
                <li><i class="ti ti-bookmark"></i>Guarda esta página o tu código <strong>{{ $reserva->codigo }}</strong> para consultar el estado.</li>
                <li><i class="ti ti-cash"></i>El día del reto llega con 10 minutos de anticipación y paga el saldo de <strong>{{ soles($reserva->saldo) }}</strong> desde esta misma página (Yape o Plin) o en caja.</li>
                <li><i class="ti ti-flame"></i>Con el pago completo quedas listo para el reto.</li>
            </ul>
        @endif

        <div class="cta">
            <a href="{{ whatsapp_url(null, 'Hola, tengo una consulta sobre mi reserva '.$reserva->codigo) }}" target="_blank" rel="noopener" class="btn btn-primary"><i class="ti ti-brand-whatsapp"></i> Escribir por WhatsApp</a>
            <a href="{{ route('home') }}" class="btn btn-ghost">Volver al inicio</a>
        </div>

        @if (in_array($reserva->estado, ['pendiente', 'confirmada', 'lista']))
            @php
                $inicio = $reserva->fecha->copy()->setTimeFromTimeString($reserva->hora);
                $calendario = 'https://calendar.google.com/calendar/render?'.http_build_query([
                    'action' => 'TEMPLATE',
                    'text' => 'Reto '.$reserva->reto->nombre.' — El Gran Dragón',
                    'dates' => $inicio->format('Ymd\THis').'/'.$inicio->copy()->addHour()->format('Ymd\THis'),
                    'ctz' => 'America/Lima',
                    'details' => "Reserva {$reserva->codigo}. Paga el saldo de ".soles($reserva->saldo).' al llegar. Llega 10 minutos antes.',
                    'location' => \App\Models\Ajuste::localRetos()['direccion'] ?: 'El Gran Dragón',
                ]);
                $reto = "¡Voy a enfrentar el reto {$reserva->reto->nombre} en El Gran Dragón! 🔥 Premio de ".soles($reserva->reto->premio).'. ¿Te animas? '.route('home');
            @endphp
            <div class="confirm-extra">
                <a href="{{ $calendario }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="ti ti-calendar-plus"></i> Agregar a Google Calendar</a>
                <a href="https://wa.me/?text={{ rawurlencode($reto) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><i class="ti ti-share"></i> Retar a un amigo</a>
            </div>
        @endif
    </div>
</div>
@if (in_array($reserva->estado, ['pendiente', 'confirmada', 'lista']))
    <canvas id="confeti" aria-hidden="true"></canvas>
@endif
@endsection

@push('scripts')
@if (in_array($reserva->estado, ['pendiente', 'confirmada']))
<script>
// Se actualiza sola cuando el restaurante valida el adelanto o verifica el pago del saldo
(() => {
    const firma = @json($reserva->firma_estado);
    const url = @json(route('reservas.estado', $reserva->token));
    const revisar = async () => {
        if (document.hidden || document.querySelector('#form-saldo input[type=file]')?.files.length) return;
        try {
            const r = await fetch(url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            if (r.ok && (await r.json()).firma !== firma) location.reload();
        } catch (e) { /* sin conexión: se reintenta */ }
    };
    setInterval(revisar, {{ $reserva->saldo_por_verificar ? 5000 : 15000 }});
    document.addEventListener('visibilitychange', () => { if (!document.hidden) revisar(); });
})();
</script>
@endif
<script>
(() => {
    const cv = document.getElementById('confeti');
    if (!cv || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const clave = 'confeti-{{ $reserva->codigo }}-{{ $reserva->estado }}';
    if (sessionStorage.getItem(clave)) return; // solo la primera vez
    sessionStorage.setItem(clave, '1');
    const ctx = cv.getContext('2d');
    const w = cv.width = innerWidth, h = cv.height = innerHeight;
    const colores = ['#ff7a00', '#e3161b', '#ffc300', '#ffffff', '#ff4d00'];
    const piezas = Array.from({ length: 160 }, () => ({
        x: w / 2 + (Math.random() - .5) * 200, y: h * .35,
        vx: (Math.random() - .5) * 14, vy: Math.random() * -14 - 4,
        r: Math.random() * 6 + 4, c: colores[Math.floor(Math.random() * colores.length)],
        g: Math.random() * Math.PI, vg: (Math.random() - .5) * .3,
    }));
    let t = 0;
    const paso = () => {
        ctx.clearRect(0, 0, w, h);
        piezas.forEach(p => {
            p.vy += .35; p.vx *= .99; p.x += p.vx; p.y += p.vy; p.g += p.vg;
            ctx.save(); ctx.translate(p.x, p.y); ctx.rotate(p.g);
            ctx.fillStyle = p.c; ctx.fillRect(-p.r / 2, -p.r / 4, p.r, p.r / 2);
            ctx.restore();
        });
        if (++t < 220) requestAnimationFrame(paso); else cv.remove();
    };
    paso();
})();
</script>
@endpush
