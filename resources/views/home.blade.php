@extends('layouts.publico')

@php
    $whatsapp = implode(' ', str_split($ajustes['whatsapp'], 3));
    $horaInicio = hora_ampm(str_pad($ajustes['hora_inicio_retos'], 2, '0', STR_PAD_LEFT).':00');
    $horaFin = hora_ampm(str_pad($ajustes['hora_fin_retos'] % 24, 2, '0', STR_PAD_LEFT).':00');
    $anticipacion = (int) $ajustes['anticipacion_dias'];
    $diasTxt = $anticipacion === 1 ? '1 día' : $anticipacion.' días';
    $enEquipo = $retos->whereIn('modalidad', ['pareja', 'grupal'])->pluck('nombre');

    $retosJson = $retos->map(fn ($r) => [
        'id' => $r->id,
        'nombre' => $r->nombre,
        'imagen' => $r->imagen_url,
        'pos' => $r->imagen_posicion,
        'etiqueta' => $r->etiqueta,
        'descripcion' => $r->descripcion,
        'reglas' => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $r->reglas)))),
        'tiempo' => $r->tiempo,
        'segundos' => $r->segundos_limite,
        'inscripcion' => soles($r->inscripcion),
        'adelanto' => soles($r->adelanto),
        'saldo' => soles($r->inscripcion - $r->adelanto),
        'premio' => soles($r->premio),
        'participantes' => $r->participantes,
        'modalidad' => \App\Models\Reto::MODALIDADES[$r->modalidad] ?? '',
        'dias' => $r->dias_publico,
        'reservable' => $r->tiene_dias,
    ])->values();

    $titulo = ['El', 'Gran'];
@endphp

@section('contenido')

{{-- ============ HERO ============ --}}
<header class="hero">
    <canvas id="brasas" aria-hidden="true"></canvas>
    <div class="container">
        <div>
            @if ($sesion)
                <span class="live {{ $sesion['en_vivo'] ? 'on' : '' }}"><span class="dot"></span>{{ $sesion['texto'] }}</span>
            @else
                <span class="chip"><i class="ti ti-flame"></i> Retos extremos de comida</span>
            @endif
            <h1 class="display">
                @foreach ($titulo as $i => $palabra)<span class="w" style="--d:{{ $i * 70 }}ms">{{ $palabra }}</span> @endforeach
                <span class="w fire" style="--d:{{ count($titulo) * 70 }}ms">Dragón</span>
                <span class="h1-sub w" style="--d:{{ (count($titulo) + 1) * 70 }}ms">Pollos a la brasa y parrillas</span>
            </h1>
            <p class="lead">Termina el plato antes de que suene la alarma y llévate hasta <strong>{{ soles($premioMaximo) }}</strong> en efectivo. Hamburguesas, alitas picantes y salchipapas extremas para los más valientes.</p>
            <div class="cta">
                <a href="{{ route('reservas.create') }}" class="btn btn-primary btn-lg"><i class="ti ti-flame"></i> Reservar mi reto</a>
                <a href="#retos" class="btn btn-ghost btn-lg">Ver los retos</a>
            </div>
            <div class="hero-stats">
                <div><strong data-contar="{{ $retos->count() }}">{{ $retos->count() }}</strong><span>Retos activos</span></div>
                <div><strong data-contar="{{ (int) $premioMaximo }}" data-prefijo="S/">S/{{ number_format($premioMaximo) }}</strong><span>Premio máximo</span></div>            </div>
        </div>
        @if ($destacados->isNotEmpty() && $destacados->every(fn ($d) => $d->recorte))
            {{-- Portada: carrusel de platos (PNG sin fondo) --}}
            <div class="hero-visual carrusel" data-carrusel aria-roledescription="carrusel" aria-label="Nuestros platos">
                <div class="anillo" aria-hidden="true"></div>
                <div class="carrusel-pista">
                    @foreach ($destacados as $i => $d)
                        <img class="carrusel-img {{ $i === 0 ? 'activa' : '' }}" src="{{ $d->imagen_url }}" alt="{{ $d->titulo }}"
                             aria-hidden="{{ $i === 0 ? 'false' : 'true' }}" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                    @endforeach
                </div>
                @if ($destacados->count() > 1)
                    <button type="button" class="carrusel-flecha prev" aria-label="Plato anterior"><i class="ti ti-chevron-left"></i></button>
                    <button type="button" class="carrusel-flecha next" aria-label="Plato siguiente"><i class="ti ti-chevron-right"></i></button>
                    <div class="carrusel-puntos">
                        @foreach ($destacados as $i => $d)
                            <button type="button" class="{{ $i === 0 ? 'activa' : '' }}" aria-label="{{ $d->titulo }}" data-ir="{{ $i }}"></button>
                        @endforeach
                    </div>
                @endif
                <div class="badge-premio"><small>Gana hasta</small><b>{{ soles($premioMaximo) }}</b></div>
            </div>
        @elseif ($destacados->isNotEmpty())
            {{-- Vitrina de fotos con fondo --}}
            <div class="hero-visual vitrina" data-vitrina>
                <div class="anillo" aria-hidden="true"></div>
                <div class="vitrina-marco">
                    @foreach ($destacados as $i => $d)
                        <figure class="vitrina-slide {{ $i === 0 ? 'activa' : '' }}" aria-hidden="{{ $i === 0 ? 'false' : 'true' }}">
                            <img src="{{ $d->imagen_url }}" style="object-position:{{ $d->imagen_posicion }}" alt="{{ $d->titulo }}"
                                 @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif>
                            <figcaption>
                                @if ($d->etiqueta)<span class="vitrina-etiqueta"><i class="ti ti-star"></i> {{ $d->etiqueta }}</span>@endif
                                <b>{{ $d->titulo }}</b>
                                @if ($d->precio_texto)<span class="vitrina-precio">{{ $d->precio_texto }}</span>@endif
                            </figcaption>
                        </figure>
                    @endforeach
                    @if ($destacados->count() > 1)<div class="vitrina-progreso" aria-hidden="true"><span></span></div>@endif
                </div>
                <img class="vitrina-sello" src="{{ asset('img/logo.webp') }}" alt="" width="84" height="84">
                @if ($destacados->count() > 1)
                    <div class="vitrina-miniaturas" role="tablist" aria-label="Platos destacados">
                        @foreach ($destacados as $i => $d)
                            <button type="button" role="tab" class="{{ $i === 0 ? 'activa' : '' }}" aria-label="{{ $d->titulo }}" aria-selected="{{ $i === 0 ? 'true' : 'false' }}" data-ir="{{ $i }}">
                                <img src="{{ $d->imagen_url }}" style="object-position:{{ $d->imagen_posicion }}" alt="" loading="lazy">
                            </button>
                        @endforeach
                    </div>
                @endif
                <div class="badge-premio"><small>Retos con premio de hasta</small><b>{{ soles($premioMaximo) }}</b></div>
            </div>
        @else
            <div class="hero-visual">
                <div class="anillo" aria-hidden="true"></div>
                <img class="logo-big" src="{{ asset('img/logo.webp') }}" alt="Dragón, logo de El Gran Dragón" width="349" height="454">
                <div class="badge-premio"><small>Gana hasta</small><b>{{ soles($premioMaximo) }}</b></div>
            </div>
        @endif
    </div>
    <a href="#retos" class="scroll-hint" aria-label="Ver retos"><i class="ti ti-chevron-down"></i></a>
</header>

{{-- ============ CINTA ============ --}}
<div class="marquee" aria-hidden="true">
    <div class="marquee-track">
        @for ($k = 0; $k < 2; $k++)
            <span><i class="ti ti-clock"></i> {{ ucfirst($diasRetos) }} · {{ $horaInicio }} – {{ $horaFin }}</span>
            <span><i class="ti ti-calendar-event"></i> Reserva con {{ $diasTxt }} de anticipación</span>
            <span><i class="ti ti-cash"></i> 50% al reservar · 50% al llegar</span>
            @foreach ($retos as $reto)
                <span><i class="ti ti-flame"></i> {{ $reto->nombre }} · premio {{ soles($reto->premio) }}</span>
            @endforeach
            <span><i class="ti ti-device-mobile"></i> Yape / Plin {{ $whatsapp }}</span>
        @endfor
    </div>
</div>

{{-- ============ CARTA (formato de la carta impresa) ============ --}}
@if ($categorias->isNotEmpty())
<section id="carta" class="carta carta-impresa">
    <div class="container">
        <div class="section-head reveal">
            <span class="chip">Nuestra carta</span>
            <h2>No todo es reto</h2>
            <p>Si solo vienes a disfrutar, también tenemos lo mejor de la casa.</p>
        </div>

        <div class="ci-hoja reveal">
            <div class="ci-marca">
                <img src="{{ asset('img/logo.webp') }}" alt="" width="62" height="80" loading="lazy">
                <div><small>El Gran</small><strong>Dragón</strong></div>
            </div>
            @php
                // Altura aproximada de cada categoría para repartirlas en dos columnas equilibradas
                $peso = fn ($c) => ($c->imagen ? 5 : 0) + ($c->estilo === 'cajas'
                    ? 9
                    : 2 + $c->platos->sum(fn ($p) => $p->descripcion ? 1.6 : 1) + $c->platos->pluck('grupo')->filter()->unique()->count() * 1.2);
                // Las categorías "a lo ancho" cortan el flujo: lo de antes y lo de después se reparte por separado
                $bloques = [];
                $tramo = [];
                foreach ($categorias as $c) {
                    if ($c->estilo === 'ancho') {
                        if ($tramo) { $bloques[] = ['columnas', $tramo]; $tramo = []; }
                        $bloques[] = ['ancho', $c];
                    } else {
                        $tramo[] = $c;
                    }
                }
                if ($tramo) { $bloques[] = ['columnas', $tramo]; }
            @endphp
            @foreach ($bloques as [$tipo, $contenido])
                @if ($tipo === 'ancho')
                    @include('partials.carta-categoria', ['categoria' => $contenido])
                @else
                    @php
                        $columnas = [[], []];
                        $alturas = [0, 0];
                        foreach ($contenido as $c) {
                            $i = $alturas[0] <= $alturas[1] ? 0 : 1;
                            $columnas[$i][] = $c;
                            $alturas[$i] += $peso($c);
                        }
                    @endphp
                    <div class="ci-columnas">
                        @foreach ($columnas as $columna)
                            <div class="ci-col">
                                @foreach ($columna as $categoria)
                                    {{-- "order" mantiene el orden original cuando en el celular todo va en una sola columna --}}
                                    <div class="ci-item" style="order:{{ $categorias->search(fn ($x) => $x->id === $categoria->id) }}">
                                        @include('partials.carta-categoria', ['categoria' => $categoria])
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                @endif
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ============ RETOS ============ --}}
<section id="retos">
    <div class="container">
        <div class="section-head reveal">
            <span class="chip">Retos del Dragón</span>
            <h2>Elige tu desafío</h2>
            <p>Cada reto tiene su tiempo límite. Si terminas todo antes de que suene la alarma, el premio es tuyo.</p>
        </div>
        @php
            // El reto más nuevo va en el centro de la fila; el resto mantiene su orden alrededor
            $nuevo = $retos->sortByDesc('id')->first();
            $resto = $retos->reject(fn ($r) => $nuevo && $r->id === $nuevo->id)->values();
            $filaRetos = $nuevo ? $resto->slice(0, intdiv($resto->count(), 2))->push($nuevo)->merge($resto->slice(intdiv($resto->count(), 2)))->values() : collect();
        @endphp
        <div class="retos-carrusel-wrap">
        <button type="button" class="retos-flecha prev" data-retos-prev aria-label="Reto anterior"><i class="ti ti-chevron-left"></i></button>
        <button type="button" class="retos-flecha next" data-retos-next aria-label="Siguiente reto"><i class="ti ti-chevron-right"></i></button>
        <div class="retos-carrusel" data-retos-carrusel>
        <div class="retos-grid">
            @forelse ($filaRetos as $i => $reto)
                <article @class(['reto', 'tilt', 'reveal', 'es-nuevo' => $nuevo && $reto->id === $nuevo->id]) style="--delay:{{ $i * 90 }}ms">
                    <div class="img">
                        <img src="{{ $reto->imagen_url }}" style="object-position:{{ $reto->imagen_posicion }}" alt="{{ $reto->nombre }}" loading="lazy">
                        @if ($reto->etiqueta)<span class="tag">{{ $reto->etiqueta }}</span>@endif
                        <span class="premio-flotante"><small>Premio</small>{{ soles($reto->premio) }}</span>
                    </div>
                    <div class="body">
                        <h3>{{ $reto->nombre }}</h3>
                        @if ($reto->descripcion)<p class="reglas-reto">{{ $reto->descripcion }}</p>@endif
                        <div class="meta">
                            <div><small>Tiempo</small><b><i class="ti ti-stopwatch"></i> {{ $reto->tiempo }}</b></div>
                            <div><small>Inscripción</small><b>{{ soles($reto->inscripcion) }}</b></div>
                        </div>
                        <span class="dias"><i class="ti ti-calendar"></i> {{ $reto->dias_publico }}</span>
                        <div class="reto-acciones">
                            <button type="button" class="btn btn-ghost btn-sm" data-ver-reto="{{ $reto->id }}"><i class="ti ti-info-circle"></i> Detalles</button>
                            @if ($reto->tiene_dias)
                                <a href="{{ route('reservas.create', ['reto' => $reto->id]) }}" class="btn btn-primary btn-sm">Reservar con {{ soles($reto->adelanto) }}</a>
                            @else
                                <span class="btn btn-ghost btn-sm btn-pronto"><i class="ti ti-clock"></i> Muy pronto</span>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <p class="vacio">Pronto anunciaremos nuevos retos.</p>
            @endforelse
        </div>
        </div>
        </div>
    </div>
</section>

{{-- ============ CÓMO RESERVAR ============ --}}
<section class="como">
    <div class="container">
        <div class="section-head reveal">
            <span class="chip">Así de fácil</span>
            <h2>Cómo reservar tu reto</h2>
            <p>Reserva con {{ $diasTxt }} de anticipación pagando solo el 50%. El resto lo pagas al llegar.</p>
        </div>
        <div class="steps">
            <div class="step reveal" style="--delay:0ms"><span class="step-ico"><i class="ti ti-hand-finger"></i></span><h4>Elige tu reto</h4><p>Escoge el desafío, la fecha y una hora libre entre {{ $horaInicio }} y {{ $horaFin }}.</p></div>
            <div class="step reveal" style="--delay:90ms"><span class="step-ico"><i class="ti ti-wallet"></i></span><h4>Paga el 50%</h4><p>Adelanto por Yape{{ isset($metodosAdelanto['transferencia']) ? ', Plin o transferencia bancaria' : ' o Plin' }}.</p></div>
            <div class="step reveal" style="--delay:180ms"><span class="step-ico"><i class="ti ti-receipt"></i></span><h4>Sube tu comprobante</h4><p>Adjunta la captura o voucher. Te confirmamos por WhatsApp.</p></div>
            <div class="step reveal" style="--delay:270ms"><span class="step-ico"><i class="ti ti-trophy"></i></span><h4>Paga el resto y ¡a comer!</h4><p>Al llegar completas el 50% restante y quedas listo para el reto.</p></div>
        </div>
        <div class="pagos-grid reveal {{ isset($metodosAdelanto['transferencia']) ? 'dos' : '' }}">
            <div class="pago">
                <img src="{{ asset('img/yape.jpg') }}" alt="Yape" class="logo-pago yape" width="44" height="44"><img src="{{ asset('img/plin.jpg') }}" alt="Plin" class="logo-pago plin" width="44" height="44">
                <span class="num">{{ $whatsapp }}</span>
                <button type="button" class="copiar" data-copiar="{{ $ajustes['whatsapp'] }}" aria-label="Copiar número"><i class="ti ti-copy"></i></button>
                @if ($ajustes['yape_titular'])<span class="titular">a nombre de <strong>{{ $ajustes['yape_titular'] }}</strong></span>@endif
            </div>
            @isset($metodosAdelanto['transferencia'])
                <div class="pago banco">
                    <span class="pill transf"><i class="ti ti-building-bank"></i> {{ $ajustes['banco_nombre'] }}</span>
                    <div class="banco-datos">
                        <div><small>N.° de cuenta</small><b>{{ $ajustes['banco_cuenta'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['banco_cuenta'] }}" aria-label="Copiar cuenta"><i class="ti ti-copy"></i></button></div>
                        @if ($ajustes['banco_cci'])
                            <div><small>CCI (desde otros bancos)</small><b>{{ $ajustes['banco_cci'] }}</b><button type="button" class="copiar" data-copiar="{{ $ajustes['banco_cci'] }}" aria-label="Copiar CCI"><i class="ti ti-copy"></i></button></div>
                        @endif
                        @if ($ajustes['banco_titular'])<div><small>Titular</small><b>{{ $ajustes['banco_titular'] }}</b></div>@endif
                    </div>
                </div>
            @endisset
        </div>
    </div>
</section>

{{-- ============ SALÓN DE LA FAMA ============ --}}
<section id="salon" class="salon">
    <div class="container">
        <div class="section-head reveal">
            <span class="chip"><i class="ti ti-trophy"></i> Salón de la Fama</span>
            <h2>Los que vencieron al Dragón</h2>
            <p>Muy pocos lo logran. Aquí queda para siempre el registro de cada victoria.</p>
        </div>

        <div class="salon-stats reveal">
            <div><strong data-contar="{{ $stats['jugados'] }}">{{ $stats['jugados'] }}</strong><span>Retos jugados</span></div>
            <div><strong data-contar="{{ $stats['ganadores'] }}">{{ $stats['ganadores'] }}</strong><span>Ganadores</span></div>
            <div><strong data-contar="{{ (int) $stats['premios'] }}" data-prefijo="S/">S/{{ number_format($stats['premios']) }}</strong><span>En premios entregados</span></div>
            <div>
                @if ($stats['exito'] !== null)
                    <strong data-contar="{{ $stats['exito'] }}" data-sufijo="%">{{ $stats['exito'] }}%</strong><span>Tasa de victoria</span>
                @else
                    <strong><i class="ti ti-flame"></i></strong><span>El Dragón sigue invicto</span>
                @endif
            </div>
        </div>

        @if ($salon->isNotEmpty())
            <div class="ganadores">
                @foreach ($salon as $i => $g)
                    <div class="ganador reveal" style="--delay:{{ $i * 70 }}ms">
                        <span class="medalla"><i class="ti ti-trophy"></i></span>
                        <b>Campeón #{{ $g['numero'] }}</b>
                        <span class="g-reto">{{ $g['reto'] }}</span>
                        <span class="g-meta">
                            @if ($g['tiempo'])<i class="ti ti-stopwatch"></i> {{ $g['tiempo'] }} · @endif
                            {{ $g['mes'] }}
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="salon-vacio reveal">
                <i class="ti ti-crown"></i>
                <h3>Este lugar está esperando a su primer campeón</h3>
                <p>Nadie ha vencido todavía al Dragón. ¿Serás tú el primero en entrar al Salón de la Fama?</p>
                <a href="{{ route('reservas.create') }}" class="btn btn-primary"><i class="ti ti-flame"></i> Acepto el reto</a>
            </div>
        @endif

        {{-- Videos de los ganadores: horizontales (16:9) y verticales (9:16, TikTok/Shorts), cada fila con su paginador --}}
        @php
            $videosH = $videos->reject(fn ($v) => $v->vertical);
            $videosV = $videos->filter(fn ($v) => $v->vertical);
        @endphp
        @if ($videosH->isNotEmpty())
            @include('partials.videos-galeria', ['lista' => $videosH, 'titulo' => 'Videos de los campeones', 'icono' => 'movie', 'vertical' => false])
        @endif
        @if ($videosV->isNotEmpty())
            @include('partials.videos-galeria', ['lista' => $videosV, 'titulo' => $videosH->isNotEmpty() ? 'Shorts y TikTok' : 'Videos de los campeones', 'icono' => 'device-mobile', 'vertical' => true])
        @endif
    </div>
</section>

{{-- ============ FAQ ============ --}}
<section id="faq" class="faq">
    <div class="container faq-wrap">
        <div class="section-head reveal" style="text-align:left;margin-bottom:0">
            <span class="chip">Preguntas frecuentes</span>
            <h2>Todo lo que necesitas saber</h2>
            <p style="margin-left:0">¿Te queda alguna duda? <a href="{{ whatsapp_url(null, 'Hola, tengo una pregunta sobre los retos') }}" target="_blank" rel="noopener" class="link">Escríbenos por WhatsApp</a>.</p>
        </div>
        <div class="faq-list reveal">
            <details class="faq-item" open>
                <summary>¿Cómo reservo un reto?</summary>
                <p>Elige el reto, la fecha y una hora libre en el formulario. Paga el 50% de adelanto por Yape{{ isset($metodosAdelanto['transferencia']) ? ', Plin o transferencia' : ' o Plin' }} y sube tu comprobante. Te confirmamos por WhatsApp.</p>
            </details>
            <details class="faq-item">
                <summary>¿Cuándo pago el resto?</summary>
                <p>Al llegar al local pagas el 50% restante en efectivo, Yape, Plin, transferencia o tarjeta. Con el pago completo quedas listo para empezar.</p>
            </details>
            <details class="faq-item">
                <summary>¿Puedo reservar para hoy?</summary>
                <p>Las reservas se hacen con al menos {{ $diasTxt }} de anticipación, así preparamos todo para tu reto.</p>
            </details>
            @if ($enEquipo->isNotEmpty())
                <details class="faq-item">
                    <summary>¿Puedo participar con amigos?</summary>
                    <p>¡Claro! Tenemos retos en equipo: {{ $enEquipo->join(', ', ' y ') }}. Revisa los detalles de cada uno para ver cuántos participan.</p>
                </details>
            @endif
            <details class="faq-item">
                <summary>¿Qué pasa si no termino a tiempo?</summary>
                <p>Si no terminas el plato dentro del tiempo límite no hay premio, pero te llevas la experiencia (y el plato). Revisa las <a href="{{ route('bases') }}" class="link">bases</a> para conocer todas las reglas.</p>
            </details>
            <details class="faq-item">
                <summary>¿Cómo recibo el premio si gano?</summary>
                <p>Verificamos el resultado y te entregamos el premio presentando tu DNI. Tu victoria quedará registrada en el Salón de la Fama (sin publicar tu nombre).</p>
            </details>
        </div>
    </div>
</section>

{{-- ============ UBICACIÓN ============ --}}
<section id="ubicacion" class="ubicacion">
    <div class="container">
        <div class="section-head reveal">
            <span class="chip">Visítanos</span>
            <h2>Dónde encontrarnos</h2>
            <p>Ven con hambre y con amigos.</p>
        </div>
        @php $locales = \App\Models\Ajuste::locales(); @endphp
        @if (count($locales) === 1)
            @php $local = $locales[0]; @endphp
            <div class="ubi-grid reveal">
                <div class="ubi-card">
                    <div><h4><i class="ti ti-map-pin"></i> Dirección</h4><p>{{ $local['direccion'] ?: 'Próximamente' }}</p></div>
                    @if ($local['horario'])<div><h4><i class="ti ti-clock"></i> Horario del restaurante</h4><p>{{ $local['horario'] }}</p></div>@endif
                    <div><h4><i class="ti ti-flame"></i> Horario de retos</h4><p>{{ ucfirst($diasRetos) }}</p></div>
                    <div><h4><i class="ti ti-brand-whatsapp"></i> Reservas y pedidos</h4><p><a href="{{ whatsapp_url() }}" target="_blank" rel="noopener">{{ $whatsapp }}</a></p></div>
                    @if ($local['maps_url'])
                        <a href="{{ $local['maps_url'] }}" target="_blank" rel="noopener" class="btn btn-primary" style="justify-self:start"><i class="ti ti-map-2"></i> Cómo llegar</a>
                    @endif
                </div>
                <div class="mapa">
                    @if ($local['maps_embed'])
                        <iframe src="{{ $local['maps_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Mapa de El Gran Dragón"></iframe>
                    @else
                        <div><span><i class="ti ti-map-pin"></i></span>Mapa próximamente</div>
                    @endif
                </div>
            </div>
        @else
            <div class="locales-grid reveal">
                @foreach ($locales as $local)
                    <div @class(['local-card', 'con-retos' => $local['retos']])>
                        <div class="local-info">
                            @if ($local['retos'])<span class="local-retos-badge"><i class="ti ti-flame"></i> Aquí se hacen los retos</span>@endif
                            <h3><i class="ti ti-building-store"></i> {{ $local['nombre'] }}</h3>
                            <p><i class="ti ti-map-pin"></i> {{ $local['direccion'] ?: 'Próximamente' }}</p>
                            @if ($local['horario'])<p><i class="ti ti-clock"></i> {{ $local['horario'] }}</p>@endif
                            @if ($local['maps_url'])
                                <a href="{{ $local['maps_url'] }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm"><i class="ti ti-map-2"></i> Cómo llegar</a>
                            @endif
                        </div>
                        <div class="mapa">
                            @if ($local['maps_embed'])
                                <iframe src="{{ $local['maps_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Mapa de {{ $local['nombre'] }}"></iframe>
                            @else
                                <div><span><i class="ti ti-map-pin"></i></span>Mapa próximamente</div>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="locales-comun reveal">
                <span><i class="ti ti-flame"></i> <b>Retos:</b> solo en {{ collect($locales)->firstWhere('retos', true)['nombre'] }} · {{ ucfirst($diasRetos) }}</span>
                <span><i class="ti ti-brand-whatsapp"></i> <b>Reservas y pedidos:</b> <a href="{{ whatsapp_url() }}" target="_blank" rel="noopener">{{ $whatsapp }}</a></span>
            </div>
        @endif
    </div>
</section>

{{-- ============ MODAL DE RETO ============ --}}
<dialog id="reto-modal" class="reto-modal" aria-labelledby="rm-nombre">
    <button type="button" class="rm-cerrar" data-cerrar aria-label="Cerrar"><i class="ti ti-x"></i></button>
    <div class="rm-grid">
        <div class="rm-img">
            <img id="rm-img" alt="">
            <span class="tag" id="rm-tag"></span>
            <div class="rm-premio"><small>Premio</small><b id="rm-premio"></b></div>
        </div>
        <div class="rm-body">
            <span class="chip rm-chip" id="rm-modalidad"></span>
            <h3 id="rm-nombre"></h3>
            <p id="rm-desc" class="rm-desc"></p>
            <div class="rm-datos">
                <div><i class="ti ti-stopwatch"></i><small>Tiempo</small><b id="rm-tiempo"></b></div>
                <div><i class="ti ti-users"></i><small>Participantes</small><b id="rm-part"></b></div>
                <div><i class="ti ti-ticket"></i><small>Inscripción</small><b id="rm-inscripcion"></b></div>
            </div>
            <div class="rm-pago">
                <div><small>Pagas al reservar (50%)</small><b id="rm-adelanto"></b></div>
                <div><small>Pagas al llegar (50%)</small><b id="rm-saldo"></b></div>
            </div>
            <p class="rm-dias"><i class="ti ti-calendar"></i> <span id="rm-dias"></span></p>
            <div id="rm-reglas-box"><h4>Reglas</h4><ul id="rm-reglas"></ul></div>

            <div class="timer">
                <div class="timer-ring">
                    <svg viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="52" class="t-bg"/><circle cx="60" cy="60" r="52" class="t-fg" id="t-fg"/></svg>
                    <span id="t-txt">00:00</span>
                </div>
                <div>
                    <b>¿Sientes la presión?</b>
                    <p>Prueba el reloj del reto y mira cuánto tiempo tendrías.</p>
                    <div class="timer-btns">
                        <button type="button" class="btn btn-ghost btn-sm" id="t-play"><i class="ti ti-player-play"></i> Iniciar</button>
                        <button type="button" class="btn btn-ghost btn-sm" id="t-reset"><i class="ti ti-refresh"></i></button>
                    </div>
                </div>
            </div>

            <div class="rm-pie"><a href="{{ route('reservas.create') }}" class="btn btn-primary btn-block" id="rm-reservar"><i class="ti ti-flame"></i> Reservar este reto</a></div>
        </div>
    </div>
</dialog>
<script>window.RETOS = @json($retosJson);</script>
@endsection
