@extends('layouts.admin')

@section('titulo', 'Videos ganadores')

@section('contenido')
<div class="topbar">
    <div><h1>Videos ganadores</h1><p>Se muestran en el Salón de la Fama de la web, del más reciente al más antiguo.</p></div>
    <a href="{{ route('home') }}#salon" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver en la web</a>
</div>

@if ($errors->any())
    <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $errors->first() }}</div></div>
@endif

{{-- Añadir video --}}
<form method="POST" action="{{ route('admin.videos.store') }}" enctype="multipart/form-data" class="card video-nuevo" id="form-video">
    @csrf
    <h3>Añadir video</h3>
    @include('admin.videos._campos', ['video' => null])
    <button class="btn btn-primary" style="margin-top:14px" data-enviar><i class="ti ti-plus"></i> Añadir video</button>
</form>

{{-- Lista --}}
<div class="card" style="margin-top:20px;padding:8px">
    @if ($videos->isEmpty())
        <div class="vacio-msg"><i class="ti ti-movie"></i>Aún no hay videos. Añade el primero arriba.</div>
    @else
        <div class="videos-admin">
            @foreach ($videos as $v)
                <div class="video-admin">
                    <div @class(['va-mini', 'vertical' => $v->vertical])>
                        @if ($v->tipo === 'youtube')
                            <img src="{{ $v->miniatura }}" alt="" loading="lazy">
                            <span class="va-tipo"><i class="ti ti-brand-youtube"></i></span>
                        @elseif ($v->tipo === 'tiktok')
                            <span class="va-tiktok"><i class="ti ti-brand-tiktok"></i></span>
                            <span class="va-tipo"><i class="ti ti-brand-tiktok"></i></span>
                        @else
                            <video src="{{ $v->archivo_url }}#t=0.5" preload="metadata" muted></video>
                            <span class="va-tipo"><i class="ti ti-movie"></i></span>
                        @endif
                    </div>
                    <div class="va-info">
                        <b>{{ $v->titulo }} <span class="badge {{ $v->vertical ? 'b-lista' : 'b-comp' }}">{{ $v->vertical ? 'Vertical 9:16' : 'Horizontal 16:9' }}</span></b>
                        <small>{{ collect([$v->reto?->nombre, $v->detalle])->filter()->join(' · ') ?: 'Sin detalle' }}</small>
                        <small>Agregado el {{ $v->created_at->format('d/m/Y') }}</small>
                    </div>
                    <div class="actions">
                        <a href="{{ $v->enlace }}" target="_blank" rel="noopener" class="btn btn-light btn-sm" title="Ver"><i class="ti ti-player-play"></i></a>
                        <a href="{{ route('admin.videos.edit', $v) }}" class="btn btn-light btn-sm" title="Editar"><i class="ti ti-pencil"></i> Editar</a>
                        <form method="POST" action="{{ route('admin.videos.destroy', $v) }}" onsubmit="return confirm('¿Eliminar este video?')" class="inline">
                            @csrf @method('DELETE')
                            <button class="btn btn-bad btn-sm" title="Eliminar"><i class="ti ti-trash"></i> Eliminar</button>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
@endsection
