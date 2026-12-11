@extends('layouts.admin')

@section('titulo', 'Reserva '.$reserva->codigo)

@section('contenido')
<div class="topbar">
    <div><h1>Reserva {{ $reserva->codigo }}</h1><p>Registrada el {{ $reserva->created_at->format('d/m/Y \a \l\a\s g:i A') }}</p></div>
    <a href="{{ route('admin.reservas.index') }}" class="btn btn-light"><i class="ti ti-arrow-left"></i> Volver</a>
</div>

<div class="modal static">
    <div class="comp">
        @if ($reserva->comprobante_es_pdf)
            <div style="width:100%;display:grid;gap:12px">
                <iframe src="{{ route('admin.reservas.comprobante', $reserva) }}" title="Comprobante PDF" style="width:100%;height:560px;border:0;border-radius:12px;background:#fff"></iframe>
                <a href="{{ route('admin.reservas.comprobante', $reserva) }}" target="_blank" class="btn btn-light" style="justify-self:center"><i class="ti ti-file-type-pdf"></i> Abrir PDF</a>
            </div>
        @else
            <a href="{{ route('admin.reservas.comprobante', $reserva) }}" target="_blank" title="Abrir en tamaño completo">
                <img src="{{ route('admin.reservas.comprobante', $reserva) }}" alt="Comprobante de pago">
            </a>
        @endif
    </div>
    <div class="det">
        <span class="badge {{ $reserva->estado_clase }}" style="justify-self:start">{{ $reserva->estado_texto }}</span>
        <h2>{{ $reserva->nombre_completo }}</h2>
        <dl class="dl">
            <dt>Celular</dt><dd><a href="{{ whatsapp_url($reserva->celular) }}" target="_blank" rel="noopener">{{ $reserva->celular }} <i class="ti ti-brand-whatsapp"></i></a></dd>
            <dt>DNI</dt><dd>{{ $reserva->dni ?: '—' }}</dd>
            <dt>Reto</dt><dd>{{ $reserva->reto->nombre }}</dd>
            <dt>Fecha</dt><dd>{{ ucfirst($reserva->fecha->translatedFormat('l j \d\e F')) }} · {{ hora_ampm($reserva->hora) }}</dd>
            <dt>Costo total</dt><dd>{{ soles($reserva->monto_total) }}</dd>
            <dt>Adelanto (50%)</dt><dd>{{ soles($reserva->adelanto) }} · {{ $reserva->adelanto_metodo_texto }}
                @if ($reserva->confirmada_at)<span class="badge b-conf">Validado</span>@elseif ($reserva->estado === 'pendiente')<span class="badge b-pend">Por validar</span>@endif
            </dd>
            <dt>Saldo al llegar (50%)</dt><dd>{{ soles($reserva->saldo) }}
                @if ($reserva->pagado_completo)<span class="badge b-conf">Verificado · {{ $reserva->saldo_metodo_texto }}</span>@elseif ($reserva->saldo_por_verificar)<span class="badge b-pend">Enviado por la web · por verificar</span>@else<span class="badge b-pend">Pendiente</span>@endif
                @if ($reserva->saldo_comprobante)<a href="{{ route('admin.reservas.comprobante-saldo', $reserva) }}" target="_blank" class="link-comp"><i class="ti ti-receipt"></i> Ver comprobante del saldo</a>@endif
            </dd>
            <dt>Total cobrado</dt><dd>{{ soles($reserva->total_pagado) }} de {{ soles($reserva->monto_total) }}</dd>
            @if ($reserva->confirmada_at)<dt>Confirmada</dt><dd>{{ $reserva->confirmada_at->format('d/m/Y g:i A') }}</dd>@endif
            @if ($reserva->saldo_reportado_at)<dt>Saldo enviado</dt><dd>{{ $reserva->saldo_reportado_at->format('d/m/Y g:i A') }} (desde la web)</dd>@endif
            @if ($reserva->saldo_pagado_at)<dt>Pago verificado</dt><dd>{{ $reserva->saldo_pagado_at->format('d/m/Y g:i A') }}</dd>@endif
            @if ($reserva->resultado)
                <dt>Resultado</dt><dd>@if ($reserva->resultado === 'gano')<i class="ti ti-trophy" style="color:var(--accent)"></i> Ganó @else No logró @endif{{ $reserva->tiempo_logrado ? ' · '.$reserva->tiempo_logrado : '' }}</dd>
            @endif

            @if ($reserva->nota_admin)<dt>Nota</dt><dd>{{ $reserva->nota_admin }}</dd>@endif
        </dl>

        @if ($reserva->estado === 'pendiente')
            <div class="note"><i class="ti ti-alert-triangle"></i>
                @if ($reserva->adelanto_metodo === 'transferencia')
                    Revisa en tu banca por internet que el abono de {{ soles($reserva->adelanto) }} ya esté en tu cuenta. Las transferencias desde otros bancos pueden tardar en reflejarse.
                @else
                    Revisa en tu app de {{ $reserva->adelanto_metodo_texto }} que el monto ({{ soles($reserva->adelanto) }}) y el nombre coincidan antes de confirmar.
                @endif
            </div>
            <div class="panel-acciones">
                <form method="POST" action="{{ route('admin.reservas.confirmar', $reserva) }}" data-whatsapp="{{ whatsapp_url($reserva->celular, $reserva->mensajeConfirmacion()) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-ok"><i class="ti ti-brand-whatsapp"></i> Confirmar y enviar por WhatsApp</button>
                </form>
                <form method="POST" action="{{ route('admin.reservas.rechazar', $reserva) }}" onsubmit="return confirm('¿Rechazar esta reserva?')">
                    @csrf @method('PATCH')
                    <textarea name="nota_admin" placeholder="Motivo del rechazo (se incluirá en el mensaje de WhatsApp)"></textarea>
                    <button class="btn btn-bad" style="justify-self:start"><i class="ti ti-x"></i> Rechazar</button>
                </form>
            </div>
        @elseif ($reserva->saldo_por_verificar)
            {{-- Paso 2 (web): el cliente pagó el saldo desde su celular y subió el comprobante --}}
            <div class="panel-acciones saldo-verificar">
                <b><i class="ti ti-bell-ringing"></i> El cliente pagó el saldo desde la web</b>
                <a href="{{ route('admin.reservas.comprobante-saldo', $reserva) }}" target="_blank" class="saldo-comp" title="Abrir en tamaño completo">
                    @if ($reserva->saldo_comprobante_es_pdf)
                        <span><i class="ti ti-file-type-pdf"></i> Abrir comprobante (PDF)</span>
                    @else
                        <img src="{{ route('admin.reservas.comprobante-saldo', $reserva) }}" alt="Comprobante del saldo">
                    @endif
                </a>
                <div class="note"><i class="ti ti-alert-triangle"></i>
                    Revisa en tu app de {{ $reserva->saldo_metodo_texto }} que llegaron <b>{{ soles($reserva->saldo) }}</b> a nombre de {{ $reserva->nombre_completo }} antes de verificar.
                </div>
                <form method="POST" action="{{ route('admin.reservas.saldo.verificar', $reserva) }}" data-whatsapp="{{ whatsapp_url($reserva->celular, $reserva->mensajeSaldoVerificado()) }}">
                    @csrf @method('PATCH')
                    <button class="btn btn-ok btn-grande"><i class="ti ti-rosette-discount-check"></i> Verificar pago y avisar por WhatsApp</button>
                </form>
                <form method="POST" action="{{ route('admin.reservas.saldo.rechazar', $reserva) }}" onsubmit="return confirm('¿Rechazar el comprobante del saldo?')">
                    @csrf @method('PATCH')
                    <textarea name="saldo_rechazo" placeholder="Motivo (opcional, lo verá el cliente). Ej.: el monto no coincide"></textarea>
                    <button class="btn btn-bad btn-sm" style="justify-self:start"><i class="ti ti-x"></i> Rechazar comprobante</button>
                </form>
            </div>
        @elseif ($reserva->estado === 'confirmada')
            {{-- Paso 2: el cliente llega y paga el 50% restante --}}
            <div class="panel-acciones">
                @if ($reserva->saldo_rechazo)
                    <div class="note"><i class="ti ti-info-circle"></i> Rechazaste su comprobante del saldo: «{{ $reserva->saldo_rechazo }}». Puede reenviarlo desde la web o pagar en caja.</div>
                @endif
                <div class="note" style="background:var(--info-bg);color:var(--info)"><i class="ti ti-device-mobile"></i> El cliente puede pagar el saldo desde su celular (página de su reserva): aparecerá aquí al instante para que lo verifiques. Si paga en caja, regístralo abajo.</div>
                <b><i class="ti ti-cash"></i> Cobro en caja (efectivo, tarjeta, etc.)</b>
                @unless ($reserva->fecha->isToday())
                    <div class="note"><i class="ti ti-calendar"></i> Esta reserva es para el {{ $reserva->fecha->format('d/m/Y') }}, no para hoy.</div>
                @endunless
                <form method="POST" action="{{ route('admin.reservas.saldo', $reserva) }}" onsubmit="return confirm('¿Confirmas que recibiste {{ soles($reserva->saldo) }}?')">
                    @csrf @method('PATCH')
                    <div class="radio-row">
                        @foreach (\App\Models\Reserva::METODOS_PAGO as $clave => $texto)
                            <label><input type="radio" name="saldo_metodo" value="{{ $clave }}" @checked(old('saldo_metodo', 'efectivo') === $clave)> {{ $texto }}</label>
                        @endforeach
                    </div>
                    @error('saldo_metodo')<span class="field-error">{{ $message }}</span>@enderror
                    <button class="btn btn-ok" style="justify-self:start"><i class="ti ti-check"></i> Recibí {{ soles($reserva->saldo) }}: listo para el reto</button>
                </form>
                <div style="display:flex;gap:.5rem;flex-wrap:wrap">
                    <a href="{{ whatsapp_url($reserva->celular, $reserva->mensajeConfirmacion()) }}" target="_blank" rel="noopener" class="btn btn-light btn-sm"><i class="ti ti-brand-whatsapp"></i> Reenviar confirmación</a>
                    <form method="POST" action="{{ route('admin.reservas.no-asistio', $reserva) }}" onsubmit="return confirm('¿Marcar que el cliente no asistió?')" class="inline">
                        @csrf @method('PATCH')
                        <button class="btn btn-bad btn-sm"><i class="ti ti-user-x"></i> No asistió</button>
                    </form>
                </div>
            </div>
        @elseif (in_array($reserva->estado, ['lista', 'completada']))
            {{-- Paso 3: pago completo, se registra el resultado --}}
            <div class="panel-acciones">
                @if ($reserva->estado === 'lista')
                    <div class="alert alert-ok" style="margin:0"><i class="ti ti-rosette-discount-check"></i><div><strong>Pago verificado · Listo para el reto.</strong> Al terminar, registra el resultado.</div></div>
                @endif
                <b>{{ $reserva->estado === 'lista' ? 'Registrar resultado del reto' : 'Corregir resultado' }}</b>
                <form method="POST" action="{{ route('admin.reservas.resultado', $reserva) }}">
                    @csrf @method('PATCH')
                    <div class="radio-row">
                        <label><input type="radio" name="resultado" value="gano" @checked(old('resultado', $reserva->resultado) === 'gano')> <i class="ti ti-trophy"></i> Ganó</label>
                        <label><input type="radio" name="resultado" value="perdio" @checked(old('resultado', $reserva->resultado) === 'perdio')> No logró</label>
                    </div>
                    @error('resultado')<span class="field-error">{{ $message }}</span>@enderror
                    <input name="tiempo_logrado" value="{{ old('tiempo_logrado', $reserva->tiempo_logrado) }}" placeholder="Tiempo logrado (ej. 9:41)" style="padding:.6rem .9rem;border-radius:10px;border:1px solid var(--border);font:inherit">
                    <button class="btn btn-primary" style="justify-self:start"><i class="ti ti-device-floppy"></i> Guardar resultado</button>
                </form>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
// Al confirmar o verificar, se abre WhatsApp con el chat del cliente y el mensaje (con el enlace de su reserva) ya escrito
document.querySelectorAll('form[data-whatsapp]').forEach(form => form.addEventListener('submit', () => {
    window.open(form.dataset.whatsapp, '_blank', 'noopener');
}));
</script>
@endpush
