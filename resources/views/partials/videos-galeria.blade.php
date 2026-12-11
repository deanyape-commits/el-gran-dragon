{{-- Fila de videos con paginador. $lista, $titulo, $icono, $vertical --}}
<div @class(['videos-salon', 'reveal', 'vertical' => $vertical]) data-videos data-por-pagina="{{ $vertical ? '5,3,2' : '3,2,1' }}">
    <div class="videos-head">
        <h3><i class="ti ti-{{ $icono }}"></i> {{ $titulo }}</h3>
        <div class="videos-flechas">
            <button type="button" class="vf prev" aria-label="Videos anteriores"><i class="ti ti-chevron-left"></i></button>
            <button type="button" class="vf next" aria-label="Más videos"><i class="ti ti-chevron-right"></i></button>
        </div>
    </div>
    <div class="videos-ventana">
        <div class="videos-pista">
            @foreach ($lista as $v)
                <article class="video-card">
                    <div class="video-marco">
                        @if ($v->tipo === 'archivo')
                            {{-- El src lo pone app.js cuando el video está por verse --}}
                            <video data-src="{{ $v->archivo_url }}#t=0.5" controls preload="none" playsinline></video>
                            <noscript><video src="{{ $v->archivo_url }}#t=0.5" controls preload="metadata" playsinline></video></noscript>
                        @else
                            <button type="button" @class(['video-yt', 'video-tiktok' => $v->tipo === 'tiktok']) data-embed="{{ $v->embed_url }}" aria-label="Reproducir: {{ $v->titulo }}">
                                @if ($v->miniatura)
                                    <img src="{{ $v->miniatura }}" alt="" loading="lazy">
                                @else
                                    <span class="video-poster"><i class="ti ti-brand-tiktok"></i></span>
                                @endif
                                <span class="video-play"><i class="ti ti-player-play"></i></span>
                                <span class="video-fuente"><i class="ti ti-brand-{{ $v->tipo }}"></i></span>
                            </button>
                        @endif
                    </div>
                    <div class="video-info">
                        <b>{{ $v->titulo }}</b>
                        @if ($v->reto || $v->detalle)
                            <span>
                                @if ($v->reto)<i class="ti ti-flame"></i> {{ $v->reto->nombre }}@endif
                                @if ($v->reto && $v->detalle) · @endif
                                {{ $v->detalle }}
                            </span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
    <div class="videos-paginador" aria-label="Páginas de videos"></div>
</div>
