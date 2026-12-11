@extends('layouts.admin')

@php
    $editando = $plato->exists;
    $cls = fn ($n) => $errors->has($n) ? 'is-invalid' : '';
@endphp

@section('titulo', $editando ? 'Editar plato' : 'Nuevo plato')

@section('contenido')
<form method="POST" action="{{ $editando ? route('admin.platos.update', $plato) : route('admin.platos.store') }}">
    @csrf
    @if ($editando) @method('PUT') @endif

    <div class="topbar">
        <div><h1>{{ $editando ? 'Editar plato' : 'Nuevo plato' }}</h1><p>{{ $editando ? $plato->nombre : 'Agrega un plato a la carta' }}</p></div>
        <div style="display:flex;gap:.5rem">
            <a href="{{ route('admin.platos.index', ['categoria' => $plato->categoria_id]) }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Guardar</button>
        </div>
    </div>

    <div class="card">
        <div class="form-grid">
            <div><label>Nombre *</label><input name="nombre" value="{{ old('nombre', $plato->nombre) }}" class="{{ $cls('nombre') }}" maxlength="80">@error('nombre')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Categoría *</label>
                <select name="categoria_id" class="{{ $cls('categoria_id') }}">
                    @foreach ($categorias as $c)
                        <option value="{{ $c->id }}" @selected(old('categoria_id', $plato->categoria_id) == $c->id)>{{ $c->nombre }}</option>
                    @endforeach
                </select>
                @error('categoria_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="full"><label>Descripción</label><input name="descripcion" value="{{ old('descripcion', $plato->descripcion) }}" maxlength="200" class="{{ $cls('descripcion') }}">@error('descripcion')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Subgrupo (opcional)</label>
                <input name="grupo" value="{{ old('grupo', $plato->grupo) }}" maxlength="60" list="grupos" placeholder="Ej. Gaseosas, Porciones">
                <datalist id="grupos">
                    @foreach (\App\Models\Plato::whereNotNull('grupo')->distinct()->orderBy('grupo')->pluck('grupo') as $g)<option>{{ $g }}</option>@endforeach
                </datalist>
                <small style="color:var(--muted)">Aparece como subtítulo dentro de la pestaña.</small>
            </div>
            <div><label>Orden</label><input type="number" name="orden" min="0" value="{{ old('orden', $plato->orden) }}"></div>

            <div class="full" style="border-top:1px solid var(--border);padding-top:14px"><b>Precio</b> <small style="color:var(--muted)">· Pon 0 para mostrar "Consultar". Usa el segundo precio para opciones como Sin chaufa / Con chaufa o 1 L / 1/2 L.</small></div>
            <div><label>Precio (S/) *</label><input name="precio" value="{{ old('precio', $plato->precio !== null ? (float) $plato->precio : '') }}" inputmode="decimal" class="{{ $cls('precio') }}">@error('precio')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Etiqueta del precio</label><input name="precio_etiqueta" value="{{ old('precio_etiqueta', $plato->precio_etiqueta) }}" maxlength="20" placeholder="Ej. Sin chaufa" class="{{ $cls('precio_etiqueta') }}">@error('precio_etiqueta')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Segundo precio (S/, opcional)</label><input name="precio_2" value="{{ old('precio_2', $plato->precio_2 !== null ? (float) $plato->precio_2 : '') }}" inputmode="decimal" class="{{ $cls('precio_2') }}">@error('precio_2')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Etiqueta del segundo precio</label><input name="precio_2_etiqueta" value="{{ old('precio_2_etiqueta', $plato->precio_2_etiqueta) }}" maxlength="20" placeholder="Ej. Con chaufa" class="{{ $cls('precio_2_etiqueta') }}">@error('precio_2_etiqueta')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="full"><label>Ícono</label>
                <div class="icono-opt">
                    @foreach (\App\Models\Plato::ICONOS as $icono => $nombre)
                        <label title="{{ $nombre }}"><input type="radio" name="icono" value="{{ $icono }}" @checked(old('icono', $plato->icono) === $icono)><i class="ti ti-{{ $icono }}"></i></label>
                    @endforeach
                </div>
            </div>
            <div class="full"><label style="display:flex;gap:.5rem;align-items:center;font-weight:500"><input type="checkbox" name="visible" value="1" style="width:auto" @checked(old('visible', $plato->visible))> Mostrar en la carta</label></div>
        </div>
    </div>
</form>
@endsection
