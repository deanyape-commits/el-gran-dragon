@extends('layouts.admin')

@section('titulo', 'Hoja '.$reclamo->numero)

@section('contenido')
<div class="topbar">
    <div><h1>Hoja N.° {{ $reclamo->numero }}</h1>
        <p>{{ ucfirst($reclamo->tipo) }} recibido el {{ $reclamo->created_at->format('d/m/Y g:i A') }} · Vence el {{ $reclamo->fecha_limite->format('d/m/Y') }}</p>
    </div>
    <a href="{{ route('admin.reclamos.index') }}" class="btn btn-light"><i class="ti ti-arrow-left"></i> Volver</a>
</div>

<div class="reclamo-det" style="margin-top:0">
    <div class="card">
        <h3>Datos de la hoja
            @if ($reclamo->respondido)<span class="badge b-conf">Respondido</span>@else<span class="badge b-pend">Pendiente</span>@endif
        </h3>
        <div class="bloque"><small>Consumidor</small>
            {{ $reclamo->nombre_completo }} · {{ $reclamo->tipo_documento }} {{ $reclamo->numero_documento }}<br>
            {{ $reclamo->telefono }} · {{ $reclamo->email }}<br>{{ $reclamo->domicilio }}
            @if ($reclamo->es_menor)<br><b>Menor de edad.</b> Apoderado: {{ $reclamo->apoderado_nombre }} ({{ $reclamo->apoderado_documento }})@endif
        </div>
        <div class="bloque"><small>Bien contratado</small>{{ ucfirst($reclamo->bien_tipo) }} · {{ $reclamo->bien_descripcion }}
            @if ($reclamo->monto_reclamado)<br>Monto reclamado: {{ soles($reclamo->monto_reclamado) }}@endif
        </div>
        <div class="bloque"><small>Detalle</small>{!! nl2br(e($reclamo->detalle)) !!}</div>
        <div class="bloque"><small>Pedido</small>{!! nl2br(e($reclamo->pedido)) !!}</div>
    </div>

    <div class="card">
        <h3>Respuesta del proveedor</h3>
        @if ($reclamo->respondido)
            <div class="bloque"><small>Respondido el {{ $reclamo->respondido_at->format('d/m/Y g:i A') }}</small>{!! nl2br(e($reclamo->respuesta)) !!}</div>
        @else
            <form method="POST" action="{{ route('admin.reclamos.responder', $reclamo) }}" onsubmit="return confirm('La respuesta se enviará al correo del consumidor y no se podrá modificar. ¿Continuar?')">
                @csrf @method('PATCH')
                <textarea name="respuesta" placeholder="Observaciones y acciones adoptadas…">{{ old('respuesta') }}</textarea>
                @error('respuesta')<span class="field-error">{{ $message }}</span>@enderror
                <p class="mock-note" style="margin:10px 0 14px">La respuesta se envía a {{ $reclamo->email }} y queda registrada en la hoja.</p>
                <button class="btn btn-primary"><i class="ti ti-send"></i> Enviar respuesta</button>
            </form>
        @endif
    </div>
</div>
@endsection
