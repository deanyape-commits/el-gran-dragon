@extends('layouts.publico')

@section('titulo', 'Acceso no permitido — El Gran Dragón')

@section('contenido')
<div class="container error-page">
    <div>
        <div class="codigo-error">403</div>
        <h1>Esta puerta está cerrada</h1>
        <p>No tienes permiso para ver esta página.</p>
        <div class="cta" style="display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap">
            <a href="{{ route('home') }}" class="btn btn-primary"><i class="ti ti-home"></i> Ir al inicio</a>
        </div>
    </div>
</div>
@endsection
