@extends('layouts.publico')

@section('titulo', 'Reservar reto — El Gran Dragón')
@section('descripcion', 'Reserva tu reto en El Gran Dragón: elige fecha y hora, paga el 50% de adelanto y prepárate para vencer al Dragón.')

@php
    $whatsapp = implode(' ', str_split($ajustes['whatsapp'], 3));
    $horaInicio = hora_ampm(str_pad($ajustes['hora_inicio_retos'], 2, '0', STR_PAD_LEFT).':00');
    $horaFin = hora_ampm(str_pad($ajustes['hora_fin_retos'] % 24, 2, '0', STR_PAD_LEFT).':00');
    $anticipacion = (int) $ajustes['anticipacion_dias'];
    $diasTxt = $anticipacion === 1 ? '1 día' : $anticipacion.' días';
@endphp

@section('contenido')
<header class="legal-hero reserva-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Inicio</a><i class="ti ti-chevron-right"></i><span>Reservar reto</span></div>
        <h1>Reserva tu reto</h1>
        <p>Elige tu desafío, separa tu hora y paga solo el 50%. El resto lo pagas al llegar.</p>
        <ol class="progreso-pasos" aria-label="Pasos de la reserva">
            <li class="activo"><span>1</span> Reto, fecha y hora</li>
            <li><span>2</span> Tus datos</li>
            <li><span>3</span> Adelanto</li>
        </ol>
    </div>
</header>

<section class="reservar-page">
    <div class="container checkout">

        {{-- ============ FORMULARIO ============ --}}
        <form class="form" method="POST" action="{{ route('reservas.store') }}" enctype="multipart/form-data" id="form-reserva"
              data-disponibilidad="{{ route('reservas.disponibilidad') }}" novalidate>
            @csrf
            @if ($errors->any())
                <div class="full alert alert-error"><i class="ti ti-alert-circle"></i><div>Revisa los datos marcados en rojo.</div></div>
            @endif

            <div class="full paso-titulo" data-paso="1"><span>1</span> Tu reto</div>
            <div class="full">
                <label for="reto_id">Reto *</label>
                <select id="reto_id" name="reto_id" @class(['is-invalid' => $errors->has('reto_id')]) required>
                    @foreach ($retos as $reto)
                        <option value="{{ $reto->id }}"
                                data-nombre="{{ $reto->nombre }}"
                                data-img="{{ $reto->imagen_url }}"
                                data-pos="{{ $reto->imagen_posicion }}"
                                data-tiempo="{{ $reto->tiempo }}"
                                data-premio="{{ soles($reto->premio) }}"
                                data-inscripcion="{{ soles($reto->inscripcion) }}"
                                data-adelanto="{{ soles($reto->adelanto) }}"
                                data-saldo="{{ soles($reto->inscripcion - $reto->adelanto) }}"
                                data-dias='@json(array_map('intval', $reto->dias))'
                                data-dias-texto="{{ $reto->dias_texto }}"
                                @selected($elegido && $elegido->id === $reto->id)>
                            {{ $reto->nombre }} — {{ soles($reto->inscripcion) }}
                        </option>
                    @endforeach
                </select>
                @error('reto_id')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="full">
                <label for="fecha">Fecha *</label>
                <div class="fechas-chips" id="fechas-chips" aria-label="Próximas fechas disponibles"></div>
                <input type="date" id="fecha" name="fecha" value="{{ old('fecha') }}" min="{{ $fechaMinima }}" @class(['is-invalid' => $errors->has('fecha')]) required>
                <span class="field-error" id="fecha-error">@error('fecha'){{ $message }}@enderror</span>
            </div>
            <div class="full">
                <label>Hora *</label>
                <div class="horas-chips" id="horas-chips">
                    @foreach ($horas as $hora)
                        <label class="hora-chip">
                            <input type="radio" name="hora" value="{{ $hora }}" @checked(old('hora') === $hora) required>
                            <span><b>{{ hora_ampm($hora) }}</b><small data-cupos></small></span>
                        </label>
                    @endforeach
                </div>
                <span class="form-hint" id="horas-msg">Elige una fecha para ver las horas libres.</span>
                @error('hora')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="full paso-titulo" data-paso="2"><span>2</span> Tus datos</div>
            <div>
                <label for="nombres">Nombre *</label>
                <input id="nombres" name="nombres" value="{{ old('nombres') }}" placeholder="Ej. Juan" autocomplete="given-name" @class(['is-invalid' => $errors->has('nombres')]) required maxlength="80">
                @error('nombres')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="apellidos">Apellidos *</label>
                <input id="apellidos" name="apellidos" value="{{ old('apellidos') }}" placeholder="Ej. Pérez Quispe" autocomplete="family-name" @class(['is-invalid' => $errors->has('apellidos')]) required maxlength="80">
                @error('apellidos')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="celular">Celular / WhatsApp *</label>
                <input id="celular" name="celular" value="{{ old('celular') }}" placeholder="9XXXXXXXX" inputmode="numeric" autocomplete="tel-national" maxlength="9" @class(['is-invalid' => $errors->has('celular')]) required>
                @error('celular')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div>
                <label for="dni">DNI (opcional)</label>
                <input id="dni" name="dni" value="{{ old('dni') }}" placeholder="12345678" inputmode="numeric" maxlength="8" @class(['is-invalid' => $errors->has('dni')])>
                @error('dni')<span class="field-error">{{ $message }}</span>@enderror
            </div>

            <div class="full paso-titulo" data-paso="3"><span>3</span> Tu adelanto (50%)</div>
            <div class="full form-nota"><i class="ti ti-info-circle"></i> Paga el adelanto con los datos del resumen <span class="solo-movil">de abajo</span><span class="solo-pc">de la derecha</span> y sube tu comprobante.</div>
            <div class="full">
                <label>¿Cómo pagaste el adelanto? *</label>
                <div class="metodos">
                    @foreach ($metodosAdelanto as $clave => $texto)
                        <label><input type="radio" name="adelanto_metodo" value="{{ $clave }}" @checked(old('adelanto_metodo', 'yape') === $clave)>
                            <i class="ti ti-{{ $clave === 'transferencia' ? 'building-bank' : 'device-mobile' }}"></i> {{ $texto }}</label>
                    @endforeach
                </div>
                @error('adelanto_metodo')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="full">
                <label>Comprobante de pago *</label>
                <label @class(['upload', 'is-invalid' => $errors->has('comprobante')]) id="upload">
                    <input type="file" name="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf" required>
                    <span class="upload-vacio">
                        <i class="ti ti-cloud-upload"></i>
                        <span>Arrastra tu captura o voucher aquí o <b>selecciona un archivo</b></span>
                        <small>JPG, PNG o PDF · máximo 5 MB</small>
                    </span>
                    <span class="upload-lleno" hidden>
                        <img alt="" id="upload-img">
                        <i class="ti ti-file-type-pdf" id="upload-pdf" hidden></i>
                        <span><b id="upload-nombre"></b><small>Toca para cambiar el archivo</small></span>
                    </span>
                </label>
                @error('comprobante')<span class="field-error">{{ $message }}</span>@enderror
                @if ($errors->any() && ! $errors->has('comprobante'))<span class="form-hint">Por seguridad, vuelve a adjuntar tu comprobante.</span>@endif
            </div>

            <div class="full checks">
                <label class="check"><input type="checkbox" name="acepta_bases" value="1" @checked(old('acepta_bases'))> He leído y acepto las <a href="{{ route('bases') }}" class="link" target="_blank">bases y condiciones de los retos</a>. *</label>
                @error('acepta_bases')<span class="field-error">{{ $message }}</span>@enderror
                <label class="check"><input type="checkbox" name="acepta_privacidad" value="1" @checked(old('acepta_privacidad'))> Acepto el tratamiento de mis datos según la <a href="{{ route('privacidad') }}" class="link" target="_blank">política de privacidad</a>. *</label>
                @error('acepta_privacidad')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="full"><button type="submit" class="btn btn-primary btn-lg btn-block" id="btn-reservar"><i class="ti ti-send"></i> Enviar reserva</button></div>
            <p class="full form-seguro"><i class="ti ti-lock"></i> Tus datos y tu comprobante solo los ve el restaurante.</p>
        </form>

        {{-- ============ RESUMEN ============ --}}
        <aside class="resumen-reserva">
            <div class="rr-card">
                <div class="rr-img">
                    <img id="rr-img" src="{{ $elegido?->imagen_url }}" style="object-position:{{ $elegido?->imagen_posicion }}" alt="">
                    <span class="premio-flotante"><small>Premio</small><span id="rr-premio">{{ $elegido ? soles($elegido->premio) : '' }}</span></span>
                </div>
                <div class="rr-body">
                    <small class="rr-label">Tu reto</small>
                    <h3 id="rr-nombre">{{ $elegido?->nombre }}</h3>
                    <div class="rr-linea"><span><i class="ti ti-stopwatch"></i> Tiempo</span><b id="rr-tiempo">{{ $elegido?->tiempo }}</b></div>
                    <div class="rr-linea"><span><i class="ti ti-calendar"></i> Fecha</span><b id="rr-fecha">Por elegir</b></div>
                    <div class="rr-linea"><span><i class="ti ti-clock"></i> Hora</span><b id="rr-hora">Por elegir</b></div>
                    <hr>
                    <div class="rr-linea"><span>Inscripción</span><b id="rr-inscripcion">{{ $elegido ? soles($elegido->inscripcion) : '' }}</b></div>
                    <div class="rr-linea destacado"><span>Pagas ahora (50%)</span><b id="monto">{{ $elegido ? soles($elegido->adelanto) : '' }}</b></div>
                    <div class="rr-linea"><span>Pagas al llegar (50%)</span><b id="saldo">{{ $elegido ? soles($elegido->inscripcion - $elegido->adelanto) : '' }}</b></div>
                </div>
            </div>

            <div class="rr-card rr-pago">
                <small class="rr-label">Datos para el adelanto</small>
                <div class="rr-metodo">
                    <img src="{{ asset('img/yape.jpg') }}" alt="Yape" class="logo-pago yape" width="44" height="44"><img src="{{ asset('img/plin.jpg') }}" alt="Plin" class="logo-pago plin" width="44" height="44">
                    <div class="banco-datos">
                        <div><small>Número</small><b>{{ $whatsapp }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['whatsapp'] }}" aria-label="Copiar número"><i class="ti ti-copy"></i></button></div>
                        @if ($ajustes['yape_titular'])<div><small>A nombre de</small><b>{{ $ajustes['yape_titular'] }}</b></div>@endif
                    </div>
                </div>
                @isset($metodosAdelanto['transferencia'])
                    <div class="rr-metodo">
                        <span class="pill transf"><i class="ti ti-building-bank"></i> {{ $ajustes['banco_nombre'] }}</span>
                        <div class="banco-datos">
                            <div><small>N.° de cuenta</small><b>{{ $ajustes['banco_cuenta'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['banco_cuenta'] }}" aria-label="Copiar cuenta"><i class="ti ti-copy"></i></button></div>
                            @if ($ajustes['banco_cci'])<div><small>CCI</small><b>{{ $ajustes['banco_cci'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['banco_cci'] }}" aria-label="Copiar CCI"><i class="ti ti-copy"></i></button></div>@endif
                            @if ($ajustes['banco_titular'])<div><small>Titular</small><b>{{ $ajustes['banco_titular'] }}</b></div>@endif
                        </div>
                    </div>
                @endisset
            </div>

            @php $localRetos = \App\Models\Ajuste::localRetos(); @endphp
            @if ($localRetos['direccion'])
                <div class="rr-card rr-lugar">
                    <small class="rr-label">Dónde es el reto</small>
                    <b><i class="ti ti-building-store"></i> {{ $localRetos['nombre'] }}</b>
                    <span>{{ $localRetos['direccion'] }}</span>
                    @if (\App\Models\Ajuste::variosLocales())<small class="rr-aviso"><i class="ti ti-info-circle"></i> Los retos se hacen solo en este local.</small>@endif
                    @if ($localRetos['maps_url'])<a href="{{ $localRetos['maps_url'] }}" target="_blank" rel="noopener" class="link"><i class="ti ti-map-2"></i> Cómo llegar</a>@endif
                </div>
            @endif

            <ul class="rr-info">
                <li><i class="ti ti-calendar-check"></i> Reserva con {{ $diasTxt }} de anticipación.</li>
                <li><i class="ti ti-clock"></i> Retos de {{ $horaInicio }} a {{ $horaFin }}.</li>
                <li><i class="ti ti-brand-whatsapp"></i> Te confirmamos por WhatsApp.</li>
                <li><i class="ti ti-help-circle"></i> ¿Dudas? <a href="{{ whatsapp_url(null, 'Hola, tengo una duda sobre cómo reservar un reto') }}" target="_blank" rel="noopener" class="link">Escríbenos</a></li>
            </ul>
        </aside>
    </div>
</section>
@endsection
