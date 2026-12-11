@extends('layouts.publico')

@section('titulo', 'Libro de Reclamaciones — El Gran Dragón')

@php
    $campo = fn ($n) => $errors->has($n) ? 'is-invalid' : '';
@endphp

@section('contenido')
<header class="legal-hero">
  <div class="container">
    <div class="crumbs"><a href="{{ route('home') }}">Inicio</a><i class="ti ti-chevron-right"></i><span>Libro de Reclamaciones</span></div>
    <h1><i class="ti ti-book-2"></i> Libro de Reclamaciones</h1>
    <p>Conforme al Código de Protección y Defensa del Consumidor (Ley N.° 29571), ponemos a tu disposición nuestro Libro de Reclamaciones virtual.</p>
  </div>
</header>

<div class="container" style="padding:50px 0 90px;max-width:900px">
  <div class="callout"><i class="ti ti-info-circle"></i><div>Al enviar el formulario recibirás una copia de tu hoja de reclamación en tu correo. Responderemos en un plazo <strong>no mayor a 15 días hábiles</strong>.</div></div>

  @if ($errors->any())
    <div class="alert alert-error"><i class="ti ti-alert-circle"></i><div>Revisa los datos marcados en rojo.</div></div>
  @endif

  <form class="lr-form" method="POST" action="{{ route('reclamos.store') }}" novalidate>
    @csrf
    <div class="lr-head">
      <div>
        <div class="num">Hoja de reclamación N.° {{ $siguiente }}</div>
        <p style="color:var(--muted)">Fecha: {{ now()->format('d/m/Y') }}</p>
      </div>
      <div style="text-align:right;font-size:.85rem">
        <b>{{ $ajustes['razon_social'] ?: 'El Gran Dragón' }}</b><br>
        <span style="color:var(--muted)">
          @if ($ajustes['ruc'])RUC {{ $ajustes['ruc'] }}@endif
          @if ($ajustes['ruc'] && $ajustes['direccion']) · @endif
          {{ $ajustes['direccion'] }}
        </span>
      </div>
    </div>

    {{-- 1 --}}
    <div class="lr-section">
      <h3><span>1</span>Identificación del consumidor reclamante</h3>
      <div class="lr-grid">
        <div><label for="nombres">Nombres *</label><input id="nombres" name="nombres" value="{{ old('nombres') }}" class="{{ $campo('nombres') }}" maxlength="80">@error('nombres')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div><label for="apellidos">Apellidos *</label><input id="apellidos" name="apellidos" value="{{ old('apellidos') }}" class="{{ $campo('apellidos') }}" maxlength="80">@error('apellidos')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div><label for="tipo_documento">Tipo de documento *</label>
          <select id="tipo_documento" name="tipo_documento" class="{{ $campo('tipo_documento') }}">
            @foreach (['DNI', 'Carné de extranjería', 'Pasaporte'] as $td)
              <option @selected(old('tipo_documento') === $td)>{{ $td }}</option>
            @endforeach
          </select>
        </div>
        <div><label for="numero_documento">N.° de documento *</label><input id="numero_documento" name="numero_documento" value="{{ old('numero_documento') }}" class="{{ $campo('numero_documento') }}" maxlength="20">@error('numero_documento')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="full"><label for="domicilio">Domicilio *</label><input id="domicilio" name="domicilio" value="{{ old('domicilio') }}" class="{{ $campo('domicilio') }}" maxlength="200">@error('domicilio')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div><label for="telefono">Teléfono *</label><input id="telefono" name="telefono" value="{{ old('telefono') }}" class="{{ $campo('telefono') }}" maxlength="20">@error('telefono')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div><label for="email">Correo electrónico *</label><input type="email" id="email" name="email" value="{{ old('email') }}" class="{{ $campo('email') }}" maxlength="120">@error('email')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="full"><label style="display:flex;gap:.6rem;font-weight:400;color:var(--muted)"><input type="checkbox" name="es_menor" value="1" style="width:auto;accent-color:var(--accent)" @checked(old('es_menor')) onchange="document.getElementById('menor').style.display=this.checked?'grid':'none'"> Soy menor de edad (se requieren los datos del padre, madre o apoderado)</label></div>
      </div>
      <div class="lr-grid" id="menor" style="display:{{ old('es_menor') ? 'grid' : 'none' }};margin-top:14px">
        <div><label for="apoderado_nombre">Nombre del padre, madre o apoderado *</label><input id="apoderado_nombre" name="apoderado_nombre" value="{{ old('apoderado_nombre') }}" class="{{ $campo('apoderado_nombre') }}">@error('apoderado_nombre')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div><label for="apoderado_documento">N.° de documento *</label><input id="apoderado_documento" name="apoderado_documento" value="{{ old('apoderado_documento') }}" class="{{ $campo('apoderado_documento') }}">@error('apoderado_documento')<span class="field-error">{{ $message }}</span>@enderror</div>
      </div>
    </div>

    {{-- 2 --}}
    <div class="lr-section">
      <h3><span>2</span>Identificación del bien contratado</h3>
      <div class="lr-grid">
        <div><label for="bien_tipo">Tipo *</label>
          <select id="bien_tipo" name="bien_tipo">
            <option value="servicio" @selected(old('bien_tipo') === 'servicio')>Servicio (reto, atención)</option>
            <option value="producto" @selected(old('bien_tipo') === 'producto')>Producto (plato, bebida)</option>
          </select>
        </div>
        <div><label for="monto_reclamado">Monto reclamado (S/)</label><input id="monto_reclamado" name="monto_reclamado" value="{{ old('monto_reclamado') }}" inputmode="decimal" placeholder="0.00" class="{{ $campo('monto_reclamado') }}">@error('monto_reclamado')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="full"><label for="bien_descripcion">Descripción *</label><input id="bien_descripcion" name="bien_descripcion" value="{{ old('bien_descripcion') }}" placeholder="Ej. Reto Hamburguesa Extrema del 05/12/2026" class="{{ $campo('bien_descripcion') }}" maxlength="200">@error('bien_descripcion')<span class="field-error">{{ $message }}</span>@enderror</div>
      </div>
    </div>

    {{-- 3 --}}
    <div class="lr-section">
      <h3><span>3</span>Detalle de la reclamación y pedido del consumidor</h3>
      <div class="tipo" style="margin-bottom:14px">
        <label><input type="radio" name="tipo" value="reclamo" @checked(old('tipo', 'reclamo') === 'reclamo')><div><b>Reclamo</b><small>Disconformidad relacionada con los productos o servicios.</small></div></label>
        <label><input type="radio" name="tipo" value="queja" @checked(old('tipo') === 'queja')><div><b>Queja</b><small>Disconformidad no relacionada con los productos o servicios, o malestar con la atención al público.</small></div></label>
      </div>
      <div class="lr-grid">
        <div class="full"><label for="detalle">Detalle *</label><textarea id="detalle" name="detalle" placeholder="Describe lo ocurrido" class="{{ $campo('detalle') }}" maxlength="3000">{{ old('detalle') }}</textarea>@error('detalle')<span class="field-error">{{ $message }}</span>@enderror</div>
        <div class="full"><label for="pedido">Pedido *</label><textarea id="pedido" name="pedido" placeholder="¿Qué solución esperas?" class="{{ $campo('pedido') }}" maxlength="2000">{{ old('pedido') }}</textarea>@error('pedido')<span class="field-error">{{ $message }}</span>@enderror</div>
      </div>
    </div>

    {{-- 4 --}}
    <div class="lr-section">
      <h3><span>4</span>Observaciones y acciones adoptadas por el proveedor</h3>
      <div class="lr-dato"><small>Uso exclusivo del restaurante</small>Se completará al responder tu reclamación.</div>
    </div>

    <div>
      <label style="display:flex;gap:.6rem;font-size:.85rem;color:var(--muted)"><input type="checkbox" name="acepta_datos" value="1" style="accent-color:var(--accent)" @checked(old('acepta_datos'))> Declaro que los datos consignados son correctos y acepto el tratamiento de mis datos según la <a href="{{ route('privacidad') }}" class="link" target="_blank">política de privacidad</a>.</label>
      @error('acepta_datos')<span class="field-error">{{ $message }}</span>@enderror
    </div>

    <div class="callout" style="margin:0"><i class="ti ti-scale"></i><div style="font-size:.8rem">La formulación del reclamo no impide acudir a otras vías de solución de controversias ni es requisito previo para interponer una denuncia ante el INDECOPI. El proveedor debe responder el reclamo o queja en un plazo no mayor a quince (15) días hábiles.</div></div>

    <button type="submit" class="btn btn-primary" style="justify-self:start"><i class="ti ti-send"></i> Enviar hoja de reclamación</button>
  </form>
</div>
@endsection
