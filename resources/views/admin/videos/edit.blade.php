@extends('layouts.admin')

@section('titulo', 'Editar video')

@section('contenido')
<form method="POST" action="{{ route('admin.videos.update', $video) }}" enctype="multipart/form-data" id="form-video">
    @csrf @method('PUT')

    <div class="topbar">
        <div><h1>Editar video</h1><p>{{ $video->titulo }}</p></div>
        <div style="display:flex;gap:.5rem">
            <a href="{{ route('admin.videos.index') }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary" data-enviar><i class="ti ti-device-floppy"></i> Guardar cambios</button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="card video-nuevo">
        @include('admin.videos._campos', ['video' => $video])
    </div>
</form>

<form method="POST" action="{{ route('admin.videos.destroy', $video) }}" onsubmit="return confirm('¿Eliminar este video?')" style="margin-top:16px">
    @csrf @method('DELETE')
    <button class="btn btn-bad"><i class="ti ti-trash"></i> Eliminar video</button>
</form>
@endsection
