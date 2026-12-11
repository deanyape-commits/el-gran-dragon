@extends('layouts.admin')

@section('titulo', 'Carta')

@section('contenido')
<div class="topbar">
    <div><h1>Carta</h1><p>Platos del menú normal del restaurante</p></div>
    @if ($actual)
        <a href="{{ route('admin.platos.create', ['categoria' => $actual->id]) }}" class="btn btn-primary"><i class="ti ti-plus"></i> Nuevo plato</a>
    @endif
</div>

<div class="filters">
    <div class="tabs">
        @foreach ($categorias as $c)
            <a href="{{ route('admin.platos.index', ['categoria' => $c->id]) }}" @class(['active' => $actual && $actual->id === $c->id])>{{ $c->nombre }} ({{ $c->platos_count }})</a>
        @endforeach
    </div>
    <form method="POST" action="{{ route('admin.categorias.store') }}" style="display:flex;gap:.4rem">
        @csrf
        <input name="nombre" placeholder="Nueva categoría" style="min-width:180px" required maxlength="40">
        <button class="btn btn-light"><i class="ti ti-plus"></i> Agregar</button>
    </form>
</div>
@error('nombre')<div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>{{ $message }}</div></div>@enderror

@if ($actual)
    <form method="POST" action="{{ route('admin.categorias.update', $actual) }}" class="card cat-editar" enctype="multipart/form-data">
        @csrf @method('PUT')
        <label class="cat-foto" title="Imagen de la categoría">
            @if ($actual->imagen_url)
                <img src="{{ $actual->imagen_url }}" style="object-position:{{ $actual->imagen_posicion }}" alt="" data-cat-preview>
            @else
                <img alt="" data-cat-preview hidden>
                <span class="cat-foto-vacia" data-cat-vacia><i class="ti ti-photo-plus"></i>Imagen</span>
            @endif
            <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" hidden
                   onchange="if(this.files[0]){const i=this.form.querySelector('[data-cat-preview]');i.src=URL.createObjectURL(this.files[0]);i.hidden=false;const v=this.form.querySelector('[data-cat-vacia]');if(v)v.remove();}">
        </label>
        <div><label>Nombre de la categoría</label><input name="nombre" value="{{ $actual->nombre }}" maxlength="40" required></div>
        <div><label>Cómo se ve en la carta</label>
            <select name="estilo">
                @foreach (\App\Models\Categoria::ESTILOS as $clave => $texto)
                    <option value="{{ $clave }}" @selected($actual->estilo === $clave)>{{ $texto }}</option>
                @endforeach
            </select>
        </div>
        <div><label>Orden</label><input type="number" name="orden" min="0" value="{{ $actual->orden }}" style="width:90px"></div>
        <div><label>Encuadre de la foto</label><input name="imagen_posicion" value="{{ $actual->imagen_posicion ?? '50% 50%' }}" placeholder="50% 50%" style="width:110px"
               oninput="const i=this.form.querySelector('[data-cat-preview]');if(i)i.style.objectPosition=this.value"></div>
        @if ($actual->imagen)
            <label class="cat-quitar"><input type="checkbox" name="quitar_imagen" value="1"> Quitar imagen</label>
        @endif
        <button class="btn btn-light"><i class="ti ti-device-floppy"></i> Guardar categoría</button>
        @error('imagen')<span class="field-error" style="width:100%">{{ $message }}</span>@enderror
    </form>
@endif

<div class="card" style="padding:8px">
    @if (! $actual)
        <div class="vacio-msg"><i class="ti ti-tools-kitchen-2"></i>Crea una categoría para empezar a cargar la carta.</div>
    @elseif ($platos->isEmpty())
        <div class="vacio-msg"><i class="ti ti-tools-kitchen-2"></i>Esta categoría no tiene platos todavía.
            <form method="POST" action="{{ route('admin.categorias.destroy', $actual) }}" onsubmit="return confirm('¿Eliminar la categoría {{ $actual->nombre }}?')" style="margin-top:12px">
                @csrf @method('DELETE')
                <button class="btn btn-bad btn-sm"><i class="ti ti-trash"></i> Eliminar categoría</button>
            </form>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead><tr><th></th><th>Plato</th><th>Descripción</th><th>Precio</th><th>Visible</th><th></th></tr></thead>
                <tbody>
                @foreach ($platos as $p)
                    <tr>
                        <td><i class="ti ti-{{ $p->icono }}" style="font-size:1.4rem;color:var(--accent)"></i></td>
                        <td><b>{{ $p->nombre }}</b>@if ($p->grupo)<br><small style="color:var(--muted)">{{ $p->grupo }}</small>@endif</td>
                        <td style="white-space:normal;color:var(--muted)">{{ $p->descripcion }}</td>
                        <td>
                            @if ($p->tiene_dos_precios)
                                <small style="color:var(--muted)">{{ $p->precio_etiqueta }}</small> {{ soles($p->precio) }}<br>
                                <small style="color:var(--muted)">{{ $p->precio_2_etiqueta }}</small> {{ soles($p->precio_2) }}
                            @else
                                {{ $p->precio_texto }}
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.platos.toggle', $p) }}" class="inline">
                                @csrf @method('PATCH')
                                <button class="switch-btn" title="Mostrar u ocultar"><span class="switch {{ $p->visible ? '' : 'off' }}"></span></button>
                            </form>
                        </td>
                        <td class="actions">
                            <a href="{{ route('admin.platos.edit', $p) }}" class="btn btn-light btn-sm" title="Editar"><i class="ti ti-pencil"></i></a>
                            <form method="POST" action="{{ route('admin.platos.destroy', $p) }}" onsubmit="return confirm('¿Eliminar {{ $p->nombre }}?')" class="inline">
                                @csrf @method('DELETE')
                                <button class="btn btn-bad btn-sm" title="Eliminar"><i class="ti ti-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
<p class="mock-note">Los platos con precio 0 se muestran como "Consultar" en la web.</p>
@endsection
