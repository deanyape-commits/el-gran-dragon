@extends('layouts.admin')

@section('titulo', 'Retos')

@section('contenido')
<div class="topbar">
    <div><h1>Retos</h1><p>Lo que edites aquí se actualiza en la web automáticamente</p></div>
    <a href="{{ route('admin.retos.create') }}" class="btn btn-primary"><i class="ti ti-plus"></i> Nuevo reto</a>
</div>

@if ($retos->isEmpty())
    <div class="card vacio-msg"><i class="ti ti-flame"></i>Aún no hay retos. Crea el primero.</div>
@else
<div class="retos-admin">
    @foreach ($retos as $reto)
        <div class="reto-row">
            <img src="{{ $reto->imagen_url }}" style="object-position:{{ $reto->imagen_posicion }}" alt="">
            <div class="info">
                <h4>
                    {{ $reto->nombre }}
                    <form method="POST" action="{{ route('admin.retos.toggle', $reto) }}" class="inline">
                        @csrf @method('PATCH')
                        <button class="switch-btn" title="{{ $reto->activo ? 'Visible en la web (clic para ocultar)' : 'Oculto (clic para mostrar)' }}"><span class="switch {{ $reto->activo ? '' : 'off' }}"></span></button>
                    </form>
                </h4>
                <div class="datos">
                    <div><small>Inscripción</small><b>{{ soles($reto->inscripcion) }}</b></div>
                    <div><small>Adelanto</small><b>{{ soles($reto->adelanto) }}</b></div>
                    <div><small>Tiempo</small><b>{{ $reto->tiempo }}</b></div>
                    <div><small>Premio</small><b>{{ soles($reto->premio) }}</b></div>
                </div>
                <small style="color:var(--muted)"><i class="ti ti-calendar"></i> @if ($reto->tiene_dias){{ ucfirst($reto->dias_texto) }}@else<b style="color:var(--warn)">Sin días: no se puede reservar</b>@endif · {{ $reto->reservas_count }} reserva(s)</small>
                <div class="actions">
                    <a href="{{ route('admin.retos.edit', $reto) }}" class="btn btn-light btn-sm"><i class="ti ti-pencil"></i> Editar</a>
                    <a href="{{ route('home') }}#retos" target="_blank" class="btn btn-light btn-sm"><i class="ti ti-eye"></i> Ver en web</a>
                </div>
            </div>
        </div>
    @endforeach
</div>
<p class="mock-note">El interruptor muestra u oculta el reto en la web sin borrarlo.</p>
@endif
@endsection
