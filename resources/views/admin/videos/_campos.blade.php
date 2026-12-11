{{-- Campos del formulario de video. $video = null al crear --}}
@php
    $tipoActual = old('tipo', $video?->tipo ?? 'archivo');
    $formatoActual = old('formato', $video?->formato ?? 'horizontal');
    $urlYoutube = old('youtube_url', $video?->tipo === 'youtube' ? 'https://youtu.be/'.$video->youtube_id : '');
    $urlTiktok = old('tiktok_url', $video?->tipo === 'tiktok' ? 'https://www.tiktok.com/embed/v2/'.$video->tiktok_id : '');
@endphp
<div class="form-grid">
    <div><label>Título *</label><input name="titulo" value="{{ old('titulo', $video?->titulo) }}" maxlength="100" placeholder="Ej. ¡Nuevo campeón de la Hamburguesa Extrema!" required><small style="color:var(--muted);font-size:.75rem">No escribas el nombre del ganador: el título se ve en la web pública.</small></div>
    <div><label>Detalle</label><input name="detalle" value="{{ old('detalle', $video?->detalle) }}" maxlength="100" placeholder="Ej. Tiempo: 9 min 41 s"></div>
    <div><label>Reto</label>
        <select name="reto_id">
            <option value="">— Ninguno —</option>
            @foreach ($retos as $r)
                <option value="{{ $r->id }}" @selected((int) old('reto_id', $video?->reto_id) === $r->id)>{{ $r->nombre }}</option>
            @endforeach
        </select>
    </div>
    <div><label>{{ $video ? 'Origen del video' : '¿Cómo agregas el video?' }}</label>
        <div class="radio-row">
            <label><input type="radio" name="tipo" value="archivo" @checked($tipoActual === 'archivo')> <i class="ti ti-upload"></i> Subir archivo</label>
            <label><input type="radio" name="tipo" value="youtube" @checked($tipoActual === 'youtube')> <i class="ti ti-brand-youtube"></i> YouTube</label>
            <label><input type="radio" name="tipo" value="tiktok" @checked($tipoActual === 'tiktok')> <i class="ti ti-brand-tiktok"></i> TikTok</label>
        </div>
    </div>
    <div class="full">
        <label>Formato del video</label>
        <div class="radio-row formatos">
            <label><input type="radio" name="formato" value="horizontal" @checked($formatoActual === 'horizontal')> <span class="fmt fmt-h"></span> Horizontal 16:9</label>
            <label><input type="radio" name="formato" value="vertical" @checked($formatoActual === 'vertical')> <span class="fmt fmt-v"></span> Vertical 9:16 <small style="color:var(--muted)">(TikTok, Reels, Shorts)</small></label>
        </div>
        <small style="color:var(--muted)" data-aviso-vertical hidden>Los videos de TikTok y YouTube Shorts siempre se guardan como verticales.</small>
    </div>
    <div class="full" data-tipo="archivo">
        <label>Archivo de video (MP4, MOV o WEBM · hasta 5 minutos y 500 MB)</label>
        @if ($video?->tipo === 'archivo' && $video->archivo)
            <div class="video-actual">
                <video src="{{ $video->archivo_url }}#t=0.5" preload="metadata" controls @class(['vertical' => $video->vertical])></video>
                <small>Video actual. Elige otro archivo solo si quieres <b>reemplazarlo</b>.</small>
            </div>
        @endif
        <input type="file" name="archivo" accept="video/mp4,video/webm,video/quicktime" data-max-mb="{{ intdiv(\App\Models\Video::MAX_KB, 1024) }}" data-max-seg="{{ \App\Models\Video::MAX_SEGUNDOS }}">
        <div class="archivo-info" data-archivo-info hidden></div>
        <small style="color:var(--muted)">Consejo: graba en 720p para que el video pese menos y suba más rápido. Videos más largos: súbelos a YouTube y usa el enlace.</small>
        <div class="subida" data-subida hidden>
            <div class="subida-barra"><span data-subida-barra></span></div>
            <small data-subida-texto>Subiendo…</small>
        </div>
    </div>
    <div class="full" data-tipo="youtube" hidden>
        <label>Enlace de YouTube</label>
        <input name="youtube_url" value="{{ $urlYoutube }}" placeholder="https://youtu.be/... · https://www.youtube.com/watch?v=... · https://www.youtube.com/shorts/...">
    </div>
    <div class="full" data-tipo="tiktok" hidden>
        <label>Enlace de TikTok</label>
        <input name="tiktok_url" value="{{ $urlTiktok }}" placeholder="https://www.tiktok.com/@usuario/video/7312345678901234567">
        <small style="color:var(--muted)">Abre el video en el navegador de la computadora y copia la dirección completa. Los enlaces cortos (vm.tiktok.com) no funcionan.</small>
    </div>
</div>

@push('scripts')
<script>
    (() => {
        const form = document.getElementById('form-video');
        const cambiar = () => {
            const tipo = form.querySelector('input[name="tipo"]:checked').value;
            form.querySelectorAll('[data-tipo]').forEach(el => el.hidden = el.dataset.tipo !== tipo);
            // TikTok siempre es vertical
            const esTiktok = tipo === 'tiktok';
            if (esTiktok) form.querySelector('input[name="formato"][value="vertical"]').checked = true;
            form.querySelectorAll('input[name="formato"]').forEach(r => r.disabled = esTiktok && r.value !== 'vertical');
            form.querySelector('[data-aviso-vertical]').hidden = !esTiktok;
        };
        form.querySelectorAll('input[name="tipo"]').forEach(r => r.addEventListener('change', cambiar));
        cambiar();
        // Al elegir un archivo: muestra duración y peso, y avisa si supera los límites
        const input = form.querySelector('input[name="archivo"]');
        const info = form.querySelector('[data-archivo-info]');
        const maxMb = Number(input.dataset.maxMb), maxSeg = Number(input.dataset.maxSeg);
        const mmss = s => `${Math.floor(s / 60)}:${String(Math.round(s % 60)).padStart(2, '0')}`;
        let archivoValido = true;
        input.addEventListener('change', () => {
            const f = input.files[0];
            info.hidden = !f;
            archivoValido = true;
            if (!f) return;
            const mb = f.size / 1048576;
            info.className = 'archivo-info';
            info.innerHTML = `<i class="ti ti-movie"></i> ${f.name} · ${mb.toFixed(1)} MB · <span data-dur>leyendo duración…</span>`;
            if (mb > maxMb) {
                archivoValido = false;
                info.classList.add('error');
                info.innerHTML += `<br>Pesa más de ${maxMb} MB. Grábalo en 720p o súbelo a YouTube.`;
            }
            const v = document.createElement('video');
            v.preload = 'metadata';
            v.onloadedmetadata = () => {
                URL.revokeObjectURL(v.src);
                info.querySelector('[data-dur]').textContent = 'duración ' + mmss(v.duration);
                if (v.duration > maxSeg + 1) {
                    archivoValido = false;
                    info.classList.add('error');
                    info.innerHTML += `<br>Dura más de 5 minutos. Recórtalo o súbelo a YouTube.`;
                }
            };
            v.onerror = () => { info.querySelector('[data-dur]').textContent = 'duración no disponible'; };
            v.src = URL.createObjectURL(f);
        });

        // Envío: si hay un archivo, se sube con barra de progreso
        form.addEventListener('submit', e => {
            const b = form.querySelector('[data-enviar]');
            const tipo = form.querySelector('input[name="tipo"]:checked').value;
            const conArchivo = tipo === 'archivo' && input.files.length > 0;
            if (conArchivo && !archivoValido) {
                e.preventDefault();
                info.scrollIntoView({ block: 'center' });
                return;
            }
            b.disabled = true;
            if (!conArchivo) { b.innerHTML = '<i class="ti ti-loader-2"></i> Guardando…'; return; }

            e.preventDefault();
            const caja = form.querySelector('[data-subida]'), barra = form.querySelector('[data-subida-barra]'), texto = form.querySelector('[data-subida-texto]');
            caja.hidden = false;
            b.innerHTML = '<i class="ti ti-loader-2"></i> Subiendo video… no cierres la página';
            const xhr = new XMLHttpRequest();
            xhr.open('POST', form.action);
            xhr.upload.onprogress = ev => {
                if (!ev.lengthComputable) return;
                const p = Math.round(ev.loaded / ev.total * 100);
                barra.style.width = p + '%';
                texto.textContent = p < 100 ? `Subiendo… ${p}% (${(ev.loaded / 1048576).toFixed(0)} de ${(ev.total / 1048576).toFixed(0)} MB)` : 'Procesando el video…';
            };
            xhr.onload = () => { window.location.href = xhr.responseURL || form.action; };
            xhr.onerror = () => {
                texto.textContent = 'Se perdió la conexión. Revisa que el servidor siga encendido e inténtalo de nuevo.';
                b.disabled = false;
                b.innerHTML = '<i class="ti ti-upload"></i> Reintentar';
            };
            xhr.send(new FormData(form));
        });
    })();
</script>
@endpush
