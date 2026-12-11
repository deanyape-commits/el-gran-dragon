@extends('layouts.admin')

@section('titulo', 'Locales')

@php
    // Repone lo escrito solo en el formulario que se envió (hay varios en la página)
    $val = fn (string $form, string $campo, $actual = '') => old('_form') === $form ? old($campo) : $actual;
    $err = fn (string $form, string $campo) => old('_form') === $form ? $errors->first($campo) : '';
@endphp

@section('contenido')
<div class="topbar">
    <div><h1>Locales</h1><p>Direcciones del restaurante. Se muestran en la sección "Dónde encontrarnos" de la web.</p></div>
    <a href="{{ route('home') }}#ubicacion" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver en la web</a>
</div>

@if ($errors->any())
    <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>Revisa los datos marcados en rojo.</div></div>
@endif

<div class="locales-admin">
    @foreach ($locales as $i => $l)
        @php $form = 'local-'.$l->id; @endphp
        <div @class(['card', 'local-admin', 'es-retos' => $l->retos])>
            <div class="dc-head">
                <span class="dc-num">{{ $i + 1 }}</span>
                <b>{{ $l->nombre }}</b>
                @if ($l->retos)
                    <span class="badge b-lista" style="margin-left:auto"><i class="ti ti-flame"></i> Aquí se hacen los retos</span>
                @else
                    <form method="POST" action="{{ route('admin.locales.retos', $l) }}" style="margin-left:auto">@csrf @method('PATCH')
                        <button class="btn btn-light btn-sm"><i class="ti ti-flame"></i> Hacer los retos aquí</button>
                    </form>
                @endif
            </div>
            <form method="POST" action="{{ route('admin.locales.update', $l) }}" class="form-grid">
                @csrf @method('PUT')
                <input type="hidden" name="_form" value="{{ $form }}">
                @include('admin.locales._campos', ['form' => $form, 'local' => $l])
                <div class="full dc-acciones">
                    <button class="btn btn-primary btn-sm"><i class="ti ti-device-floppy"></i> Guardar</button>
                    <button type="submit" form="borrar-{{ $l->id }}" class="btn btn-bad btn-sm" style="margin-left:auto"><i class="ti ti-trash"></i> Eliminar</button>
                </div>
            </form>
            <form id="borrar-{{ $l->id }}" method="POST" action="{{ route('admin.locales.destroy', $l) }}" onsubmit="return confirm('¿Eliminar el local «{{ $l->nombre }}»?')" hidden>@csrf @method('DELETE')</form>
        </div>
    @endforeach

    {{-- Añadir local --}}
    <div class="card local-admin nuevo">
        <div class="dc-head"><span class="dc-num"><i class="ti ti-plus"></i></span><b>Añadir local</b></div>
        <form method="POST" action="{{ route('admin.locales.store') }}" class="form-grid">
            @csrf
            <input type="hidden" name="_form" value="nuevo">
            @include('admin.locales._campos', ['form' => 'nuevo', 'local' => null])
            @if ($locales->isNotEmpty())
                <div class="full"><label style="display:flex;gap:.5rem;align-items:center;font-weight:500"><input type="checkbox" name="retos" value="1" style="width:auto" @checked(old('_form') === 'nuevo' && old('retos'))> Aquí se hacen los retos</label></div>
            @endif
            <div class="full"><button class="btn btn-primary btn-sm"><i class="ti ti-plus"></i> Añadir local</button></div>
        </form>
    </div>
</div>

<p class="mock-note">El primer local de la lista es el principal: su dirección aparece en los documentos legales. Cambia el orden con el campo "Orden".</p>
@endsection
