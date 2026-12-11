/*
 * Fondo animado: guirnalda de luces navideñas en el borde superior,
 * estrellas que titilan y alguna estrella fugaz ocasional.
 *
 * - Los focos se turnan entre varias secuencias (como las series reales):
 *   destello, persecución, alternado y cambio de color; cada ~9 s pasan
 *   a la siguiente con una transición suave.
 * - El cable se mece ligeramente.
 * - Ligero (canvas, sin red) y adaptable a cualquier resolución.
 * - Si el sistema pide reducir movimiento, dibuja un solo cuadro estático.
 */
(function () {
    const canvas = document.getElementById('fondo-guirnalda');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const reducirMovimiento = window.matchMedia('(prefers-reduced-motion: reduce)');
    const TAU = Math.PI * 2;

    // Rojo, verde, dorado, azul, naranja
    const COLORES = [[255, 90, 90], [61, 220, 132], [241, 207, 95], [90, 180, 255], [255, 159, 67]];
    const SECUENCIAS = ['destello', 'persecucion', 'alternado', 'colores'];
    const DURACION_SECUENCIA = 9000;
    const TRANSICION = 1200;

    let W = 0, H = 0, escena = null, raf = null;

    const azar = (a, b) => a + Math.random() * (b - a);
    const mezclar = (a, b, k) => a + (b - a) * k;
    const suave = k => k * k * (3 - 2 * k);

    function crearEscena() {
        const dpr = Math.min(window.devicePixelRatio || 1, 1.5);
        W = window.innerWidth;
        H = window.innerHeight;
        canvas.width = Math.round(W * dpr);
        canvas.height = Math.round(H * dpr);
        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        const vmin = Math.min(W, H) / 100;
        const separacion = Math.max(38, 6.5 * vmin);

        const focos = [];
        for (let i = 0, x = separacion / 2; x < W + separacion; i++, x += separacion) {
            focos.push({ i, x, color: i % COLORES.length, fase: azar(0, TAU), velocidad: azar(700, 1500) });
        }

        const cantidadEstrellas = Math.min(130, Math.round((W * H) / 9500));
        const estrellas = Array.from({ length: cantidadEstrellas }, () => {
            const dorada = Math.random() < 0.12;
            return {
                x: azar(0, W),
                y: azar(H * 0.16, H),
                r: dorada ? azar(1.2, 2) : azar(0.5, 1.5),
                base: azar(0.12, 0.35),
                fase: azar(0, TAU),
                velocidad: azar(900, 2600),
                dorada,
            };
        });

        const fondo = ctx.createLinearGradient(0, 0, 0, H);
        fondo.addColorStop(0, '#0a1224');
        fondo.addColorStop(1, '#16233f');

        escena = {
            vmin, focos, estrellas, fondo,
            alto: 3 * vmin,
            caida: 4 * vmin,
            radio: Math.max(5, 0.9 * vmin),
            grosor: Math.max(2, 0.3 * vmin),
            fugaz: null,
            proximaFugaz: performance.now() + azar(5000, 9000),
        };
    }

    // Altura del cable en x; la caída varía un poco con el tiempo (vaivén)
    function alturaCable(x, t) {
        const tramo = W / 2;
        const vaiven = 1 + 0.1 * Math.sin(t / 2600 + (x < tramo ? 0 : 1.7));
        return escena.alto + escena.caida * vaiven * Math.sin(Math.PI * ((x % tramo) / tramo));
    }

    // Intensidad (0–1) de un foco según la secuencia
    function intensidad(secuencia, f, n, t) {
        switch (secuencia) {
            case 'destello':
                return 0.55 + 0.45 * Math.sin(t / f.velocidad + f.fase);
            case 'persecucion': {
                const largo = n + 6;
                const pos = (t / 110) % largo;
                let d = Math.abs(f.i - pos);
                d = Math.min(d, largo - d);
                return 0.25 + 0.75 * Math.exp(-(d * d) / 3);
            }
            case 'alternado':
                return 0.6 + 0.4 * Math.tanh(4 * Math.sin(t / 650 * Math.PI + f.i * Math.PI));
            case 'colores':
                return 0.75 + 0.25 * Math.sin(t / 900 + f.i * 0.6);
        }
        return 1;
    }

    // Color [r,g,b] de un foco según la secuencia (en "colores" rota suavemente)
    function colorFoco(secuencia, f, t) {
        if (secuencia !== 'colores') return COLORES[f.color];
        const avance = t / 1400 + f.i * 0.35;
        const k = avance - Math.floor(avance);
        const a = COLORES[(f.color + Math.floor(avance)) % COLORES.length];
        const b = COLORES[(f.color + Math.floor(avance) + 1) % COLORES.length];
        const s = suave(k);
        return [mezclar(a[0], b[0], s), mezclar(a[1], b[1], s), mezclar(a[2], b[2], s)];
    }

    function dibujarEstrellas(t) {
        for (const e of escena.estrellas) {
            // Potencia 3: casi siempre tenues, con destellos breves
            const pulso = Math.pow(0.5 + 0.5 * Math.sin(t / e.velocidad + e.fase), 3);
            const alfa = Math.min(1, e.base + 0.75 * pulso);
            ctx.globalAlpha = alfa;
            ctx.fillStyle = e.dorada ? '#f1cf5f' : '#ffffff';
            ctx.beginPath();
            ctx.arc(e.x, e.y, e.r, 0, TAU);
            ctx.fill();

            // Las doradas hacen un pequeño destello en cruz al brillar más
            if (e.dorada && pulso > 0.55) {
                const largo = e.r * (3 + 5 * pulso);
                ctx.globalAlpha = (pulso - 0.55) * 1.6;
                ctx.strokeStyle = '#ffe9a8';
                ctx.lineWidth = 1;
                ctx.beginPath();
                ctx.moveTo(e.x - largo, e.y); ctx.lineTo(e.x + largo, e.y);
                ctx.moveTo(e.x, e.y - largo); ctx.lineTo(e.x, e.y + largo);
                ctx.stroke();
            }
        }
        ctx.globalAlpha = 1;
    }

    function dibujarFugaz(t) {
        if (!escena.fugaz && t > escena.proximaFugaz) {
            escena.fugaz = {
                x: azar(W * 0.1, W * 0.65),
                y: azar(H * 0.15, H * 0.4),
                inicio: t,
                vx: azar(0.55, 0.8) * escena.vmin / 10,
                vy: azar(0.2, 0.32) * escena.vmin / 10,
            };
        }
        const f = escena.fugaz;
        if (!f) return;

        const vida = (t - f.inicio) / 1100; // dura ~1.1 s
        if (vida >= 1) {
            escena.fugaz = null;
            escena.proximaFugaz = t + azar(9000, 16000);
            return;
        }
        const recorrido = (t - f.inicio);
        const x = f.x + f.vx * recorrido;
        const y = f.y + f.vy * recorrido;
        const cola = 14 * escena.vmin;
        const ang = Math.atan2(f.vy, f.vx);
        const x0 = x - Math.cos(ang) * cola;
        const y0 = y - Math.sin(ang) * cola;
        const alfa = Math.sin(vida * Math.PI); // aparece y se desvanece
        const g = ctx.createLinearGradient(x0, y0, x, y);
        g.addColorStop(0, 'rgba(255,255,255,0)');
        g.addColorStop(1, `rgba(255,240,200,${0.9 * alfa})`);
        ctx.strokeStyle = g;
        ctx.lineWidth = Math.max(1.5, 0.25 * escena.vmin);
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(x0, y0);
        ctx.lineTo(x, y);
        ctx.stroke();
    }

    function dibujarGuirnalda(t) {
        const { focos, radio, grosor } = escena;

        // Secuencia actual y siguiente, con transición suave entre ambas
        const ciclo = t / DURACION_SECUENCIA;
        const idx = Math.floor(ciclo) % SECUENCIAS.length;
        const actual = SECUENCIAS[idx];
        const siguiente = SECUENCIAS[(idx + 1) % SECUENCIAS.length];
        const enCiclo = (t % DURACION_SECUENCIA);
        const k = enCiclo > DURACION_SECUENCIA - TRANSICION
            ? suave((enCiclo - (DURACION_SECUENCIA - TRANSICION)) / TRANSICION)
            : 0;

        // Cable
        ctx.strokeStyle = 'rgba(40, 60, 40, 0.9)';
        ctx.lineWidth = grosor;
        ctx.beginPath();
        for (let x = 0; x <= W; x += 6) {
            const y = alturaCable(x, t);
            if (x === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        ctx.stroke();

        const n = focos.length;
        for (const f of focos) {
            const yCable = alturaCable(f.x, t);
            // Inclinación del foco según la pendiente del cable
            const pendiente = (alturaCable(f.x + 2, t) - alturaCable(f.x - 2, t)) / 4;
            const angulo = Math.atan(pendiente) * 0.8;
            const cx = f.x - Math.sin(angulo) * radio * 1.2;
            const cy = yCable + Math.cos(angulo) * radio * 1.6;

            const brillo = mezclar(intensidad(actual, f, n, t), intensidad(siguiente, f, n, t), k);
            const c1 = colorFoco(actual, f, t), c2 = colorFoco(siguiente, f, t);
            const rgb = `${Math.round(mezclar(c1[0], c2[0], k))},${Math.round(mezclar(c1[1], c2[1], k))},${Math.round(mezclar(c1[2], c2[2], k))}`;

            // Halo
            const halo = ctx.createRadialGradient(cx, cy, 0, cx, cy, radio * 5.5);
            halo.addColorStop(0, `rgba(${rgb},${0.45 * brillo})`);
            halo.addColorStop(1, `rgba(${rgb},0)`);
            ctx.fillStyle = halo;
            ctx.beginPath();
            ctx.arc(cx, cy, radio * 5.5, 0, TAU);
            ctx.fill();

            // Socket
            ctx.save();
            ctx.translate(cx, cy);
            ctx.rotate(angulo);
            ctx.fillStyle = '#2b3a2b';
            ctx.fillRect(-radio * 0.45, -radio * 1.75, radio * 0.9, radio * 0.75);

            // Foco
            ctx.globalAlpha = 0.45 + 0.55 * brillo;
            ctx.fillStyle = `rgb(${rgb})`;
            ctx.beginPath();
            ctx.ellipse(0, 0, radio * 0.8, radio * 1.15, 0, 0, TAU);
            ctx.fill();

            // Reflejo
            ctx.globalAlpha = 0.35 * brillo;
            ctx.fillStyle = '#ffffff';
            ctx.beginPath();
            ctx.ellipse(-radio * 0.25, -radio * 0.35, radio * 0.2, radio * 0.35, 0, 0, TAU);
            ctx.fill();
            ctx.restore();
        }
        ctx.globalAlpha = 1;
    }

    function dibujar(t) {
        ctx.fillStyle = escena.fondo;
        ctx.fillRect(0, 0, W, H);
        dibujarEstrellas(t);
        if (!reducirMovimiento.matches) dibujarFugaz(t);
        dibujarGuirnalda(t);
    }

    function animar(t) {
        dibujar(t);
        raf = window.requestAnimationFrame(animar);
    }

    function iniciar() {
        window.cancelAnimationFrame(raf);
        crearEscena();
        if (reducirMovimiento.matches) {
            dibujar(0);
        } else {
            raf = window.requestAnimationFrame(animar);
        }
    }

    let espera = null;
    window.addEventListener('resize', () => {
        clearTimeout(espera);
        espera = setTimeout(iniciar, 150);
    });
    reducirMovimiento.addEventListener?.('change', iniciar);

    iniciar();
})();
