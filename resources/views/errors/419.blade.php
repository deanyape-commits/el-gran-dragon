@extends('layouts.publico')

@section('titulo', 'La página expiró — El Gran Dragón')

@section('contenido')
<div class="container error-page">
    <div>
        <div class="codigo-error">419</div>
        <h1>La página expiró</h1>
        <p>Pasó mucho tiempo desde que abriste el formulario y, por seguridad, caducó. Vuelve atrás, recarga la página y envíalo otra vez: tus datos no se guardaron.</p>
        <div class="cta" style="display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap">
            <a href="{{ url()->previous() }}" class="btn btn-primary"><i class="ti ti-refresh"></i> Volver e intentar de nuevo</a>
        </div>
    </div>
</div>
@endsection
