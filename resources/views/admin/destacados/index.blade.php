@extends('layouts.admin')

@section('titulo', 'Portada')

@php
    $maximo = \App\Models\Destacado::MAXIMO;
    $selectorPlatos = function ($seleccionado) use ($categorias) {
        $html = '<option value="">— No mostrar precio —</option>';
        foreach ($categorias as $c) {
            if ($c->platos->isEmpty()) continue;
            $html .= '<optgroup label="'.e($c->nombre).'">';
            foreach ($c->platos as $p) {
                $html .= '<option value="'.$p->id.'"'.((int) $seleccionado === $p->id ? ' selected' : '').'>'.e($p->nombre).' · '.e($p->precio_texto).'</option>';
            }
            $html .= '</optgroup>';
        }
        return $html;
    };
    $selectorRetos = function ($seleccionado) use ($retos) {
        $html = '<select name="reto_id"><option value="">— Ninguno —</option>';
        foreach ($retos as $r) {
            $html .= '<option value="'.$r->id.'"'.((int) $seleccionado === $r->id ? ' selected' : '').'>'.e($r->nombre).($r->activo ? '' : ' (oculto)').'</option>';
        }
        return $html.'</select>';
    };
@endphp

@section('contenido')
<div class="topbar">
    <div><h1>Portada</h1><p>Los platos del carrusel de la portada (hasta {{ $maximo }}). Rotan solos; usa las flechas para cambiar el orden.</p></div>
    <a href="{{ route('home') }}" target="_blank" class="btn btn-light"><i class="ti ti-external-link"></i> Ver portada</a>
</div>

<div class="alert alert-ok" style="background:#fff7ed;color:#9a3412">
    <i class="ti ti-camera"></i>
    <div><strong>Para que se vean profesionales:</strong> fotos del plato <b>sin texto encima</b>, con buena luz (de día, cerca de una ventana), tomadas desde arriba o en diagonal,
        de al menos <b>1200 px</b>. El plato debe estar centrado: la web recorta los bordes en forma cuadrada.
        Puedes subir fotos de hasta 10 MB: <b>se optimizan solas</b> para que la web cargue rápido.</div>
</div>

@if ($errors->any())
    <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $errors->first() }}</div></div>
@endif

<div class="destacados-grid">
    @foreach ($destacados as $i => $d)
        <form class="card destacado-card" method="POST" action="{{ route('admin.destacados.update', $d) }}" enctype="multipart/form-data">
            @csrf @method('PUT')
            <div class="dc-head">
                <span class="dc-num">{{ $i + 1 }}</span>
                <b>{{ $i === 0 ? 'Primer plato' : 'Plato '.($i + 1) }}</b>
                <span class="switch-wrap"><label style="display:flex;gap:.4rem;align-items:center;font-size:.8rem;color:var(--muted)"><input type="checkbox" name="activo" value="1" @checked($d->activo)> Visible</label></span>
            </div>
            <label @class(['dc-foto', 'recorte' => $d->recorte])>
                <img src="{{ $d->imagen_url }}" style="object-position:{{ $d->imagen_posicion }}" alt="" data-preview>
                <span><i class="ti ti-camera"></i> Cambiar foto</span>
                <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" hidden data-file>
            </label>
            <div class="form-grid" style="grid-template-columns:1fr">
                <div><label>Nombre del plato *</label><input name="titulo" value="{{ $d->titulo }}" maxlength="60" required></div>
                <div><label>Etiqueta</label><input name="etiqueta" value="{{ $d->etiqueta }}" maxlength="30" placeholder="Ej. Plato estrella" list="etiquetas"></div>
                <div><label>Vincular a un reto</label>{!! $selectorRetos($d->reto_id) !!}<small style="color:var(--muted)">Muestra premio, tiempo y botón "Reservar este reto".</small></div>
                <div><label>O mostrar precio de la carta</label><select name="plato_id">{!! $selectorPlatos($d->plato_id) !!}</select></div>
                <div><label style="display:flex;gap:.5rem;align-items:center;font-weight:500"><input type="checkbox" name="recorte" value="1" style="width:auto" @checked($d->recorte)> Imagen sin fondo (PNG recortado): se muestra flotando</label></div>
                <div><label>Encuadre (horizontal% vertical%)</label><input name="imagen_posicion" value="{{ $d->imagen_posicion }}" data-pos placeholder="50% 50%"></div>
            </div>
            <div class="dc-acciones">
                <button class="btn btn-primary btn-sm"><i class="ti ti-device-floppy"></i> Guardar</button>
                <button class="btn btn-light btn-sm" form="subir-{{ $d->id }}" title="Mover antes" @disabled($i === 0)><i class="ti ti-arrow-left"></i></button>
                <button class="btn btn-light btn-sm" form="bajar-{{ $d->id }}" title="Mover después" @disabled($i === $destacados->count() - 1)><i class="ti ti-arrow-right"></i></button>
                <button class="btn btn-bad btn-sm" form="borrar-{{ $d->id }}" title="Eliminar" style="margin-left:auto"><i class="ti ti-trash"></i></button>
            </div>
        </form>
        <form id="subir-{{ $d->id }}" method="POST" action="{{ route('admin.destacados.mover', [$d, 'arriba']) }}" hidden>@csrf @method('PATCH')</form>
        <form id="bajar-{{ $d->id }}" method="POST" action="{{ route('admin.destacados.mover', [$d, 'abajo']) }}" hidden>@csrf @method('PATCH')</form>
        <form id="borrar-{{ $d->id }}" method="POST" action="{{ route('admin.destacados.destroy', $d) }}" onsubmit="return confirm('¿Quitar esta foto de la portada?')" hidden>@csrf @method('DELETE')</form>
    @endforeach

    @if ($destacados->count() < $maximo)
        <form class="card destacado-card nuevo" method="POST" action="{{ route('admin.destacados.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="dc-head"><span class="dc-num"><i class="ti ti-plus"></i></span><b>Añadir plato</b></div>
            <label class="dc-foto vacia">
                <img alt="" data-preview hidden>
                <span><i class="ti ti-cloud-upload"></i> Elegir foto del plato</span>
                <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" hidden required data-file>
            </label>
            <div class="form-grid" style="grid-template-columns:1fr">
                <div><label>Nombre del plato *</label><input name="titulo" value="{{ old('titulo') }}" maxlength="60" placeholder="Ej. Pollo a la brasa" required></div>
                <div><label>Etiqueta</label><input name="etiqueta" value="{{ old('etiqueta', $destacados->isEmpty() ? 'Plato estrella' : '') }}" maxlength="30" placeholder="Ej. El más pedido" list="etiquetas"></div>
                <div><label>Vincular a un reto</label>{!! $selectorRetos(old('reto_id')) !!}<small style="color:var(--muted)">Muestra premio, tiempo y botón "Reservar este reto".</small></div>
                <div><label>O mostrar precio de la carta</label><select name="plato_id">{!! $selectorPlatos(old('plato_id')) !!}</select></div>
                <div><label style="display:flex;gap:.5rem;align-items:center;font-weight:500"><input type="checkbox" name="recorte" value="1" style="width:auto" @checked(old('recorte', true))> Imagen sin fondo (PNG recortado): se muestra flotando</label></div>
                <div><label>Encuadre (horizontal% vertical%)</label><input name="imagen_posicion" value="{{ old('imagen_posicion', '50% 50%') }}" data-pos></div>
            </div>
            <input type="hidden" name="activo" value="1">
            <div class="dc-acciones"><button class="btn btn-primary btn-sm"><i class="ti ti-upload"></i> Subir a la portada</button></div>
        </form>
    @endif
</div>

<datalist id="etiquetas"><option>Plato estrella</option><option>El más pedido</option><option>Recomendado</option><option>Favorito de la casa</option><option>Nuevo</option></datalist>

<p class="mock-note">Usa imágenes PNG sin fondo para que los platos se vean flotando. Mientras no haya platos visibles, la portada muestra el logo del dragón.</p>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.destacado-card').forEach(card => {
    const file = card.querySelector('[data-file]');
    const img = card.querySelector('[data-preview]');
    const pos = card.querySelector('[data-pos]');
    file?.addEventListener('change', () => {
        if (!file.files[0]) return;
        img.src = URL.createObjectURL(file.files[0]);
        img.hidden = false;
        card.querySelector('.dc-foto').classList.remove('vacia');
    });
    pos?.addEventListener('input', () => { img.style.objectPosition = pos.value; });
});
</script>
@endpush
