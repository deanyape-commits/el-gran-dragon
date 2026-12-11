@extends('layouts.publico')

@section('titulo', 'Reclamo registrado — El Gran Dragón')

@section('contenido')
<div class="container confirm-wrap">
    <div class="confirm-card">
        <div class="icono-ok"><i class="ti ti-file-check"></i></div>
        <h1>Hoja de reclamación registrada</h1>
        <p style="color:var(--muted)">Guarda este número para hacer seguimiento.</p>
        <div class="codigo">N.° {{ session('reclamo_numero') }}</div>
        <ul class="confirm-pasos">
            <li><i class="ti ti-mail"></i>Enviamos una copia a <strong>{{ session('reclamo_email') }}</strong>. Si no la ves, revisa tu carpeta de spam.</li>
            <li><i class="ti ti-clock"></i>Te responderemos en un plazo no mayor a <strong>15 días hábiles</strong>.</li>
            <li><i class="ti ti-brand-whatsapp"></i>Si necesitas comunicarte antes, escríbenos al {{ implode(' ', str_split($ajustes['whatsapp'], 3)) }}.</li>
        </ul>
        <div class="cta"><a href="{{ route('home') }}" class="btn btn-primary">Volver al inicio</a></div>
    </div>
</div>
@endsection
