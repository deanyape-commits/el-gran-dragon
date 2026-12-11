<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;background:#f5f3f1;padding:24px;color:#231a14">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#0e0c0b;padding:20px 24px;color:#ff7a00;font-size:22px;font-weight:bold">El Gran Dragón · Libro de Reclamaciones</td></tr>
    <tr><td style="padding:24px">
        @if ($paraNegocio)
            <p><strong>Se registró una nueva hoja de reclamación.</strong> Recuerda responder antes del {{ $reclamo->fecha_limite->format('d/m/Y') }}.</p>
        @else
            <p>Hola {{ $reclamo->nombres }}, registramos tu hoja de reclamación. Esta es tu copia.</p>
        @endif

        <h2 style="color:#ff7a00;margin:16px 0 8px">Hoja N.° {{ $reclamo->numero }}</h2>
        <p style="margin:0 0 16px;color:#8a7d73">Fecha: {{ $reclamo->created_at->format('d/m/Y H:i') }}</p>

        <p style="margin:0"><strong>Proveedor:</strong> {{ $ajustes['razon_social'] ?: 'El Gran Dragón' }} · RUC {{ $ajustes['ruc'] ?: '—' }}<br>{{ $ajustes['direccion'] }}</p>

        <h3 style="margin:20px 0 6px">1. Consumidor</h3>
        <p style="margin:0">{{ $reclamo->nombre_completo }} · {{ $reclamo->tipo_documento }} {{ $reclamo->numero_documento }}<br>
            {{ $reclamo->domicilio }}<br>{{ $reclamo->telefono }} · {{ $reclamo->email }}
            @if ($reclamo->es_menor)<br>Apoderado: {{ $reclamo->apoderado_nombre }} ({{ $reclamo->apoderado_documento }})@endif
        </p>

        <h3 style="margin:20px 0 6px">2. Bien contratado</h3>
        <p style="margin:0">{{ ucfirst($reclamo->bien_tipo) }}: {{ $reclamo->bien_descripcion }}<br>
            Monto reclamado: {{ $reclamo->monto_reclamado ? soles($reclamo->monto_reclamado) : '—' }}</p>

        <h3 style="margin:20px 0 6px">3. {{ ucfirst($reclamo->tipo) }}</h3>
        <p style="margin:0 0 8px"><strong>Detalle:</strong> {!! nl2br(e($reclamo->detalle)) !!}</p>
        <p style="margin:0"><strong>Pedido:</strong> {!! nl2br(e($reclamo->pedido)) !!}</p>

        <p style="margin-top:24px;font-size:12px;color:#8a7d73">La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante el INDECOPI. El proveedor debe dar respuesta en un plazo no mayor a quince (15) días hábiles.</p>
    </td></tr>
</table>
</body>
</html>
