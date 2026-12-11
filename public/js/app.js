/* =========================================================
   El Gran Dragón — interacciones del sitio público
   ========================================================= */
(() => {
    'use strict';

    const $ = (s, c = document) => c.querySelector(s);
    const $$ = (s, c = document) => [...c.querySelectorAll(s)];
    const reducir = matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* ---------- Aviso flotante ---------- */
    const toastEl = $('#toast');
    let toastTimer;
    const toast = (msg, icono = 'circle-check') => {
        if (!toastEl) return;
        toastEl.innerHTML = `<i class="ti ti-${icono}"></i> ${msg}`;
        toastEl.classList.add('visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => toastEl.classList.remove('visible'), 2600);
    };

    /* ---------- Scroll: barra de progreso, menú y botón "arriba" ---------- */
    const nav = $('nav');
    const barra = $('#progreso');
    const arriba = $('#arriba');
    const ctaMovil = $('.cta-movil');
    const reservar = $('#reservar');
    let ticking = false;
    const alScroll = () => {
        const d = document.documentElement;
        const max = d.scrollHeight - d.clientHeight || 1;
        if (barra) barra.style.transform = `scaleX(${d.scrollTop / max})`;
        nav?.classList.toggle('scrolled', d.scrollTop > 30);
        arriba?.classList.toggle('visible', d.scrollTop > 700);
        if (ctaMovil) {
            let enFormulario = false;
            if (reservar) {
                const r = reservar.getBoundingClientRect();
                enFormulario = r.top < innerHeight && r.bottom > 0;
            }
            ctaMovil.classList.toggle('visible', d.scrollTop > 500 && !enFormulario);
        }
        ticking = false;
    };
    addEventListener('scroll', () => { if (!ticking) { requestAnimationFrame(alScroll); ticking = true; } }, { passive: true });
    alScroll();
    arriba?.addEventListener('click', () => scrollTo({ top: 0, behavior: reducir ? 'auto' : 'smooth' }));

    /* ---------- Menú móvil ---------- */
    const navLinks = $('#nav-links');
    const toggle = $('.nav-toggle');
    toggle?.addEventListener('click', () => {
        const abierto = navLinks.classList.toggle('open');
        toggle.setAttribute('aria-expanded', abierto);
        toggle.innerHTML = `<i class="ti ti-${abierto ? 'x' : 'menu-2'}"></i>`;
    });
    $$('#nav-links a').forEach(a => a.addEventListener('click', () => {
        navLinks.classList.remove('open');
        toggle?.setAttribute('aria-expanded', 'false');
        if (toggle) toggle.innerHTML = '<i class="ti ti-menu-2"></i>';
    }));

    /* ---------- Resaltar la sección visible en el menú ---------- */
    const enlaces = $$('#nav-links a[href*="#"]');
    const secciones = enlaces.map(a => document.getElementById(a.hash.slice(1))).filter(Boolean);
    if (secciones.length && 'IntersectionObserver' in window) {
        const spy = new IntersectionObserver(entradas => entradas.forEach(e => {
            if (e.isIntersecting) enlaces.forEach(a => a.classList.toggle('active', a.hash === '#' + e.target.id));
        }), { rootMargin: '-45% 0px -50% 0px' });
        secciones.forEach(s => spy.observe(s));
    }

    /* ---------- Aparición al hacer scroll ---------- */
    if ('IntersectionObserver' in window && !reducir) {
        const io = new IntersectionObserver(entradas => entradas.forEach(e => {
            if (!e.isIntersecting) return;
            const el = e.target;
            el.classList.add('visible');
            io.unobserve(el);
            // Al terminar la entrada, devuelve al elemento sus transiciones normales (hover, inclinación)
            const retraso = parseInt(getComputedStyle(el).getPropertyValue('--delay')) || 0;
            setTimeout(() => el.classList.remove('reveal', 'visible'), 800 + retraso);
        }), { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
        $$('.reveal').forEach(el => io.observe(el));
    } else {
        $$('.reveal').forEach(el => el.classList.add('visible'));
    }

    /* ---------- Contadores animados ---------- */
    const contar = el => {
        const fin = parseFloat(el.dataset.contar) || 0;
        const pre = el.dataset.prefijo || '';
        const suf = el.dataset.sufijo || '';
        const fmt = n => pre + Math.round(n).toLocaleString('en-US') + suf;
        if (reducir || fin === 0) { el.textContent = fmt(fin); return; }
        const t0 = performance.now();
        const dur = 1500;
        const paso = t => {
            const k = Math.min(1, (t - t0) / dur);
            el.textContent = fmt(fin * (1 - Math.pow(1 - k, 3)));
            if (k < 1) requestAnimationFrame(paso);
        };
        requestAnimationFrame(paso);
    };
    if ('IntersectionObserver' in window) {
        const ioc = new IntersectionObserver(entradas => entradas.forEach(e => {
            if (e.isIntersecting) { contar(e.target); ioc.unobserve(e.target); }
        }), { threshold: 0.6 });
        $$('[data-contar]').forEach(el => ioc.observe(el));
    }

    /* ---------- Brasas en la portada ---------- */
    const lienzo = $('#brasas');
    if (lienzo && !reducir) {
        const ctx = lienzo.getContext('2d');
        const dpr = Math.min(devicePixelRatio || 1, 2);
        let w = 0, h = 0, raf = null, particulas = [];
        const medir = () => {
            w = lienzo.offsetWidth; h = lienzo.offsetHeight;
            lienzo.width = w * dpr; lienzo.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
        };
        const nueva = inicial => ({
            x: Math.random() * w,
            y: inicial ? Math.random() * h : h + 10,
            r: Math.random() * 2.2 + 0.6,
            vy: Math.random() * 0.8 + 0.35,
            vx: (Math.random() - 0.5) * 0.4,
            a: Math.random() * 0.6 + 0.35,
            f: Math.random() * Math.PI * 2,
        });
        medir();
        const total = w < 700 ? 34 : 70;
        for (let i = 0; i < total; i++) particulas.push(nueva(true));
        const dibujar = () => {
            ctx.clearRect(0, 0, w, h);
            ctx.globalCompositeOperation = 'lighter';
            for (const p of particulas) {
                p.y -= p.vy; p.f += 0.03; p.x += p.vx + Math.sin(p.f) * 0.3;
                const vida = Math.max(0, p.y / h);
                const g = 110 + Math.floor(90 * vida);
                ctx.fillStyle = `rgba(255,${g},0,${p.a * vida})`;
                ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 2.4, 0, Math.PI * 2); ctx.globalAlpha = 0.18; ctx.fill();
                ctx.beginPath(); ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2); ctx.globalAlpha = 1; ctx.fill();
                if (p.y < -10) Object.assign(p, nueva(false));
            }
            raf = requestAnimationFrame(dibujar);
        };
        new IntersectionObserver(([e]) => {
            if (e.isIntersecting && !raf) dibujar();
            if (!e.isIntersecting && raf) { cancelAnimationFrame(raf); raf = null; }
        }).observe(lienzo);
        addEventListener('resize', medir);
    }

    /* ---------- Vitrina de platos estrella ---------- */
    const vitrina = $('[data-vitrina]');
    if (vitrina) {
        const slides = $$('.vitrina-slide', vitrina);
        const minis = $$('.vitrina-miniaturas button', vitrina);
        const barraV = $('.vitrina-progreso span', vitrina);
        const DURACION = 5500;
        let actual = 0, timer = null;

        const ir = n => {
            actual = (n + slides.length) % slides.length;
            slides.forEach((s, i) => {
                s.classList.toggle('activa', i === actual);
                s.setAttribute('aria-hidden', i !== actual);
                $$('a', s).forEach(a => a.tabIndex = i === actual ? 0 : -1); // solo el botón visible recibe el foco
            });
            minis.forEach((m, i) => { m.classList.toggle('activa', i === actual); m.setAttribute('aria-selected', i === actual); });
            if (barraV) { barraV.style.animation = 'none'; void barraV.offsetWidth; barraV.style.animation = ''; }
        };
        const iniciar = () => {
            if (reducir || slides.length < 2) return;
            clearInterval(timer);
            timer = setInterval(() => ir(actual + 1), DURACION);
            vitrina.classList.remove('pausada');
        };
        const pausar = () => { clearInterval(timer); timer = null; vitrina.classList.add('pausada'); };

        minis.forEach(m => m.addEventListener('click', () => { ir(Number(m.dataset.ir)); iniciar(); }));
        vitrina.addEventListener('mouseenter', pausar);
        vitrina.addEventListener('mouseleave', iniciar);
        document.addEventListener('visibilitychange', () => document.hidden ? pausar() : iniciar());

        // Deslizar con el dedo en el celular
        let x0 = null;
        vitrina.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
        vitrina.addEventListener('touchend', e => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 40) { ir(actual + (dx < 0 ? 1 : -1)); iniciar(); }
            x0 = null;
        });
        if (slides.length < 2 || reducir) vitrina.classList.add('pausada');
        iniciar();
    }

    /* ---------- Carrusel de platos de la portada ---------- */
    const carrusel = $('[data-carrusel]');
    if (carrusel) {
        const imgs = $$('.carrusel-img', carrusel);
        const puntos = $$('.carrusel-puntos button', carrusel);
        const INTERVALO = 4500;
        let actual = 0, timer = null;

        const ir = n => {
            const anterior = actual;
            actual = (n + imgs.length) % imgs.length;
            if (anterior === actual) return;
            imgs[anterior].classList.add('sale');
            setTimeout(() => imgs[anterior].classList.remove('sale'), 700);
            imgs.forEach((img, i) => { img.classList.toggle('activa', i === actual); img.setAttribute('aria-hidden', i !== actual); });
            puntos.forEach((p, i) => p.classList.toggle('activa', i === actual));
        };
        const iniciar = () => {
            if (reducir || imgs.length < 2) return;
            clearInterval(timer);
            timer = setInterval(() => ir(actual + 1), INTERVALO);
        };
        const pausar = () => { clearInterval(timer); timer = null; };

        $('.carrusel-flecha.prev', carrusel)?.addEventListener('click', () => { ir(actual - 1); iniciar(); });
        $('.carrusel-flecha.next', carrusel)?.addEventListener('click', () => { ir(actual + 1); iniciar(); });
        puntos.forEach(p => p.addEventListener('click', () => { ir(Number(p.dataset.ir)); iniciar(); }));
        carrusel.addEventListener('mouseenter', pausar);
        carrusel.addEventListener('mouseleave', iniciar);
        document.addEventListener('visibilitychange', () => document.hidden ? pausar() : iniciar());

        let x0 = null;
        carrusel.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
        carrusel.addEventListener('touchend', e => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 40) { ir(actual + (dx < 0 ? 1 : -1)); iniciar(); }
            x0 = null;
        });
        iniciar();
    }

    /* ---------- Videos del Salón de la Fama (fila horizontal con paginador) ---------- */
    $$('[data-videos]').forEach(videos => {
        const pista = $('.videos-pista', videos);
        const tarjetas = $$('.video-card', videos);
        const paginador = $('.videos-paginador', videos);
        const prev = $('.vf.prev', videos);
        const next = $('.vf.next', videos);
        let pagina = 0;

        // "5,3,2" = videos por página en computadora, tablet y celular
        const [pc, tablet, movil] = (videos.dataset.porPagina || '3,2,1').split(',').map(Number);
        const porPagina = () => (innerWidth >= 980 ? pc : innerWidth >= 640 ? tablet : movil);
        const totalPaginas = () => Math.max(1, Math.ceil(tarjetas.length / porPagina()));

        // Detiene lo que se esté reproduciendo al cambiar de página
        const detener = () => {
            $$('video', videos).forEach(v => v.pause());
            $$('.video-marco[data-original]', videos).forEach(m => { m.innerHTML = m.dataset.original; m.removeAttribute('data-original'); activarYoutube(m); });
        };

        const pintar = () => {
            const n = porPagina(), total = totalPaginas();
            pagina = Math.min(pagina, total - 1);
            videos.style.setProperty('--por-pagina', n);
            pista.style.transform = `translateX(calc(${-pagina} * (100% + var(--video-gap))))`;
            prev.disabled = pagina === 0;
            next.disabled = pagina >= total - 1;
            videos.classList.toggle('una-pagina', total === 1);
            paginador.innerHTML = Array.from({ length: total }, (_, i) =>
                `<button type="button" class="${i === pagina ? 'activa' : ''}" data-pagina="${i}" aria-label="Página ${i + 1}">${i + 1}</button>`
            ).join('');
            tarjetas.forEach((t, i) => { const visible = Math.floor(i / n) === pagina; t.setAttribute('aria-hidden', !visible); $$('button, video', t).forEach(el => el.tabIndex = visible ? 0 : -1); });
        };
        const ir = p => { detener(); pagina = Math.max(0, Math.min(p, totalPaginas() - 1)); pintar(); };

        prev.addEventListener('click', () => ir(pagina - 1));
        next.addEventListener('click', () => ir(pagina + 1));
        paginador.addEventListener('click', e => { const b = e.target.closest('[data-pagina]'); if (b) ir(Number(b.dataset.pagina)); });
        addEventListener('resize', pintar);

        let x0 = null;
        pista.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; }, { passive: true });
        pista.addEventListener('touchend', e => {
            if (x0 === null) return;
            const dx = e.changedTouches[0].clientX - x0;
            if (Math.abs(dx) > 50) ir(pagina + (dx < 0 ? 1 : -1));
            x0 = null;
        });

        // YouTube: se carga solo al tocar "play" (la página carga más rápido)
        function activarYoutube(marco) {
            const b = $('.video-yt', marco);
            if (!b) return;
            b.addEventListener('click', () => {
                marco.dataset.original = marco.innerHTML;
                marco.innerHTML = `<iframe src="${b.dataset.embed}" title="Video" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>`;
            });
        }
        $$('.video-marco', videos).forEach(activarYoutube);
        // Solo un video a la vez (en todas las filas)
        $$('video', videos).forEach(v => v.addEventListener('play', () => $$('[data-videos] video').forEach(o => { if (o !== v) o.pause(); })));

        // Videos subidos: se piden al servidor solo cuando están por verse (no al abrir la portada)
        const cargarVideo = v => { if (v.dataset.src) { v.src = v.dataset.src; v.removeAttribute('data-src'); v.preload = 'metadata'; } };
        if ('IntersectionObserver' in window) {
            const ioVideo = new IntersectionObserver(entradas => entradas.forEach(e => {
                if (e.isIntersecting) { cargarVideo(e.target); ioVideo.unobserve(e.target); }
            }), { rootMargin: '300px 0px' });
            $$('video[data-src]', videos).forEach(v => ioVideo.observe(v));
        } else {
            $$('video[data-src]', videos).forEach(cargarVideo);
        }

        pintar();
    });

    /* ---------- Retos: carrusel de ida y vuelta ---------- */
    const carruselRetos = $('[data-retos-carrusel]');
    if (carruselRetos) {
        const pista = $('.retos-grid', carruselRetos);
        const tarjetas = $$('.reto', pista);
        const PAUSA = 3000;
        let offset = 0, direccion = 1, timer = null, pausado = false;

        const medidas = () => {
            const gap = parseFloat(getComputedStyle(pista).columnGap || getComputedStyle(pista).gap) || 0;
            const ancho = tarjetas[0]?.getBoundingClientRect().width || 0;
            const vista = carruselRetos.clientWidth;
            const total = pista.scrollWidth;
            return { paso: ancho + gap, ancho, vista, max: Math.max(0, total - vista) };
        };
        const btnPrev = $('[data-retos-prev]');
        const btnNext = $('[data-retos-next]');
        const aplicar = animar => {
            pista.style.transition = animar ? '' : 'none';
            pista.style.transform = `translateX(${-offset}px)`;
            // Flechas: se desactivan en los extremos
            const max = Math.max(0, pista.scrollWidth - carruselRetos.clientWidth);
            if (btnPrev) btnPrev.disabled = offset <= 1;
            if (btnNext) btnNext.disabled = offset >= max - 1;
        };
        const ajustar = () => {
            const m = medidas();
            const cabe = m.max <= 1;
            carruselRetos.classList.toggle('estatico', cabe); // si todos caben, quedan centrados sin moverse
            offset = cabe ? 0 : Math.min(Math.max(offset, 0), m.max);
            aplicar(false);
            return m;
        };
        // Arranca con el reto más nuevo en el centro
        const centrarNuevo = () => {
            const m = ajustar();
            const nuevo = $('.reto.es-nuevo', pista);
            if (!nuevo || m.max <= 1) return;
            const i = tarjetas.indexOf(nuevo);
            offset = Math.min(Math.max(i * m.paso + m.ancho / 2 - m.vista / 2, 0), m.max);
            aplicar(false);
        };
        const avanzar = () => {
            const m = medidas();
            if (m.max <= 1 || pausado) return;
            if (direccion === 1 && offset >= m.max - 1) direccion = -1;      // llegó al final: vuelve a la derecha
            else if (direccion === -1 && offset <= 1) direccion = 1;         // llegó al inicio: va a la izquierda
            offset = Math.min(Math.max(offset + direccion * m.paso, 0), m.max);
            aplicar(true);
        };
        const iniciar = () => { if (reducir) return; clearInterval(timer); timer = setInterval(avanzar, PAUSA); };

        carruselRetos.addEventListener('mouseenter', () => { pausado = true; });
        carruselRetos.addEventListener('mouseleave', () => { pausado = false; });
        carruselRetos.addEventListener('focusin', () => { pausado = true; });
        carruselRetos.addEventListener('focusout', () => { pausado = false; });
        document.addEventListener('visibilitychange', () => { pausado = document.hidden; });

        // Deslizar con el dedo
        let x0 = null;
        carruselRetos.addEventListener('touchstart', e => { x0 = e.touches[0].clientX; pausado = true; }, { passive: true });
        carruselRetos.addEventListener('touchend', e => {
            if (x0 !== null) {
                const dx = e.changedTouches[0].clientX - x0;
                if (Math.abs(dx) > 40) {
                    const m = medidas();
                    direccion = dx < 0 ? 1 : -1;
                    offset = Math.min(Math.max(offset + direccion * m.paso, 0), m.max);
                    aplicar(true);
                }
            }
            x0 = null;
            setTimeout(() => { pausado = false; }, 4000);
        });

        // Flechas: avanzan o retroceden un reto; el automático se pausa un momento y sigue en esa dirección
        let reanudar = null;
        const mover = dir => {
            const m = medidas();
            direccion = dir;
            offset = Math.min(Math.max(offset + dir * m.paso, 0), m.max);
            aplicar(true);
            pausado = true;
            clearTimeout(reanudar);
            reanudar = setTimeout(() => { pausado = false; iniciar(); }, 6000);
        };
        btnPrev?.addEventListener('click', () => mover(-1));
        btnNext?.addEventListener('click', () => mover(1));

        addEventListener('resize', ajustar);
        addEventListener('load', centrarNuevo);
        centrarNuevo();
        iniciar();
    }

    /* ---------- Tarjetas con inclinación 3D ---------- */
    if (!reducir && matchMedia('(hover: hover) and (pointer: fine)').matches) {
        $$('.tilt').forEach(c => {
            c.addEventListener('pointermove', e => {
                const r = c.getBoundingClientRect();
                const x = (e.clientX - r.left) / r.width - 0.5;
                const y = (e.clientY - r.top) / r.height - 0.5;
                c.style.transform = `perspective(900px) rotateY(${x * 7}deg) rotateX(${-y * 7}deg) translateY(-6px)`;
                c.style.setProperty('--mx', `${(x + 0.5) * 100}%`);
                c.style.setProperty('--my', `${(y + 0.5) * 100}%`);
            });
            c.addEventListener('pointerleave', () => { c.style.transform = ''; });
        });
    }

    /* ---------- Copiar al portapapeles ---------- */
    $$('[data-copiar]').forEach(b => b.addEventListener('click', async () => {
        const texto = b.dataset.copiar.replace(/\s/g, '');
        try {
            await navigator.clipboard.writeText(texto);
            b.innerHTML = '<i class="ti ti-check"></i>';
            toast('Copiado: ' + texto);
            setTimeout(() => { b.innerHTML = '<i class="ti ti-copy"></i>'; }, 1600);
        } catch { toast('No se pudo copiar', 'alert-circle'); }
    }));

    /* ---------- Subir comprobante con vista previa (pago del saldo) ---------- */
    $$('[data-upload]').forEach(upload => {
        const input = $('input[type=file]', upload);
        const mostrar = f => {
            const lleno = $('.upload-lleno', upload), vacio = $('.upload-vacio', upload);
            if (!f) { lleno.hidden = true; vacio.hidden = false; upload.classList.remove('tiene-archivo'); return; }
            if (f.size > 5 * 1024 * 1024) toast('El archivo pesa más de 5 MB', 'alert-circle');
            const esPdf = f.type === 'application/pdf';
            const img = $('[data-upload-img]', upload);
            img.hidden = esPdf;
            $('[data-upload-pdf]', upload).hidden = !esPdf;
            if (!esPdf) img.src = URL.createObjectURL(f);
            $('[data-upload-nombre]', upload).textContent = f.name;
            lleno.hidden = false; vacio.hidden = true;
            upload.classList.add('tiene-archivo');
            upload.classList.remove('is-invalid');
        };
        input.addEventListener('change', () => mostrar(input.files[0]));
        ['dragenter', 'dragover'].forEach(ev => upload.addEventListener(ev, e => { e.preventDefault(); upload.classList.add('arrastrando'); }));
        ['dragleave', 'drop'].forEach(ev => upload.addEventListener(ev, () => upload.classList.remove('arrastrando')));
        upload.addEventListener('drop', e => {
            e.preventDefault();
            if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; mostrar(input.files[0]); }
        });
        // Evita el doble envío
        upload.closest('form')?.addEventListener('submit', e => {
            const btn = $('button[type=submit]', e.target);
            if (btn) { btn.disabled = true; btn.innerHTML = '<i class="ti ti-loader-2"></i> Enviando…'; }
        });
    });

    /* ---------- Pestañas de la carta ---------- */
    $$('.carta-tabs button').forEach(b => b.addEventListener('click', () => {
        $$('.carta-tabs button').forEach(x => { x.classList.toggle('active', x === b); x.setAttribute('aria-selected', x === b); });
        $$('.carta-panel').forEach(p => p.classList.toggle('active', p.id === b.dataset.tab));
    }));

    /* ---------- FAQ: solo una abierta a la vez ---------- */
    $$('.faq-item').forEach(d => d.addEventListener('toggle', () => {
        if (d.open) $$('.faq-item').forEach(o => { if (o !== d) o.open = false; });
    }));

    /* =========================================================
       FORMULARIO DE RESERVA
       ========================================================= */
    const form = $('#form-reserva');
    const sel = $('#reto_id');
    const fecha = $('#fecha');
    const fechaError = $('#fecha-error');
    const chipsFechas = $('#fechas-chips');
    const horasMsg = $('#horas-msg');
    const DIAS = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
    const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'set', 'oct', 'nov', 'dic'];
    const iso = d => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

    const opcion = () => sel ? sel.options[sel.selectedIndex] : null;

    const setTexto = (sel, txt) => { const el = $(sel); if (el && txt !== undefined) el.textContent = txt; };

    const actualizarMontos = () => {
        const o = opcion();
        if (!o) return;
        setTexto('#monto', o.dataset.adelanto);
        setTexto('#saldo', o.dataset.saldo);
        // Resumen lateral
        setTexto('#rr-nombre', o.dataset.nombre);
        setTexto('#rr-tiempo', o.dataset.tiempo);
        setTexto('#rr-premio', o.dataset.premio);
        setTexto('#rr-inscripcion', o.dataset.inscripcion);
        const img = $('#rr-img');
        if (img && o.dataset.img && img.getAttribute('src') !== o.dataset.img) {
            img.classList.add('cambiando');
            setTimeout(() => { img.src = o.dataset.img; img.style.objectPosition = o.dataset.pos; img.classList.remove('cambiando'); }, 180);
        }
        // Actualiza la URL para poder compartir el enlace con el reto elegido
        if (history.replaceState) history.replaceState(null, '', `?reto=${o.value}`);
    };

    const actualizarResumenFecha = () => {
        if (!$('#rr-fecha')) return;
        if (fecha.value && validarDia()) {
            const d = new Date(fecha.value + 'T12:00:00');
            setTexto('#rr-fecha', d.toLocaleDateString('es-PE', { weekday: 'long', day: 'numeric', month: 'long' }).replace(/^./, c => c.toUpperCase()));
        } else {
            setTexto('#rr-fecha', 'Por elegir');
        }
        const h = $('input[name="hora"]:checked');
        setTexto('#rr-hora', h ? h.closest('.hora-chip').querySelector('b').textContent : 'Por elegir');
    };

    const pintarFechas = () => {
        const o = opcion();
        if (!o || !chipsFechas) return;
        const dias = JSON.parse(o.dataset.dias);
        const d = new Date(fecha.min + 'T12:00:00');
        const lista = [];
        for (let i = 0; i < 60 && lista.length < 6; i++, d.setDate(d.getDate() + 1)) {
            if (dias.includes(d.getDay())) lista.push(new Date(d));
        }
        chipsFechas.innerHTML = lista.map(x => `
            <button type="button" class="fecha-chip ${iso(x) === fecha.value ? 'active' : ''}" data-fecha="${iso(x)}">
                <small>${DIAS[x.getDay()]}</small><b>${x.getDate()}</b><small>${MESES[x.getMonth()]}</small>
            </button>`).join('') +
            `<button type="button" class="fecha-chip otra" data-otra><i class="ti ti-calendar-plus"></i><small>Otra</small></button>`;
    };

    const validarDia = () => {
        const o = opcion();
        if (!o || !fecha.value) return true;
        const dia = new Date(fecha.value + 'T12:00:00').getDay();
        const ok = JSON.parse(o.dataset.dias).includes(dia);
        fechaError.textContent = ok ? '' : 'Este reto solo está disponible los ' + o.dataset.diasTexto + '.';
        fecha.classList.toggle('is-invalid', !ok);
        return ok;
    };

    let consulta = 0;
    const cargarHoras = async () => {
        const radios = $$('input[name="hora"]');
        const reset = texto => {
            radios.forEach(r => { r.disabled = false; r.closest('.hora-chip').classList.remove('lleno'); $('[data-cupos]', r.closest('.hora-chip')).textContent = ''; });
            horasMsg.textContent = texto;
        };
        if (!fecha.value || !sel) { reset('Elige una fecha para ver las horas libres.'); return; }
        if (!validarDia()) {
            radios.forEach(r => { r.disabled = true; r.checked = false; });
            horasMsg.textContent = 'Elige un día disponible para este reto.';
            return;
        }
        const id = ++consulta;
        horasMsg.innerHTML = '<i class="ti ti-loader-2 girar"></i> Consultando disponibilidad…';
        try {
            const url = `${form.dataset.disponibilidad}?fecha=${fecha.value}&reto_id=${sel.value}`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (id !== consulta) return; // llegó una consulta más nueva
            if (!data.horas) {
                radios.forEach(r => { r.disabled = true; r.checked = false; });
                horasMsg.textContent = data.mensaje || 'Fecha no disponible.';
                return;
            }
            const libres = Object.fromEntries(data.horas.map(h => [h.hora, h.libres]));
            radios.forEach(r => {
                const n = libres[r.value] ?? 0;
                const chip = r.closest('.hora-chip');
                r.disabled = n === 0;
                if (n === 0) r.checked = false;
                chip.classList.toggle('lleno', n === 0);
                chip.classList.toggle('ultimo', n === 1);
                $('[data-cupos]', chip).textContent = n === 0 ? 'Lleno' : (n === 1 ? '¡Último cupo!' : `${n} cupos`);
            });
            horasMsg.textContent = data.mensaje || `Horas libres para el ${data.fecha_texto.toLowerCase()}.`;
        } catch {
            reset('No pudimos consultar la disponibilidad. Puedes enviar igual tu reserva.');
        }
    };

    if (form && sel) {
        sel.addEventListener('change', () => {
            actualizarMontos();
            pintarFechas();
            cargarHoras();
        });
        fecha.addEventListener('change', () => {
            $$('.fecha-chip', chipsFechas).forEach(c => c.classList.toggle('active', c.dataset.fecha === fecha.value));
            cargarHoras().then(actualizarResumenFecha);
            actualizarResumenFecha();
        });
        $$('input[name="hora"]').forEach(r => r.addEventListener('change', actualizarResumenFecha));

        // Indicador de pasos (1 · 2 · 3) según la parte del formulario visible
        const pasosLi = $$('.progreso-pasos li');
        if (pasosLi.length && 'IntersectionObserver' in window) {
            const ioPasos = new IntersectionObserver(entradas => entradas.forEach(e => {
                if (!e.isIntersecting) return;
                const n = Number(e.target.dataset.paso);
                pasosLi.forEach((li, i) => { li.classList.toggle('activo', i + 1 === n); li.classList.toggle('hecho', i + 1 < n); });
            }), { rootMargin: '-30% 0px -60% 0px' });
            $$('.paso-titulo[data-paso]').forEach(p => ioPasos.observe(p));
        }
        chipsFechas?.addEventListener('click', e => {
            const b = e.target.closest('.fecha-chip');
            if (!b) return;
            if (b.dataset.otra !== undefined) {
                fecha.classList.add('mostrar');
                try { fecha.showPicker(); } catch { fecha.focus(); }
                return;
            }
            fecha.value = b.dataset.fecha;
            fecha.dispatchEvent(new Event('change'));
        });

        // Si la fecha elegida no está entre los botones, mostrar el selector nativo
        if (fecha.value) fecha.classList.add('mostrar');

        actualizarMontos();
        pintarFechas();
        if (fecha.value) cargarHoras().then(actualizarResumenFecha);

        // Comprobante: vista previa y arrastrar
        const upload = $('#upload');
        const input = $('input[type=file]', upload);
        const mostrarArchivo = f => {
            const lleno = $('.upload-lleno', upload);
            const vacio = $('.upload-vacio', upload);
            if (!f) { lleno.hidden = true; vacio.hidden = false; upload.classList.remove('tiene-archivo'); return; }
            if (f.size > 5 * 1024 * 1024) toast('El archivo pesa más de 5 MB', 'alert-circle');
            const esPdf = f.type === 'application/pdf';
            const img = $('#upload-img');
            img.hidden = esPdf;
            $('#upload-pdf').hidden = !esPdf;
            if (!esPdf) img.src = URL.createObjectURL(f);
            $('#upload-nombre').textContent = f.name;
            lleno.hidden = false; vacio.hidden = true;
            upload.classList.add('tiene-archivo');
            upload.classList.remove('is-invalid');
        };
        input.addEventListener('change', () => mostrarArchivo(input.files[0]));
        ['dragenter', 'dragover'].forEach(ev => upload.addEventListener(ev, e => { e.preventDefault(); upload.classList.add('arrastrando'); }));
        ['dragleave', 'drop'].forEach(ev => upload.addEventListener(ev, () => upload.classList.remove('arrastrando')));
        upload.addEventListener('drop', e => {
            e.preventDefault();
            if (e.dataTransfer.files.length) { input.files = e.dataTransfer.files; mostrarArchivo(input.files[0]); }
        });

        // Solo números en celular y DNI
        ['#celular', '#dni'].forEach(s => $(s)?.addEventListener('input', e => { e.target.value = e.target.value.replace(/\D/g, ''); }));

        // Envío
        form.addEventListener('submit', e => {
            const faltan = [];
            if (!fecha.value || !validarDia()) faltan.push(fecha);
            if (!$('input[name="hora"]:checked')) faltan.push($('#horas-chips'));
            if (faltan.length) {
                e.preventDefault();
                if (!$('input[name="hora"]:checked')) horasMsg.innerHTML = '<span style="color:#f87171">Elige una hora.</span>';
                faltan[0].scrollIntoView({ behavior: reducir ? 'auto' : 'smooth', block: 'center' });
                toast('Completa la fecha y la hora', 'alert-circle');
                return;
            }
            const btn = $('#btn-reservar');
            btn.disabled = true;
            btn.innerHTML = '<i class="ti ti-loader-2 girar"></i> Enviando reserva…';
        });

        // Si volvió con errores, lleva al primer campo con problema
        if (form.querySelector('.alert-error')) {
            const primero = form.querySelector('.is-invalid, .field-error:not(:empty)');
            primero?.scrollIntoView({ block: 'center' });
        }
    }

    // Botones "Reservar" de las tarjetas: preseleccionan el reto
    const elegirReto = id => {
        if (!sel) return;
        sel.value = id;
        sel.dispatchEvent(new Event('change'));
        sel.classList.add('destello');
        setTimeout(() => sel.classList.remove('destello'), 1200);
    };
    $$('[data-elegir-reto]').forEach(b => b.addEventListener('click', () => elegirReto(b.dataset.elegirReto)));

    /* =========================================================
       FICHA DEL RETO + CRONÓMETRO
       ========================================================= */
    const modal = $('#reto-modal');
    if (modal && window.RETOS) {
        const fg = $('#t-fg');
        const txt = $('#t-txt');
        const play = $('#t-play');
        const CIRC = 2 * Math.PI * 52;
        fg.style.strokeDasharray = CIRC;
        let total = 0, restante = 0, intervalo = null, retoActual = null;

        const mmss = s => `${String(Math.floor(s / 60)).padStart(2, '0')}:${String(s % 60).padStart(2, '0')}`;
        const pintar = () => {
            txt.textContent = mmss(restante);
            fg.style.strokeDashoffset = CIRC * (1 - restante / total);
            fg.classList.toggle('urgente', restante <= Math.min(60, total * 0.2));
        };
        const parar = () => { clearInterval(intervalo); intervalo = null; play.innerHTML = '<i class="ti ti-player-play"></i> Iniciar'; };
        const reiniciar = () => { parar(); restante = total; modal.classList.remove('tiempo'); pintar(); };

        play.addEventListener('click', () => {
            if (intervalo) { parar(); play.innerHTML = '<i class="ti ti-player-play"></i> Seguir'; return; }
            if (restante === 0) reiniciar();
            play.innerHTML = '<i class="ti ti-player-pause"></i> Pausar';
            intervalo = setInterval(() => {
                restante = Math.max(0, restante - 1);
                pintar();
                if (restante === 0) {
                    parar();
                    modal.classList.add('tiempo');
                    txt.textContent = '¡TIEMPO!';
                    toast('¡Se acabó el tiempo! ¿Lo habrías logrado?', 'alarm');
                }
            }, 1000);
        });
        $('#t-reset').addEventListener('click', reiniciar);

        const abrir = id => {
            const r = window.RETOS.find(x => String(x.id) === String(id));
            if (!r) return;
            retoActual = r;
            $('#rm-img').src = r.imagen;
            $('#rm-img').style.objectPosition = r.pos;
            $('#rm-img').alt = r.nombre;
            $('#rm-tag').textContent = r.etiqueta || '';
            $('#rm-tag').hidden = !r.etiqueta;
            $('#rm-modalidad').textContent = r.modalidad;
            $('#rm-nombre').textContent = r.nombre;
            $('#rm-desc').textContent = r.descripcion || '';
            $('#rm-premio').textContent = r.premio;
            $('#rm-tiempo').textContent = r.tiempo;
            $('#rm-part').textContent = r.participantes;
            $('#rm-dias').textContent = r.dias;
            $('#rm-adelanto').textContent = r.adelanto;
            $('#rm-inscripcion').textContent = r.inscripcion;
            const sinFoto = /logo\.(jpg|png)$/.test(r.imagen);
            $('#rm-img').closest('.rm-img').classList.toggle('sin-foto', sinFoto);
            if (sinFoto) $('#rm-img').src = r.imagen.replace(/logo\.jpg$/, 'logo.png'); // logo sin fondo
            $('#rm-saldo').textContent = r.saldo;
            const ul = $('#rm-reglas');
            ul.innerHTML = '';
            r.reglas.forEach(t => { const li = document.createElement('li'); li.textContent = t; ul.appendChild(li); });
            $('#rm-reglas-box').hidden = r.reglas.length === 0;
            total = r.segundos;
            reiniciar();
            btnReservar.href = `${urlReservar}?reto=${r.id}`;
            btnReservar.hidden = r.reservable === false; // retos sin días aún no se pueden reservar
            btnReservar.closest('.rm-pie').hidden = r.reservable === false;
            modal.showModal();
            document.documentElement.classList.add('modal-abierto'); // evita que la página de fondo se desplace
            $('.rm-body', modal).scrollTop = 0;
        };
        $$('[data-ver-reto]').forEach(b => b.addEventListener('click', () => abrir(b.dataset.verReto)));
        $$('[data-cerrar]', modal).forEach(b => b.addEventListener('click', () => modal.close()));
        const btnReservar = $('#rm-reservar');
        const urlReservar = btnReservar.getAttribute('href');
        modal.addEventListener('click', e => { if (e.target === modal) modal.close(); });
        modal.addEventListener('close', () => { parar(); document.documentElement.classList.remove('modal-abierto'); });
    }
})();
