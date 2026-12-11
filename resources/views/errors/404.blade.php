@extends('layouts.publico')

@section('titulo', 'Página no encontrada — El Gran Dragón')

@section('contenido')
<div class="container error-page">
    <div>
        <div class="codigo-error">404</div>
        <h1>¡El Dragón se comió esta página!</h1>
        <p>La página que buscas no existe o fue movida. Pero los retos siguen aquí, esperando a alguien valiente.</p>
        <div class="cta" style="display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap">
            <a href="{{ route('home') }}" class="btn btn-primary"><i class="ti ti-home"></i> Ir al inicio</a>
            <a href="{{ route('home') }}#retos" class="btn btn-ghost"><i class="ti ti-flame"></i> Ver los retos</a>
        </div>
    </div>
</div>
@endsection
