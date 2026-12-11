<!doctype html>
<html lang="es">
<body style="font-family:Arial,sans-serif;background:#f5f3f1;padding:24px;color:#231a14">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:auto;background:#fff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#0e0c0b;padding:20px 24px;color:#ff7a00;font-size:22px;font-weight:bold">El Gran Dragón · Reserva nueva</td></tr>
    <tr><td style="padding:24px">
        <p style="margin:0 0 16px"><strong>Llegó una reserva con comprobante de pago.</strong> Revísalo y confírmala o recházala desde el panel.</p>

        <h2 style="color:#ff7a00;margin:0 0 12px">{{ $reserva->codigo }} · {{ $reserva->reto->nombre }}</h2>
        <table cellpadding="6" cellspacing="0" style="font-size:15px">
            <tr><td style="color:#8a7d73">Fecha</td><td><strong>{{ $reserva->fecha_texto }}</strong></td></tr>
            <tr><td style="color:#8a7d73">Cliente</td><td>{{ $reserva->nombre_completo }}</td></tr>
            <tr><td style="color:#8a7d73">Celular</td><td>{{ $reserva->celular }}</td></tr>
            <tr><td style="color:#8a7d73">Adelanto</td><td>{{ soles($reserva->adelanto) }} por {{ $reserva->adelanto_metodo_texto }}</td></tr>
            <tr><td style="color:#8a7d73">Total</td><td>{{ soles($reserva->monto_total) }}</td></tr>
        </table>

        <p style="margin:24px 0 0">
            <a href="{{ enlace_publico('admin.reservas.show', $reserva) }}" style="display:inline-block;background:#ff7a00;color:#fff;text-decoration:none;font-weight:bold;padding:12px 22px;border-radius:8px">Revisar en el panel</a>
        </p>
    </td></tr>
</table>
</body>
</html>
