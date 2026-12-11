@extends('layouts.admin')

@section('titulo', 'Redes sociales')

@php
    $val = fn (string $form, string $campo, $actual = '') => old('_form') === $form ? old($campo) : $actual;
    $err = fn (string $form, string $campo) => old('_form') === $form ? $errors->first($campo) : '';
    $tipos = \App\Models\Red::TIPOS;
@endphp

@section('contenido')
<div class="topbar">
    <div><h1>Redes sociales</h1><p>Aparecen en la franja superior y en el pie de página de la web. WhatsApp se muestra siempre (se toma de Configuración).</p></div>
    <a href="{{ route('home') }}" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver en la web</a>
</div>

@if ($errors->any())
    <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $errors->first() }}</div></div>
@endif

<div class="card" style="padding:8px">
    @if ($redes->isEmpty())
        <div class="vacio-msg"><i class="ti ti-share"></i>Aún no hay redes. Añade la primera abajo.</div>
    @else
        <div class="redes-admin">
            @foreach ($redes as $r)
                @php $form = 'red-'.$r->id; @endphp
                <form method="POST" action="{{ route('admin.redes.update', $r) }}" class="red-fila">
                    @csrf @method('PUT')
                    <input type="hidden" name="_form" value="{{ $form }}">
                    <span class="red-icono" style="background:{{ $r->color }}"><i class="ti ti-{{ $r->icono }}"></i></span>
                    <select name="tipo">
                        @foreach ($tipos as $clave => [$nombre])
                            <option value="{{ $clave }}" @selected($val($form, 'tipo', $r->tipo) === $clave)>{{ $nombre }}</option>
                        @endforeach
                    </select>
                    <input name="url" value="{{ $val($form, 'url', $r->url) }}" placeholder="https://..." class="{{ $err($form, 'url') ? 'is-invalid' : '' }}">
                    <input type="number" name="orden" min="0" value="{{ $val($form, 'orden', $r->orden) }}" title="Orden" class="red-orden">
                    <a href="{{ $r->url }}" target="_blank" rel="noopener" class="btn btn-light btn-sm" title="Abrir enlace"><i class="ti ti-external-link"></i></a>
                    <button class="btn btn-primary btn-sm" title="Guardar"><i class="ti ti-device-floppy"></i></button>
                    <button type="submit" form="borrar-red-{{ $r->id }}" class="btn btn-bad btn-sm" title="Eliminar"><i class="ti ti-trash"></i></button>
                </form>
                <form id="borrar-red-{{ $r->id }}" method="POST" action="{{ route('admin.redes.destroy', $r) }}" onsubmit="return confirm('¿Quitar {{ $r->nombre }}?')" hidden>@csrf @method('DELETE')</form>
            @endforeach
        </div>
    @endif
</div>

{{-- Añadir red --}}
<form method="POST" action="{{ route('admin.redes.store') }}" class="card" style="margin-top:18px">
    @csrf
    <input type="hidden" name="_form" value="nuevo">
    <h3>Añadir red social</h3>
    <div class="red-fila nueva">
        <span class="red-icono" id="nuevo-icono" style="background:#ff7a00"><i class="ti ti-share"></i></span>
        <select name="tipo" id="nuevo-tipo">
            @foreach ($tipos as $clave => [$nombre, $icono, $color])
                <option value="{{ $clave }}" data-icono="{{ $icono }}" data-color="{{ $color }}" @selected(old('_form') === 'nuevo' && old('tipo') === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
        <input name="url" value="{{ $val('nuevo', 'url') }}" placeholder="Pega el enlace de tu perfil: https://..." required class="{{ $err('nuevo', 'url') ? 'is-invalid' : '' }}">
        <button class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Añadir</button>
    </div>
    <p class="mock-note">Abre tu perfil en el navegador de la computadora y copia la dirección de la barra de arriba.</p>
</form>
@endsection

@push('scripts')
<script>
    const tipo = document.getElementById('nuevo-tipo'), ico = document.getElementById('nuevo-icono');
    const pintar = () => { const o = tipo.options[tipo.selectedIndex]; ico.style.background = o.dataset.color; ico.innerHTML = `<i class="ti ti-${o.dataset.icono}"></i>`; };
    tipo.addEventListener('change', pintar); pintar();
</script>
@endpush
