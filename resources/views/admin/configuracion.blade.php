@extends('layouts.admin')

@section('titulo', 'Configuración')

@php
    $v = fn ($k) => old($k, $ajustes[$k] ?? '');
    $cls = fn ($n) => $errors->has($n) ? 'is-invalid' : '';
    $err = fn ($n) => $errors->first($n);
@endphp

@section('contenido')
<form method="POST" action="{{ route('admin.configuracion.update') }}">
    @csrf @method('PUT')
    <div class="topbar">
        <div><h1>Configuración</h1><p>Datos generales que aparecen en la web</p></div>
        <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Guardar</button>
    </div>

    @if ($errors->hasAny(array_keys(\App\Models\Ajuste::DEFAULTS)))
        <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>Revisa los campos marcados.</div></div>
    @endif

    <div class="grid-2">
        <div class="card">
            <h3>Datos del negocio</h3>
            <div class="form-grid">
                <div><label>Razón social</label><input name="razon_social" value="{{ $v('razon_social') }}" class="{{ $cls('razon_social') }}"><span class="field-error">{{ $err('razon_social') }}</span></div>
                <div><label>RUC</label><input name="ruc" value="{{ $v('ruc') }}" maxlength="11" class="{{ $cls('ruc') }}"><span class="field-error">{{ $err('ruc') }}</span></div>
                <div class="full"><label>Correo para reclamos y datos personales</label><input name="email" type="email" value="{{ $v('email') }}" class="{{ $cls('email') }}"><span class="field-error">{{ $err('email') }}</span></div>
                <div><label>WhatsApp de reservas *</label><input name="whatsapp" value="{{ $v('whatsapp') }}" maxlength="9" class="{{ $cls('whatsapp') }}"><span class="field-error">{{ $err('whatsapp') }}</span></div>
                <div><label>Titular Yape / Plin</label><input name="yape_titular" value="{{ $v('yape_titular') }}" class="{{ $cls('yape_titular') }}"><span class="field-error">{{ $err('yape_titular') }}</span></div>
            </div>
        </div>

        <div class="card">
            <h3>Reservas de retos</h3>
            <div class="form-grid">
                <div><label>Hora de inicio *</label>
                    <select name="hora_inicio_retos">
                        @for ($h = 0; $h < 24; $h++)
                            <option value="{{ $h }}" @selected((int) $v('hora_inicio_retos') === $h)>{{ hora_ampm(str_pad($h, 2, '0', STR_PAD_LEFT).':00') }}</option>
                        @endfor
                    </select>
                </div>
                <div><label>Hora de fin *</label>
                    <select name="hora_fin_retos" class="{{ $cls('hora_fin_retos') }}">
                        @for ($h = 1; $h <= 24; $h++)
                            <option value="{{ $h }}" @selected((int) $v('hora_fin_retos') === $h)>{{ hora_ampm(str_pad($h % 24, 2, '0', STR_PAD_LEFT).':00') }}</option>
                        @endfor
                    </select>
                    <span class="field-error">{{ $err('hora_fin_retos') }}</span>
                </div>
                <div><label>Anticipación mínima (días) *</label><input type="number" min="0" max="30" name="anticipacion_dias" value="{{ $v('anticipacion_dias') }}" class="{{ $cls('anticipacion_dias') }}"><span class="field-error">{{ $err('anticipacion_dias') }}</span></div>
                <div><label>Retos simultáneos por hora *</label><input type="number" min="1" max="20" name="cupos_por_hora" value="{{ $v('cupos_por_hora') }}" class="{{ $cls('cupos_por_hora') }}"><span class="field-error">{{ $err('cupos_por_hora') }}</span></div>
            </div>
            <p class="mock-note">La última hora reservable es una hora antes de la hora de fin.</p>
        </div>

        <div class="card">
            <h3>Transferencia bancaria</h3>
            <div class="form-grid">
                <div><label>Banco</label>
                    <input name="banco_nombre" value="{{ $v('banco_nombre') }}" list="bancos" placeholder="Ej. BCP" class="{{ $cls('banco_nombre') }}">
                    <datalist id="bancos"><option>BCP</option><option>Interbank</option><option>BBVA</option><option>Scotiabank</option><option>Banco de la Nación</option><option>BanBif</option><option>Caja Arequipa</option><option>Caja Huancayo</option><option>Caja Piura</option></datalist>
                    <span class="field-error">{{ $err('banco_nombre') }}</span>
                </div>
                <div><label>Titular de la cuenta</label><input name="banco_titular" value="{{ $v('banco_titular') }}" class="{{ $cls('banco_titular') }}"><span class="field-error">{{ $err('banco_titular') }}</span></div>
                <div><label>N.° de cuenta</label><input name="banco_cuenta" value="{{ $v('banco_cuenta') }}" placeholder="Ej. 191-12345678-0-12" class="{{ $cls('banco_cuenta') }}"><span class="field-error">{{ $err('banco_cuenta') }}</span></div>
                <div><label>CCI (20 dígitos)</label><input name="banco_cci" value="{{ $v('banco_cci') }}" maxlength="20" inputmode="numeric" class="{{ $cls('banco_cci') }}"><span class="field-error">{{ $err('banco_cci') }}</span></div>
            </div>
            <p class="mock-note">
                @if (\App\Models\Ajuste::aceptaTransferencia())
                    <i class="ti ti-circle-check" style="color:var(--ok)"></i> La transferencia bancaria está activa en la web.
                @else
                    Completa el banco y el número de cuenta para que la web ofrezca la transferencia como forma de pago.
                @endif
                El CCI permite que te transfieran desde otros bancos.
            </p>
        </div>

        <div class="card">
            <h3>Locales y redes sociales</h3>
            <p style="color:var(--muted);font-size:.88rem;margin-bottom:14px">Ahora tienen su propia sección, donde puedes añadir todos los que necesites.</p>
            <div style="display:flex;gap:.6rem;flex-wrap:wrap">
                <a href="{{ route('admin.locales.index') }}" class="btn btn-light"><i class="ti ti-building-store"></i> Locales ({{ \App\Models\Local::count() }})</a>
                <a href="{{ route('admin.redes.index') }}" class="btn btn-light"><i class="ti ti-share"></i> Redes sociales ({{ \App\Models\Red::count() }})</a>
            </div>
        </div>
    </div>
</form>

<form method="POST" action="{{ route('admin.configuracion.password') }}" class="card" style="margin-top:22px;max-width:640px">
    @csrf @method('PUT')
    <h3>Cambiar contraseña</h3>
    <div class="form-grid">
        <div class="full"><label>Contraseña actual</label><input type="password" name="password_actual" autocomplete="current-password" class="{{ $cls('password_actual') }}"><span class="field-error">{{ $err('password_actual') }}</span></div>
        <div><label>Nueva contraseña</label><input type="password" name="password" autocomplete="new-password" class="{{ $cls('password') }}"><span class="field-error">{{ $err('password') }}</span></div>
        <div><label>Repetir nueva contraseña</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
    </div>
    <button class="btn btn-dark" style="margin-top:14px"><i class="ti ti-lock"></i> Actualizar contraseña</button>
</form>

<div class="card" id="respaldos" style="margin-top:22px;max-width:640px">
    <h3><i class="ti ti-database-export"></i> Copias de seguridad</h3>
    <p style="margin:.3rem 0 1rem;color:#6b6b6b;font-size:.88rem">
        Incluyen las reservas, la carta, los reclamos, la configuración, los comprobantes de pago y las fotos (no los videos).
        Se crean solas todos los días a las 3:00 a. m. y se guardan las últimas {{ \App\Support\Respaldo::MANTENER }}.
        <b>Descarga una de vez en cuando y guárdala fuera del servidor</b> (Google Drive, USB).
    </p>
    @if ($respaldos)
        <div class="table-wrap">
            <table>
                <thead><tr><th>Fecha</th><th>Tamaño</th><th></th></tr></thead>
                <tbody>
                    @foreach (array_slice($respaldos, 0, 5) as $r)
                        <tr>
                            <td>{{ $r['fecha']->translatedFormat('d M Y · g:i A') }}</td>
                            <td>{{ number_format($r['tamano'] / 1048576, 1) }} MB</td>
                            <td style="text-align:right"><a href="{{ route('admin.respaldos.descargar', $r['nombre']) }}" class="btn btn-light btn-sm"><i class="ti ti-download"></i> Descargar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p style="color:#6b6b6b;font-size:.88rem">Todavía no hay copias de seguridad.</p>
    @endif
    <form method="POST" action="{{ route('admin.respaldos.crear') }}" style="margin-top:14px">
        @csrf
        <button class="btn btn-dark"><i class="ti ti-database-plus"></i> Crear copia ahora</button>
    </form>
</div>
@endsection
