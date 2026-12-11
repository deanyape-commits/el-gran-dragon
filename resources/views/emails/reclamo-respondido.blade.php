<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;background:#f5f3f1;padding:24px;color:#231a14">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#0e0c0b;padding:20px 24px;color:#ff7a00;font-size:22px;font-weight:bold">El Gran Dragón · Libro de Reclamaciones</td></tr>
    <tr><td style="padding:24px">
        <p>Hola {{ $reclamo->nombres }},</p>
        <p>Te enviamos la respuesta a tu hoja de reclamación <strong>N.° {{ $reclamo->numero }}</strong>, presentada el {{ $reclamo->created_at->format('d/m/Y') }}.</p>

        <h3 style="margin:20px 0 6px">Observaciones y acciones adoptadas por el proveedor</h3>
        <p style="background:#fff7ed;border-left:4px solid #ff7a00;padding:12px 14px;margin:0">{!! nl2br(e($reclamo->respuesta)) !!}</p>

        <p style="margin-top:20px">Atentamente,<br><strong>{{ $ajustes['razon_social'] ?: 'El Gran Dragón' }}</strong><br>WhatsApp: {{ $ajustes['whatsapp'] }}</p>
    </td></tr>
</table>
</body>
</html>
