document.addEventListener('DOMContentLoaded', function () {
    const $ = id => document.getElementById(id);
    const initialScreen = $('initial-screen');
    const premiosScreen = $('premios-screen');
    const ruletaScreen = $('ruleta-screen');
    const finRifaScreen = $('fin-rifa-screen');
    const ganadoresScreen = $('ganadores-screen');
    const premiosContainer = $('premios-container');
    const startBtn = $('start-btn');
    const escenario = $('rf-escenario');
    const ganadorFinal = $('ganador-final-container');
    const btnContinuar = $('btn-continuar');
    const btnVerGanadores = $('btn-ver-ganadores');
    const btnVolverInicio = $('btn-volver-inicio');

    const modalGanadores = new bootstrap.Modal($('modalGanadores'));
    const modalSorteoEspecial = new bootstrap.Modal($('modalSorteoEspecial'));
    const modalNuevoPremio = new bootstrap.Modal($('modalNuevoPremio'));

    const formatoNumero = new Intl.NumberFormat('es-MX');
    const reducirMovimiento = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const esperar = ms => new Promise(r => setTimeout(r, ms));
    const visible = el => el && !el.classList.contains('hidden');

    let premioSeleccionado = null;
    let empleadosDisponibles = [];
    let animacionActiva = false;
    let sorteoId = 0; // cambia al cancelar: un sorteo viejo ya no muestra resultados

    function escaparHtml(texto) {
        const div = document.createElement('div');
        div.textContent = texto ?? '';
        return div.innerHTML;
    }

    async function leerJson(res) {
        try { return await res.json(); } catch { return {}; }
    }

    function aviso(texto, icono = 'bi-check-circle-fill') {
        const el = document.createElement('div');
        el.className = 'rf-toast';
        el.setAttribute('role', 'status');
        el.innerHTML = `<i class="bi ${icono}" aria-hidden="true"></i><span>${escaparHtml(texto)}</span>`;
        document.body.appendChild(el);
        setTimeout(() => el.remove(), 4200);
    }

    // ==================================================================
    // Carrete de nombres: una tira que se desliza y frena en el ganador
    // ==================================================================
    function crearCarrete(tira) {
        let animacion = null;
        return {
            /** Resuelve true al detenerse en el ganador, false si se canceló. */
            async girar(nombres, ganador, duracion) {
                animacion?.cancel();
                const filas = parseInt(getComputedStyle(tira.parentElement).getPropertyValue('--rf-filas'), 10) || 5;
                const centro = Math.floor(filas / 2);
                const rapido = reducirMovimiento();
                const total = rapido ? 12 : 72;
                const lista = Array.from({ length: total }, () => nombres[Math.floor(Math.random() * nombres.length)]);
                const indiceGanador = total - centro - 1;
                lista[indiceGanador] = ganador;

                tira.replaceChildren(...lista.map(n => {
                    const fila = document.createElement('div');
                    fila.textContent = n;
                    return fila;
                }));
                const alto = tira.firstElementChild.getBoundingClientRect().height;
                const destino = -(indiceGanador - centro) * alto;

                animacion = tira.animate(
                    [{ transform: 'translateY(0)' }, { transform: `translateY(${destino}px)` }],
                    { duration: rapido ? 900 : duracion, easing: 'cubic-bezier(0.12, 0.6, 0.08, 1)', fill: 'forwards' }
                );
                try {
                    await animacion.finished;
                } catch {
                    return false;
                }
                tira.children[indiceGanador].classList.add('rf-elegido');
                return true;
            },
            cancelar() {
                animacion?.cancel();
            },
        };
    }

    const carrete = crearCarrete($('rf-tira'));
    const carreteEspecial = crearCarrete($('rf-tira-especial'));

    // ==================================================================
    // Confeti al anunciar un ganador
    // ==================================================================
    const confeti = (() => {
        const canvas = $('rf-confeti');
        const ctx = canvas.getContext('2d');
        const colores = ['#f1cf5f', '#ffe28a', '#ffffff', '#e8604c', '#3fbf7f', '#5aa9ff'];
        let piezas = [];
        let cuadro = null;

        function detener() {
            cancelAnimationFrame(cuadro);
            cuadro = null;
            piezas = [];
            ctx.clearRect(0, 0, canvas.width, canvas.height);
        }

        function lanzar() {
            if (reducirMovimiento()) return;
            detener();
            const dpr = window.devicePixelRatio || 1;
            const w = window.innerWidth;
            const h = window.innerHeight;
            canvas.width = w * dpr;
            canvas.height = h * dpr;
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            const escala = Math.min(w, h) / 800;

            for (let i = 0; i < 200; i++) {
                const izquierda = i % 2 === 0;
                const angulo = (izquierda ? -60 : -120) + (Math.random() - 0.5) * 40;
                const rapidez = (14 + Math.random() * 12) * Math.max(0.7, escala);
                piezas.push({
                    x: izquierda ? 0 : w,
                    y: h * 0.85,
                    vx: Math.cos(angulo * Math.PI / 180) * rapidez,
                    vy: Math.sin(angulo * Math.PI / 180) * rapidez,
                    giro: Math.random() * Math.PI,
                    vgiro: (Math.random() - 0.5) * 0.3,
                    ancho: (6 + Math.random() * 8) * Math.max(0.8, escala),
                    alto: (10 + Math.random() * 10) * Math.max(0.8, escala),
                    color: colores[i % colores.length],
                });
            }

            const inicio = performance.now();
            const paso = ahora => {
                const t = ahora - inicio;
                ctx.clearRect(0, 0, w, h);
                for (const p of piezas) {
                    p.vy += 0.35;
                    p.vx *= 0.985;
                    p.vy *= 0.985;
                    p.x += p.vx + Math.sin((t / 300) + p.giro) * 0.8;
                    p.y += p.vy;
                    p.giro += p.vgiro;
                    ctx.save();
                    ctx.globalAlpha = t > 4000 ? Math.max(0, 1 - (t - 4000) / 1000) : 1;
                    ctx.translate(p.x, p.y);
                    ctx.rotate(p.giro);
                    ctx.fillStyle = p.color;
                    ctx.fillRect(-p.ancho / 2, -p.alto / 2, p.ancho, p.alto * Math.abs(Math.cos(p.giro * 2)));
                    ctx.restore();
                }
                if (t < 5000) cuadro = requestAnimationFrame(paso);
                else detener();
            };
            cuadro = requestAnimationFrame(paso);
        }

        return { lanzar, detener };
    })();

    // ==================================================================
    // Navegación entre pantallas
    // ==================================================================
    function ocultarPantallas() {
        [premiosScreen, ruletaScreen, finRifaScreen, ganadoresScreen].forEach(p => p.classList.add('hidden'));
    }

    function mostrarInicio() {
        window.SelectorPremios?.ocultar();
        ocultarPantallas();
        initialScreen.classList.remove('hidden');
        document.body.classList.add('en-inicio');
        cargarEstado();
    }

    function ocultarInicio() {
        initialScreen.classList.add('hidden');
        document.body.classList.remove('en-inicio');
    }

    // Mientras gira el carrete no se puede abrir otra cosa que cambie ganadores o premios
    function marcarSorteo(activo) {
        animacionActiva = activo;
        document.querySelectorAll('[data-rifa-accion="ganadores"], [data-rifa-accion="especial"], [data-rifa-accion="nuevo-premio"]')
            .forEach(b => { b.disabled = activo; });
    }

    function cancelarSorteo() {
        sorteoId++;
        carrete.cancelar();
        marcarSorteo(false);
    }

    function irAInicio() {
        cancelarSorteo();
        confeti.detener();
        mostrarInicio();
    }

    // ==================================================================
    // Elegir premio
    // ==================================================================
    startBtn?.addEventListener('click', () => cargarPremios());

    async function cargarPremios(enfocar = null) {
        ocultarInicio();
        ocultarPantallas();

        // Selector nuevo (escenario + tablero); si no está activo, se usa la cuadrícula clásica
        if (window.SelectorPremios) {
            try {
                const quedan = await window.SelectorPremios.mostrar(enfocar);
                if (!quedan) mostrarFinRifa();
            } catch (e) {
                console.error(e);
                alert('Error al cargar premios.');
                mostrarInicio();
            }
            return;
        }

        try {
            const res = await fetch('/premios-disponibles');
            const premios = await res.json();
            if (premios.length === 0) {
                mostrarFinRifa();
                return;
            }
            premiosScreen.classList.remove('hidden');
            premiosContainer.innerHTML = premios.map(p => {
                let cls = 'premio-card';
                if (p.pm) cls += ' pm';
                else if (p.pdi) cls += ' pdi';
                return `<div class="${cls}"
                    data-id="${escaparHtml(String(p.id))}"
                    data-nombre="${escaparHtml(p.premio)}"
                    data-num="${escaparHtml(p.numero_premio)}">
                    #${escaparHtml(p.numero_premio)}<br>${escaparHtml(p.premio)}
                </div>`;
            }).join('');
        } catch (e) {
            alert('Error al cargar premios.');
        }
    }

    premiosContainer?.addEventListener('click', (e) => {
        const card = e.target.closest('.premio-card');
        if (!card) return;
        rifarPremio({
            id: card.dataset.id,
            nombre: card.dataset.nombre,
            numero: card.dataset.num,
        });
    });

    async function iconoDe(nombre) {
        try {
            const res = await fetch(`/premios/icono?nombre=${encodeURIComponent(nombre)}`);
            return (await res.json()).icono || 'bi-gift';
        } catch {
            return 'bi-gift';
        }
    }

    // ==================================================================
    // Sorteo
    // ==================================================================
    async function rifarPremio(premio) {
        if (animacionActiva) return;
        premioSeleccionado = { ...premio, icono: premio.icono || await iconoDe(premio.nombre) };

        try {
            const res = await fetch('/empleados-disponibles');
            empleadosDisponibles = await res.json();
            if (empleadosDisponibles.length === 0) {
                alert('No quedan participantes disponibles para este premio.');
                return;
            }
        } catch (e) {
            alert('Error al cargar empleados.');
            return;
        }

        $('premio-activo-icono').className = `bi ${premioSeleccionado.icono}`;
        $('premio-activo-numero').textContent = `PREMIO #${premioSeleccionado.numero}`;
        $('premio-activo-nombre').textContent = premioSeleccionado.nombre;
        $('rf-participantes').textContent = formatoNumero.format(empleadosDisponibles.length);

        window.SelectorPremios?.ocultar();
        ocultarPantallas();
        ruletaScreen.classList.remove('hidden');
        escenario.classList.remove('hidden');
        ganadorFinal.classList.add('hidden');
        ruletaScreen.classList.remove('con-ganador');
        $('rf-tira').replaceChildren();

        iniciarRuleta();
    }

    async function iniciarRuleta() {
        if (animacionActiva) return;
        marcarSorteo(true);
        const id = ++sorteoId;

        // El ganador se decide antes de girar; el carrete solo lo presenta
        const ganador = empleadosDisponibles[Math.floor(Math.random() * empleadosDisponibles.length)];
        const nombres = empleadosDisponibles.map(e => e.nombre);

        await esperar(400);
        if (id !== sorteoId) return;
        const completo = await carrete.girar(nombres, ganador.nombre, 7000);
        if (!completo || id !== sorteoId) return;
        await esperar(900);
        if (id !== sorteoId) return;
        finalizarSorteo(ganador, id);
    }

    async function finalizarSorteo(ganador, id) {
        try {
            const res = await fetch('/registrar-ganador', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken,
                },
                body: JSON.stringify({
                    numero_emp: ganador.numero_emp,
                    nombre: ganador.nombre,
                    area: ganador.area,
                    n_premio: premioSeleccionado.numero,
                    premio: premioSeleccionado.nombre,
                }),
            });
            if (!res.ok) {
                const data = await leerJson(res);
                throw new Error(data.status || 'No se pudo registrar al ganador.');
            }
        } catch (e) {
            console.error(e);
            marcarSorteo(false);
            if (id !== sorteoId) return;
            alert(`${e.message}\nNo se guardó este resultado; elige el premio de nuevo.`);
            cargarPremios(premioSeleccionado.numero);
            return;
        }

        marcarSorteo(false);
        actualizarContadorGanadores();
        if (id !== sorteoId) return;

        $('ganador-nombre').textContent = ganador.nombre;
        $('ganador-area').textContent = ganador.area;
        $('ganador-numero').textContent = `No. de empleado ${ganador.numero_emp}`;
        $('ganador-premio-icono').className = `bi ${premioSeleccionado.icono}`;
        $('ganador-premio-num').textContent = `PREMIO #${premioSeleccionado.numero}`;
        $('ganador-premio').textContent = premioSeleccionado.nombre;

        escenario.classList.add('hidden');
        ganadorFinal.classList.remove('hidden');
        ruletaScreen.classList.add('con-ganador');
        btnContinuar.focus();
        confeti.lanzar();
    }

    btnContinuar.addEventListener('click', () => {
        confeti.detener();
        ruletaScreen.classList.add('hidden');
        cargarPremios();
    });

    // ==================================================================
    // Fin de la rifa y lista de ganadores
    // ==================================================================
    async function mostrarFinRifa() {
        ocultarInicio();
        window.SelectorPremios?.ocultar();
        ocultarPantallas();
        finRifaScreen.classList.remove('hidden');
        btnVerGanadores.focus();
        try {
            const e = await (await fetch('/estado-rifa', { headers: { Accept: 'application/json' } })).json();
            $('fin-rifa-texto').textContent = e.premios_total === 1
                ? 'Se entregó el único premio.'
                : `Se entregaron los ${formatoNumero.format(e.premios_total)} premios.`;
        } catch {
            $('fin-rifa-texto').textContent = 'Se entregaron todos los premios.';
        }
        confeti.lanzar();
    }

    function tarjetasGanadores(ganadores) {
        if (ganadores.length === 0) {
            return '<p class="rf-vacio">Aún no hay ganadores registrados.</p>';
        }
        return ganadores.map(g => {
            const extra = g.n_premio === 'EXTRA';
            const premio = extra ? `${escaparHtml(g.premio)} · sorteo especial` : `#${escaparHtml(g.n_premio)} · ${escaparHtml(g.premio)}`;
            return `<article class="rf-g${extra ? ' extra' : ''}">
                <span class="rf-g-icono"><i class="bi ${escaparHtml(g.icono || 'bi-gift')}" aria-hidden="true"></i></span>
                <div class="rf-g-texto">
                    <strong>${escaparHtml(g.nombre)}</strong>
                    <span class="rf-g-premio">${premio}</span>
                    <span class="rf-g-area" title="${escaparHtml(g.area)}">${escaparHtml(g.area)}</span>
                </div>
            </article>`;
        }).join('');
    }

    async function obtenerGanadores() {
        const res = await fetch('/ganadores', { headers: { Accept: 'application/json' } });
        if (!res.ok) throw new Error(`HTTP ${res.status}`);
        return res.json();
    }

    btnVerGanadores.addEventListener('click', async () => {
        try {
            const ganadores = await obtenerGanadores();
            $('lista-ganadores').innerHTML = tarjetasGanadores(ganadores);
            $('ganadores-resumen').innerHTML = ganadores.length
                ? `<strong>${formatoNumero.format(ganadores.length)}</strong> ${ganadores.length === 1 ? 'ganador' : 'ganadores'}`
                : '';
            confeti.detener();
            ocultarInicio();
            ocultarPantallas();
            ganadoresScreen.classList.remove('hidden');
            btnVolverInicio.focus();
        } catch (e) {
            console.error(e);
            alert('Error al cargar los ganadores.');
        }
    });

    btnVolverInicio.addEventListener('click', irAInicio);

    async function abrirModalGanadores() {
        const cuerpo = $('lista-ganadores-modal');
        cuerpo.innerHTML = '<p class="rf-texto">Cargando…</p>';
        modalGanadores.show();
        try {
            const ganadores = await obtenerGanadores();
            cuerpo.innerHTML = `<div class="rf-ganadores-lista">${tarjetasGanadores(ganadores.slice().reverse())}</div>`;
            $('modalGanadoresLabel').innerHTML = '<i class="bi bi-trophy-fill" aria-hidden="true"></i> Ganadores'
                + (ganadores.length ? ` <small class="rf-texto-chico">(${formatoNumero.format(ganadores.length)}, el más reciente primero)</small>` : '');
        } catch (e) {
            console.error(e);
            cuerpo.innerHTML = '<p class="rf-aviso">No se pudieron cargar los ganadores.</p>';
        }
    }

    // ==================================================================
    // Sorteo especial
    // ==================================================================
    const modalSorteoEspecialEl = $('modalSorteoEspecial');
    const sorteoEspecialInicio = $('sorteo-especial-inicio');
    const sorteoEspecialRuleta = $('sorteo-especial-ruleta');
    const textoEspecial = $('nombre-animacion-especial');
    const sorteoEspecialGanador = $('sorteo-especial-ganador');
    let especialActivo = false;

    $('btn-iniciar-sorteo-especial').addEventListener('click', iniciarSorteoEspecial);

    async function iniciarSorteoEspecial() {
        if (especialActivo) return;
        especialActivo = true;

        sorteoEspecialInicio.classList.add('hidden');
        sorteoEspecialGanador.classList.add('hidden');
        sorteoEspecialRuleta.classList.remove('hidden');
        $('rf-tira-especial').replaceChildren();
        textoEspecial.textContent = 'Sorteando…';

        try {
            const resEmpleados = await fetch('/empleados-disponibles');
            const empleados = await resEmpleados.json();
            if (empleados.length === 0) throw new Error('No quedan participantes disponibles.');

            // El servidor elige y registra al ganador; el carrete lo presenta
            const res = await fetch('/sorteo-extraoficial', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken,
                },
                body: JSON.stringify({ premio: 'Premio Especial' }),
            });
            const data = await leerJson(res);
            if (!res.ok || !data.success) throw new Error(data.error || 'Error al sortear.');
            actualizarContadorGanadores();

            const completo = await carreteEspecial.girar(empleados.map(e => e.nombre), data.ganador.nombre, 5000);
            if (!completo) return;
            await esperar(700);
            if (!modalSorteoEspecialEl.classList.contains('show')) return;

            $('ganador-nombre-especial').textContent = data.ganador.nombre;
            $('ganador-area-especial').textContent = data.ganador.area;
            sorteoEspecialRuleta.classList.add('hidden');
            sorteoEspecialGanador.classList.remove('hidden');
            confeti.lanzar();
        } catch (e) {
            console.error(e);
            textoEspecial.textContent = e.message || 'Error al sortear.';
            setTimeout(() => {
                sorteoEspecialRuleta.classList.add('hidden');
                sorteoEspecialInicio.classList.remove('hidden');
            }, 2500);
        } finally {
            especialActivo = false;
        }
    }

    modalSorteoEspecialEl.addEventListener('hidden.bs.modal', () => {
        carreteEspecial.cancelar();
        confeti.detener();
        // El sorteo especial cambia los conteos de la pantalla de inicio
        if (visible(initialScreen)) cargarEstado();
        sorteoEspecialGanador.classList.add('hidden');
        sorteoEspecialRuleta.classList.add('hidden');
        sorteoEspecialInicio.classList.remove('hidden');
        especialActivo = false;
    });

    // ==================================================================
    // Nuevo premio
    // ==================================================================
    const formNuevo = $('form-nuevo-premio');
    const npNombre = $('np-nombre');
    const npNumero = $('np-numero');
    const npMayor = $('np-mayor');
    const npClave = $('np-clave');
    const npError = $('np-error');
    const npGuardar = $('np-guardar');
    let npEspera = null;

    function vistaIcono(icono, texto) {
        $('np-vista-icono').className = `bi ${icono}`;
        $('np-vista-texto').textContent = texto;
    }

    async function abrirNuevoPremio() {
        formNuevo.reset();
        npError.classList.add('hidden');
        vistaIcono('bi-gift', 'El icono se elige según el nombre');
        modalNuevoPremio.show();
        try {
            const premios = await (await fetch('/premios-tablero')).json();
            const mayor = premios.reduce((m, p) => Math.max(m, parseInt(p.numero, 10) || 0), 0);
            if (!npNumero.value) npNumero.value = String(mayor + 1);
        } catch {
            // sin sugerencia: el servidor asigna el siguiente número
        }
    }

    $('modalNuevoPremio').addEventListener('shown.bs.modal', () => npNombre.focus());

    npNombre.addEventListener('input', () => {
        clearTimeout(npEspera);
        const nombre = npNombre.value.trim();
        if (!nombre) {
            vistaIcono('bi-gift', 'El icono se elige según el nombre');
            return;
        }
        npEspera = setTimeout(async () => {
            try {
                const r = await (await fetch(`/premios/icono?nombre=${encodeURIComponent(nombre)}`)).json();
                vistaIcono(r.icono, r.generico ? 'Sin categoría: se mostrará un regalo' : `Icono: ${r.categoria}`);
            } catch {
                // la vista previa es opcional
            }
        }, 250);
    });

    formNuevo.addEventListener('submit', async (ev) => {
        ev.preventDefault();
        const mostrarError = texto => {
            npError.textContent = texto;
            npError.classList.remove('hidden');
        };
        npError.classList.add('hidden');
        if (!npNombre.value.trim()) return mostrarError('Escribe el nombre del premio.');
        if (!npClave.value) return mostrarError('Escribe la contraseña de administración.');

        npGuardar.disabled = true;
        try {
            const res = await fetch('/admin/premios/agregar', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken,
                },
                body: JSON.stringify({
                    premio: npNombre.value.trim(),
                    numero: npNumero.value.trim(),
                    mayor: npMayor.checked,
                    admin_password: npClave.value,
                }),
            });
            const data = await leerJson(res);
            if (!res.ok || !data.success) {
                mostrarError(data.status || 'No se pudo agregar el premio.');
                return;
            }

            modalNuevoPremio.hide();
            aviso(data.status);

            // Refresca la pantalla en la que se está
            if (window.SelectorPremios?.visible() || visible(finRifaScreen) || visible(premiosScreen)) {
                cargarPremios(data.premio.numero);
            } else if (visible(initialScreen)) {
                cargarEstado();
            }
        } catch (e) {
            console.error(e);
            mostrarError('No se pudo conectar con el servidor.');
        } finally {
            npGuardar.disabled = false;
        }
    });

    // ==================================================================
    // Barra inferior (todas las pantallas) y atajos
    // ==================================================================
    const botonesPantalla = document.querySelectorAll('[data-rifa-accion="pantalla"]');
    if (!document.fullscreenEnabled) {
        botonesPantalla.forEach(b => b.classList.add('hidden'));
    }

    async function alternarPantallaCompleta() {
        try {
            if (document.fullscreenElement) await document.exitFullscreen();
            else await document.documentElement.requestFullscreen();
        } catch (error) {
            console.error(error);
        }
    }

    document.addEventListener('fullscreenchange', () => {
        const activa = !!document.fullscreenElement;
        botonesPantalla.forEach(b => {
            b.querySelector('.js-pantalla-texto').textContent = activa ? 'Salir de pantalla completa' : 'Pantalla completa';
            b.querySelector('i').className = activa ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
        });
    });

    const accionesBarra = {
        inicio: irAInicio,
        ganadores: abrirModalGanadores,
        especial: () => modalSorteoEspecial.show(),
        'nuevo-premio': abrirNuevoPremio,
        pantalla: alternarPantallaCompleta,
    };

    document.addEventListener('click', (ev) => {
        const boton = ev.target.closest('[data-rifa-accion]');
        if (!boton || boton.disabled) return;
        accionesBarra[boton.dataset.rifaAccion]?.();
    });

    // Con el ganador en pantalla, Enter o Espacio pasan al siguiente premio
    document.addEventListener('keydown', (ev) => {
        if (ev.key !== ' ' && ev.key !== 'Enter') return;
        if (!visible(ganadorFinal) || !visible(ruletaScreen)) return;
        if (document.querySelector('.modal.show')) return;
        if (ev.target.closest('button, a, input, textarea, select')) return;
        ev.preventDefault();
        btnContinuar.click();
    });

    function pintarContadorGanadores(total) {
        document.querySelectorAll('.js-ganadores-texto').forEach(el => {
            el.textContent = total > 0 ? `Ganadores (${formatoNumero.format(total)})` : 'Ganadores';
        });
    }

    async function actualizarContadorGanadores() {
        try {
            const e = await (await fetch('/estado-rifa', { headers: { Accept: 'application/json' } })).json();
            pintarContadorGanadores(e.ganadores);
        } catch {
            // solo informativo
        }
    }

    // ==================================================================
    // Pantalla de inicio: estado de la rifa y atajos
    // ==================================================================
    const inicioEstado = $('inicio-estado');
    const startBtnTexto = $('start-btn-texto');
    const ctaAdmin = $('inicio-cta-admin');
    const ctaGanadores = $('inicio-cta-ganadores');
    const ctaReintentar = $('inicio-cta-reintentar');
    const inicioAtajo = $('inicio-atajo');

    function indicador(icono, numero, etiqueta) {
        return `<span class="inicio-indicador"><i class="bi ${icono}" aria-hidden="true"></i>`
            + `<strong>${formatoNumero.format(numero)}</strong> ${etiqueta}</span>`;
    }

    function alerta(titulo, detalle, tipo = '') {
        const icono = tipo === 'info' ? 'bi-info-circle' : 'bi-exclamation-triangle';
        return `<div class="inicio-alerta ${tipo}" role="${tipo === 'info' ? 'status' : 'alert'}">`
            + `<i class="bi ${icono}" aria-hidden="true"></i>`
            + `<div><strong>${escaparHtml(titulo)}</strong><span>${escaparHtml(detalle)}</span></div></div>`;
    }

    // Muestra solo la acción que corresponde al estado actual
    function mostrarAccion(accion) {
        startBtn.classList.toggle('hidden', accion !== 'iniciar' && accion !== 'continuar');
        ctaAdmin.classList.toggle('hidden', accion !== 'admin');
        ctaGanadores.classList.toggle('hidden', accion !== 'ganadores');
        ctaReintentar.classList.toggle('hidden', accion !== 'reintentar');
        inicioAtajo.classList.toggle('hidden', accion === 'reintentar' || accion === null);
        if (accion === 'iniciar') startBtnTexto.textContent = 'Iniciar rifa';
        if (accion === 'continuar') startBtnTexto.textContent = 'Continuar rifa';
    }

    async function cargarEstado() {
        let e;
        try {
            const res = await fetch('/estado-rifa', { headers: { 'Accept': 'application/json' } });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            e = await res.json();
        } catch (error) {
            console.error(error);
            inicioEstado.innerHTML = alerta(
                'No se pudo consultar la rifa',
                'Revisa que el servidor esté encendido y vuelve a intentarlo.'
            );
            mostrarAccion('reintentar');
            return;
        }

        pintarContadorGanadores(e.ganadores);

        // 1. Faltan datos
        if (e.premios_total === 0 || e.participantes_total === 0) {
            const faltan = [];
            if (e.participantes_total === 0) faltan.push('participantes');
            if (e.premios_total === 0) faltan.push('premios');
            inicioEstado.innerHTML = alerta(
                'Faltan datos para empezar',
                `No hay ${faltan.join(' ni ')} cargados. Cárgalos en "Administrar datos".`
            );
            mostrarAccion('admin');
            return;
        }

        // 2. Ya se entregaron todos los premios
        if (e.premios_disponibles === 0) {
            inicioEstado.innerHTML = alerta(
                '¡La rifa terminó!',
                `Se entregaron los ${formatoNumero.format(e.premios_total)} premios.`,
                'info'
            );
            mostrarAccion('ganadores');
            return;
        }

        // 3. Quedan premios pero ya no hay quién los gane
        if (e.participantes_disponibles === 0) {
            inicioEstado.innerHTML = alerta(
                'No quedan participantes',
                `Todos ya ganaron (en esta rifa o en una anterior) y aún hay ${formatoNumero.format(e.premios_disponibles)} premios. Revisa las listas en "Administrar datos".`
            );
            mostrarAccion('admin');
            return;
        }

        // 4. Lista para iniciar o continuar
        const enCurso = e.premios_entregados > 0;
        let html = '<div class="inicio-indicadores">'
            + indicador('bi-gift', enCurso ? e.premios_disponibles : e.premios_total, enCurso ? 'premios por entregar' : 'premios')
            // Ya descuenta a quienes ganaron en rifas anteriores
            + indicador('bi-people', e.participantes_disponibles, enCurso ? 'participando' : 'participantes')
            + '</div>';

        if (enCurso) {
            const pct = Math.round((e.premios_entregados / e.premios_total) * 100);
            html += `<div class="inicio-avance" role="progressbar" aria-valuemin="0" aria-valuemax="${e.premios_total}" aria-valuenow="${e.premios_entregados}">`
                + `<div class="inicio-avance-barra"><div class="inicio-avance-relleno" style="width:${pct}%"></div></div>`
                + `<p class="inicio-avance-texto">${formatoNumero.format(e.premios_entregados)} de ${formatoNumero.format(e.premios_total)} premios entregados</p></div>`;
        }

        inicioEstado.innerHTML = html;
        mostrarAccion(enCurso ? 'continuar' : 'iniciar');
    }

    ctaReintentar.addEventListener('click', () => {
        inicioEstado.innerHTML = '<p class="inicio-cargando">Consultando premios y participantes…</p>';
        mostrarAccion(null);
        cargarEstado();
    });

    ctaGanadores.addEventListener('click', () => btnVerGanadores.click());

    // Espacio o Enter ejecutan la acción principal visible en la pantalla de inicio
    document.addEventListener('keydown', (ev) => {
        if (ev.key !== ' ' && ev.key !== 'Enter') return;
        if (!visible(initialScreen)) return;
        if (document.querySelector('.modal.show')) return;
        if (ev.target.closest('button, a, input, textarea, select')) return; // el navegador ya lo maneja
        const accion = [startBtn, ctaGanadores, ctaAdmin, ctaReintentar].find(b => !b.classList.contains('hidden'));
        if (!accion) return;
        ev.preventDefault();
        accion.click();
    });

    // El selector nuevo de premios (si está activo) rifa con esta función
    window.SelectorPremios?.configurar({ rifar: rifarPremio });

    mostrarInicio();
});
