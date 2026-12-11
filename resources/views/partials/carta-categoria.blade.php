{{-- Una categoría de la carta con el formato de la carta impresa --}}
@php
    $precioCelda = fn ($p) => $p > 0 ? precio_carta($p) : 'Consultar';
@endphp

@if ($categoria->estilo === 'cajas')
    {{-- Cada plato en su propia caja: "INCLUYE + ..." (como los Mostritos) --}}
    <div class="cp-cajas">
        @if ($categoria->imagen_url)
            <figure class="cp-foto cp-foto-cajas">
                <img src="{{ $categoria->imagen_url }}" style="object-position:{{ $categoria->imagen_posicion }}" alt="{{ $categoria->nombre }}" loading="lazy">
                <figcaption>{{ $categoria->nombre }}</figcaption>
            </figure>
        @endif
        @foreach ($categoria->platos as $plato)
            <div class="cp-panel cp-caja">
                <h3 class="cp-header">{{ $plato->nombre }}</h3>
                <div class="cp-body">
                    <div class="cp-caja-cuerpo">
                        <div>
                            @if ($plato->descripcion)
                                <b class="cp-incluye">Incluye</b>
                                <ul>
                                    @foreach (preg_split('/\s*,\s*|\s+y\s+/u', $plato->descripcion) as $parte)
                                        @if (trim($parte) !== '')<li>{{ ucfirst(trim($parte)) }}</li>@endif
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <span class="cp-precio">{{ $precioCelda($plato->precio) }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@else
    <div @class(['cp-panel', 'cp-ancho' => $categoria->estilo === 'ancho'])>
        <h3 class="cp-header">{{ $categoria->nombre }}</h3>
        @if ($categoria->imagen_url)
            <figure class="cp-foto">
                <img src="{{ $categoria->imagen_url }}" style="object-position:{{ $categoria->imagen_posicion }}" alt="{{ $categoria->nombre }}" loading="lazy">
            </figure>
        @endif
        <div class="cp-body">
            @foreach ($categoria->platos->groupBy(fn ($p) => $p->grupo ?? '') as $grupo => $platos)
                @if ($grupo !== '')<div class="cp-sub"><span>{{ $grupo }}</span></div>@endif

                @php
                    // Columnas con encabezado (ej. SIN CHAUFA / CON CHAUFA, 1 L / 1/2 L) cuando:
                    // - los platos con dos precios usan las mismas etiquetas, y
                    // - los de un solo precio tienen una etiqueta que coincide con alguna columna (ej. Agua mineral 1/2 L)
                    $dobles = $platos->filter(fn ($p) => $p->tiene_dos_precios);
                    $etq1 = $dobles->first()?->precio_etiqueta;
                    $etq2 = $dobles->first()?->precio_2_etiqueta;
                    $dosColumnas = $dobles->isNotEmpty()
                        && $dobles->every(fn ($p) => $p->precio_etiqueta === $etq1 && $p->precio_2_etiqueta === $etq2)
                        && $platos->reject(fn ($p) => $p->tiene_dos_precios)->every(fn ($p) => in_array($p->precio_etiqueta, [$etq1, $etq2], true));
                @endphp

                @if ($dosColumnas)
                    <div class="cp-cols-head"><span></span><b>{{ $etq1 }}</b><b>{{ $etq2 }}</b></div>
                @endif

                <div class="cp-items">
                    @foreach ($platos as $plato)
                        <div @class(['cp-item', 'dos' => $dosColumnas, 'puntos' => ! $dosColumnas && ! $plato->descripcion && ! $plato->tiene_dos_precios])>
                            <div class="cp-nombre">
                                <b>{{ $plato->nombre }}</b>
                                @if ($plato->descripcion)<small>{{ $plato->descripcion }}</small>@endif
                            </div>
                            @if ($dosColumnas && $plato->tiene_dos_precios)
                                <span class="cp-precio">{{ $precioCelda($plato->precio) }}</span>
                                <span class="cp-precio">{{ $precioCelda($plato->precio_2) }}</span>
                            @elseif ($dosColumnas)
                                {{-- Un solo precio: va en la columna de su etiqueta --}}
                                @if ($plato->precio_etiqueta === $etq1)
                                    <span class="cp-precio">{{ $precioCelda($plato->precio) }}</span><span></span>
                                @else
                                    <span></span><span class="cp-precio">{{ $precioCelda($plato->precio) }}</span>
                                @endif
                            @elseif ($plato->tiene_dos_precios)
                                <span class="cp-precios-mixtos">
                                    <span><small>{{ $plato->precio_etiqueta }}</small>{{ $precioCelda($plato->precio) }}</span>
                                    <span><small>{{ $plato->precio_2_etiqueta }}</small>{{ $precioCelda($plato->precio_2) }}</span>
                                </span>
                            @else
                                <span class="cp-precio">@if ($plato->precio_etiqueta)<small class="cp-etq">{{ $plato->precio_etiqueta }}</small>@endif{{ $precioCelda($plato->precio) }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
@endif
