@extends('layouts.publico')

@section('titulo', 'Demasiados intentos — El Gran Dragón')

@section('contenido')
<div class="container error-page">
    <div>
        <div class="codigo-error">429</div>
        <h1>¡Más despacio, retador!</h1>
        <p>Hiciste demasiados intentos seguidos. Espera un minuto y vuelve a intentarlo. Si necesitas ayuda, escríbenos por WhatsApp.</p>
        <div class="cta" style="display:flex;gap:.8rem;justify-content:center;flex-wrap:wrap">
            <a href="{{ url()->previous() }}" class="btn btn-primary"><i class="ti ti-arrow-left"></i> Volver</a>
            <a href="{{ whatsapp_url() }}" class="btn btn-ghost" target="_blank" rel="noopener"><i class="ti ti-brand-whatsapp"></i> WhatsApp</a>
        </div>
    </div>
</div>
@endsection
