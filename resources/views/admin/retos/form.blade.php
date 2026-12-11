@extends('layouts.admin')

@php
    $editando = $reto->exists;
    $cls = fn ($n) => $errors->has($n) ? 'is-invalid' : '';
    $diasSel = array_map('intval', old('dias', $reto->dias ?? []));
@endphp

@section('titulo', $editando ? 'Editar reto' : 'Nuevo reto')

@section('contenido')
<form method="POST" action="{{ $editando ? route('admin.retos.update', $reto) : route('admin.retos.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($editando) @method('PUT') @endif

    <div class="topbar">
        <div><h1>{{ $editando ? 'Editar reto' : 'Nuevo reto' }}</h1><p>{{ $editando ? $reto->nombre : 'Completa los datos del nuevo desafío' }}</p></div>
        <div style="display:flex;gap:.5rem">
            <a href="{{ route('admin.retos.index') }}" class="btn btn-light">Cancelar</a>
            <button class="btn btn-primary"><i class="ti ti-device-floppy"></i> Guardar</button>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>Revisa los campos marcados.</div></div>
    @endif

    <div class="card">
        <div class="form-grid">
            <div><label>Nombre del reto *</label><input name="nombre" value="{{ old('nombre', $reto->nombre) }}" class="{{ $cls('nombre') }}">@error('nombre')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Modalidad *</label>
                <select name="modalidad">
                    @foreach (\App\Models\Reto::MODALIDADES as $k => $v)
                        <option value="{{ $k }}" @selected(old('modalidad', $reto->modalidad) === $k)>{{ $v }}</option>
                    @endforeach
                </select>
            </div>
            <div><label>Costo de inscripción (S/) *</label><input name="inscripcion" id="inscripcion" value="{{ old('inscripcion', $reto->inscripcion ? (float) $reto->inscripcion : '') }}" inputmode="decimal" class="{{ $cls('inscripcion') }}" oninput="calcularPagos()">@error('inscripcion')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Forma de pago (automática)</label>
                <div class="datos" style="grid-template-columns:1fr 1fr">
                    <div><small>Adelanto al reservar (50%)</small><b id="calc-adelanto">—</b></div>
                    <div><small>Saldo al llegar (50%)</small><b id="calc-saldo">—</b></div>
                </div>
            </div>
            <div><label>Tiempo límite *</label><input name="tiempo" value="{{ old('tiempo', $reto->tiempo) }}" placeholder="Ej. 10 a 12 min" class="{{ $cls('tiempo') }}">@error('tiempo')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Premio (S/) *</label><input name="premio" value="{{ old('premio', $reto->premio ? (float) $reto->premio : '') }}" inputmode="decimal" class="{{ $cls('premio') }}">@error('premio')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Participantes *</label><input name="participantes" value="{{ old('participantes', $reto->participantes) }}" placeholder="Ej. 1, 2 o 3 a 4" class="{{ $cls('participantes') }}">@error('participantes')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div><label>Etiqueta sobre la foto</label><input name="etiqueta" value="{{ old('etiqueta', $reto->etiqueta) }}" placeholder="Ej. Individual, Picante" class="{{ $cls('etiqueta') }}">@error('etiqueta')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="full"><label>Descripción corta (se ve en la tarjeta)</label><textarea name="descripcion" class="{{ $cls('descripcion') }}">{{ old('descripcion', $reto->descripcion) }}</textarea>@error('descripcion')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="full"><label>Reglas (una por línea, se muestran en las bases)</label><textarea name="reglas" style="min-height:120px" class="{{ $cls('reglas') }}">{{ old('reglas', $reto->reglas) }}</textarea>@error('reglas')<span class="field-error">{{ $message }}</span>@enderror</div>
            <div class="full"><label>Días disponibles <span class="opcional">· si no marcas ninguno, el reto se muestra como "Muy pronto" y no se puede reservar</span></label>
                <div class="days">
                    @foreach (dias_semana(true) as $num => $nombre)
                        <label><input type="checkbox" name="dias[]" value="{{ $num }}" @checked(in_array($num, $diasSel, true))><span>{{ $nombre }}</span></label>
                    @endforeach
                </div>
                @error('dias')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="full"><label>Imagen del reto {{ $editando ? '' : '*' }}</label>
                <div class="dropzone">
                    <img class="preview-img" id="preview" src="{{ $reto->imagen_url }}" style="object-position:{{ old('imagen_posicion', $reto->imagen_posicion ?? '50% 50%') }}" alt="">
                    <div>
                        <input type="file" name="imagen" accept="image/jpeg,image/png,image/webp" onchange="if(this.files[0]){document.getElementById('preview').src=URL.createObjectURL(this.files[0])}">
                        <br><small style="color:var(--muted)">Recomendado: foto del plato sin texto, mínimo 1200 px. Hasta 10 MB: se optimiza sola al guardarla.</small>
                        @error('imagen')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                </div>
            </div>
            <div><label>Encuadre de la foto (horizontal% vertical%)</label><input name="imagen_posicion" value="{{ old('imagen_posicion', $reto->imagen_posicion ?? '50% 50%') }}" placeholder="50% 50%" class="{{ $cls('imagen_posicion') }}" oninput="document.getElementById('preview').style.objectPosition=this.value">@error('imagen_posicion')<span class="field-error">Usa el formato 50% 50%</span>@enderror</div>
            <div><label>Orden en la web</label><input name="orden" type="number" min="0" value="{{ old('orden', $reto->orden) }}"></div>
            <div class="full"><label style="display:flex;gap:.5rem;align-items:center;font-weight:500"><input type="checkbox" name="activo" value="1" style="width:auto" @checked(old('activo', $reto->activo))> Mostrar este reto en la web</label></div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    function calcularPagos() {
        const total = parseFloat((document.getElementById('inscripcion').value || '').replace(',', '.'));
        const fmt = n => 'S/ ' + n.toLocaleString('es-PE', { minimumFractionDigits: n % 1 ? 2 : 0, maximumFractionDigits: 2 });
        const ok = !isNaN(total) && total >= 0;
        const mitad = ok ? Math.round(total * 50) / 100 : 0;
        document.getElementById('calc-adelanto').textContent = ok ? fmt(mitad) : '—';
        document.getElementById('calc-saldo').textContent = ok ? fmt(total - mitad) : '—';
    }
    calcularPagos();
</script>
@endpush

@if ($editando)
    <form method="POST" action="{{ route('admin.retos.destroy', $reto) }}" onsubmit="return confirm('¿Eliminar este reto definitivamente?')" style="margin-top:16px">
        @csrf @method('DELETE')
        <button class="btn btn-bad"><i class="ti ti-trash"></i> Eliminar reto</button>
    </form>
@endif
@endsection
