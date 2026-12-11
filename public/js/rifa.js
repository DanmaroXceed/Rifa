document.addEventListener('DOMContentLoaded', function () {
    const initialScreen = document.getElementById('initial-screen');
    const premiosScreen = document.getElementById('premios-screen');
    const ruletaScreen = document.getElementById('ruleta-screen');
    const finRifaScreen = document.getElementById('fin-rifa-screen');
    const premiosContainer = document.getElementById('premios-container');
    const startBtn = document.getElementById('start-btn');
    const nombreAnimacion = document.getElementById('nombre-animacion');
    const ganadorFinal = document.getElementById('ganador-final-container');
    const ganadorNombre = document.getElementById('ganador-nombre');
    const ganadorArea = document.getElementById('ganador-area');
    const ganadorPremio = document.getElementById('ganador-premio');
    const premioActivoNombre = document.getElementById('premio-activo-nombre');
    const btnContinuar = document.getElementById('btn-continuar');
    const btnNuevaRifa = document.getElementById('btn-nueva-rifa');
    const ganadoresScreen = document.getElementById('ganadores-screen');
    const listaGanadores = document.getElementById('lista-ganadores');
    const btnVerGanadores = document.getElementById('btn-ver-ganadores');
    const btnVolverInicio = document.getElementById('btn-volver-inicio');

    // Instancia del modal de Bootstrap
    const modalGanadores = new bootstrap.Modal(document.getElementById('modalGanadores'));
    const btnFlotante = document.getElementById('btn-flotante-ganadores');
    const listaGanadoresModal = document.getElementById('lista-ganadores-modal');

    let premioSeleccionado = null;
    let empleadosDisponibles = [];
    let animacionActiva = false;

    // Iniciar
    if (startBtn) {
        startBtn.addEventListener('click', cargarPremios);
    }

    async function cargarPremios() {
        ocultarInicio();

        // Selector nuevo (escenario + tablero); si no está activo, se usa la cuadrícula clásica
        if (window.SelectorPremios) {
            try {
                const quedan = await window.SelectorPremios.mostrar();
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
                    data-id="${p.id}" 
                    data-nombre="${p.premio}" 
                    data-num="${p.numero_premio}">
                    #${p.numero_premio}<br>${p.premio}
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
            numero: card.dataset.num
        });
    });

    // Rifa el premio elegido (desde la cuadrícula clásica o desde el selector nuevo)
    async function rifarPremio(premio) {
        if (animacionActiva) return;
        premioSeleccionado = premio;

        premioActivoNombre.textContent = `Premio: #${premioSeleccionado.numero} - ${premioSeleccionado.nombre}`;

        try {
            const res = await fetch('/empleados-disponibles');
            empleadosDisponibles = await res.json();
            if (empleadosDisponibles.length === 0) {
                alert('No hay empleados disponibles para este premio.');
                return;
            }
        } catch (e) {
            alert('Error al cargar empleados.');
            return;
        }

        premiosScreen.classList.add('hidden');
        window.SelectorPremios?.ocultar();
        ruletaScreen.classList.remove('hidden');
        ganadorFinal.classList.add('hidden');
        nombreAnimacion.textContent = 'Preparando...';
        setTimeout(iniciarRuleta, 500);
    }

    function iniciarRuleta() {
        if (animacionActiva) return;
        animacionActiva = true;

        // 1. Determinar el ganador ANTES de la animación.
        const total = empleadosDisponibles.length;
        const ganador = empleadosDisponibles[Math.floor(Math.random() * total)];

        const duracion = 5000;
        const inicio = Date.now();

        // 2. Iniciar el intervalo de animación.
        const intervalo = setInterval(() => {
            const transcurrido = Date.now() - inicio;

            if (transcurrido >= duracion) {
                // 4. Detener la animación.
                clearInterval(intervalo);

                // 5. Asegurarse de que el nombre del ganador real se muestre.
                nombreAnimacion.textContent = ganador.nombre;

                // 6. Finalizar el sorteo después de un breve retraso para que el usuario vea el resultado.
                setTimeout(() => finalizarSorteo(ganador), 500);
                return;
            }

            // 3. Mostrar un nombre aleatorio durante la animación.
            const random = empleadosDisponibles[Math.floor(Math.random() * total)];
            nombreAnimacion.textContent = random.nombre;
        }, 100);
    }

    async function finalizarSorteo(ganador) {
        // Registrar en BD
        try {
            const res = await fetch('/registrar-ganador', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken
                },
                body: JSON.stringify({
                    numero_emp: ganador.numero_emp,
                    nombre: ganador.nombre,
                    area: ganador.area,
                    n_premio: premioSeleccionado.numero,
                    premio: premioSeleccionado.nombre
                })
            });

            if (!res.ok) throw new Error('Error al guardar');
        } catch (e) {
            console.error(e);
            alert('Error al registrar ganador.');
            animacionActiva = false;
            return;
        }

        // Mostrar ganador
        ganadorNombre.textContent = ganador.nombre;
        ganadorArea.textContent = `Área: ${ganador.area}`;
        ganadorPremio.textContent = `Premio: ${premioSeleccionado.nombre}`;
        ganadorFinal.classList.remove('hidden');
        animacionActiva = false;
    }

    // Continuar a siguiente premio
    btnContinuar?.addEventListener('click', () => {
        ruletaScreen.classList.add('hidden');
        ganadorFinal.classList.add('hidden');
        cargarPremios(); // vuelve a cargar premios restantes
    });

    // Fin de rifa
    function mostrarFinRifa() {
        ocultarInicio();
        window.SelectorPremios?.ocultar();
        premiosScreen.classList.add('hidden');
        ruletaScreen.classList.add('hidden');
        finRifaScreen.classList.remove('hidden');
    }

    // Nueva rifa (limpia todo)
    btnNuevaRifa?.addEventListener('click', () => {
        if (confirm('¿Reiniciar toda la rifa? Esto borrará todos los ganadores.')) {
            // Opcional: agregar endpoint para limpiar tabla `ganadors`
            location.reload();
        }
    });

    // Ver ganadores
    btnVerGanadores?.addEventListener('click', async () => {
        try {
            const res = await fetch('/ganadores');
            const ganadores = await res.json();

            const container = document.getElementById('lista-ganadores');
            if (!container) return;

            if (ganadores.length === 0) {
                container.innerHTML = '<p class="text-center" style="color: #8ac9ff; margin-top: 20px;">Aún no hay ganadores registrados.</p>';
            } else {
                container.innerHTML = ganadores.map(g => {
                    const esExtra = g.n_premio === 'EXTRA';
                    const premioTexto = esExtra 
                        ? `<span style="color:#ff7373;">${g.premio} (Extraoficial)</span>`
                        : `${g.premio} (#${g.n_premio})`;

                    return `
                    <div class="ganador-item">
                        <div class="nombre">${g.nombre}</div>
                        <div class="detalle">
                            <strong>Premio:</strong> ${premioTexto}
                        </div>
                        <div class="detalle">
                            <strong>Área:</strong> ${g.area}
                        </div>
                    </div>
                    `;
                }).join('');
            }

            finRifaScreen.classList.add('hidden');
            ganadoresScreen.classList.remove('hidden');
        } catch (e) {
            alert('Error al cargar los ganadores.');
            console.error(e);
        }
    });

    // Volver al inicio
    btnVolverInicio?.addEventListener('click', () => {
        ganadoresScreen.classList.add('hidden');
        mostrarInicio();
    });

    // Evento: abrir modal y cargar ganadores
    btnFlotante?.addEventListener('click', async function () {
        try {
            const response = await fetch('/ganadores');
            const ganadores = await response.json();

            if (ganadores.length === 0) {
                listaGanadoresModal.innerHTML = '<p class="text-center">Aún no hay ganadores.</p>';
            } else {
                listaGanadoresModal.innerHTML = ganadores.map(g => `
                    <div class="ganador-item">
                        <div class="nombre">${g.nombre}</div>
                        <div class="detalle">Área: ${g.area}</div>
                        <div class="detalle">Premio: ${g.premio} (#${g.n_premio})</div>
                    </div>
                `).join('');
            }

            // Mostrar el modal
            modalGanadores.show();
        } catch (error) {
            console.error('Error al cargar los ganadores:', error);
            listaGanadoresModal.innerHTML = '<p class="text-center text-danger">Error al cargar los ganadores.</p>';
        }
    });

    // -------------------

    // Instancia del modal
    const modalSorteoEspecial = new bootstrap.Modal(document.getElementById('modalSorteoEspecial'));

    // Abrir modal al hacer clic en el botón flotante
    document.getElementById('btn-flotante-extraoficial')?.addEventListener('click', () => {
        modalSorteoEspecial.show();
    });

    // --- Lógica del Sorteo Especial ---
    const modalSorteoEspecialEl = document.getElementById('modalSorteoEspecial');
    const btnIniciarSorteoEspecial = document.getElementById('btn-iniciar-sorteo-especial');
    const sorteoEspecialInicio = document.getElementById('sorteo-especial-inicio');
    const sorteoEspecialRuleta = document.getElementById('sorteo-especial-ruleta');
    const nombreAnimacionEspecial = document.getElementById('nombre-animacion-especial');
    const sorteoEspecialGanador = document.getElementById('sorteo-especial-ganador');
    const ganadorNombreEspecial = document.getElementById('ganador-nombre-especial');
    const ganadorAreaEspecial = document.getElementById('ganador-area-especial');

    let animacionEspecialActiva = false;

    btnIniciarSorteoEspecial?.addEventListener('click', iniciarSorteoEspecial);

    async function iniciarSorteoEspecial() {
        if (animacionEspecialActiva) return;
        animacionEspecialActiva = true;

        sorteoEspecialInicio.classList.add('hidden');
        sorteoEspecialGanador.classList.add('hidden');
        sorteoEspecialRuleta.classList.remove('hidden');
        nombreAnimacionEspecial.textContent = 'Buscando...';

        let empleadosParaSorteo = [];
        try {
            const res = await fetch('/empleados-disponibles');
            empleadosParaSorteo = await res.json();
            if (empleadosParaSorteo.length === 0) {
                nombreAnimacionEspecial.textContent = 'No hay nadie';
                animacionEspecialActiva = false;
                return;
            }
        } catch (e) {
            nombreAnimacionEspecial.textContent = 'Error';
            animacionEspecialActiva = false;
            return;
        }

        const duracion = 5000;
        const inicio = Date.now();
        const total = empleadosParaSorteo.length;

        const intervaloEspecial = setInterval(() => {
            const transcurrido = Date.now() - inicio;
            if (transcurrido >= duracion) {
                clearInterval(intervaloEspecial);
                finalizarSorteoEspecial(); // Backend decide el ganador
                return;
            }
            const random = empleadosParaSorteo[Math.floor(Math.random() * total)];
            nombreAnimacionEspecial.textContent = random.nombre;
        }, 100);
    }

    async function finalizarSorteoEspecial() {
        let response;
        try {
            response = await fetch('/sorteo-extraoficial', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': window.csrfToken
                },
                body: JSON.stringify({
                    premio: 'Premio Especial'
                })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                throw new Error(data.error || 'Error desconocido del servidor.');
            }
            
            const ganador = data.ganador;
            ganadorNombreEspecial.textContent = ganador.nombre;
            ganadorAreaEspecial.textContent = `Área: ${ganador.area}`;
        
            sorteoEspecialRuleta.classList.add('hidden');
            sorteoEspecialGanador.classList.remove('hidden');

        } catch (e) {
            console.error(e);
            nombreAnimacionEspecial.textContent = e.message || 'Error al sortear.';
            // Revertir a la pantalla de inicio del modal tras un error
            setTimeout(() => {
                sorteoEspecialRuleta.classList.add('hidden');
                sorteoEspecialInicio.classList.remove('hidden');
            }, 2000);
        } finally {
            animacionEspecialActiva = false;
        }
    }

    // Resetear el modal de sorteo especial cuando se cierra
    modalSorteoEspecialEl?.addEventListener('hidden.bs.modal', () => {
        // El sorteo especial cambia los conteos de la pantalla de inicio
        if (!initialScreen.classList.contains('hidden')) cargarEstado();
        sorteoEspecialGanador.classList.add('hidden');
        sorteoEspecialRuleta.classList.add('hidden');
        sorteoEspecialInicio.classList.remove('hidden');
        nombreAnimacionEspecial.textContent = 'Preparando...';
        animacionEspecialActiva = false;
    });

    // ==================================================================
    // Pantalla de inicio: estado de la rifa, atajos y pantalla completa
    // ==================================================================
    const inicioEstado = document.getElementById('inicio-estado');
    const startBtnTexto = document.getElementById('start-btn-texto');
    const ctaAdmin = document.getElementById('inicio-cta-admin');
    const ctaGanadores = document.getElementById('inicio-cta-ganadores');
    const ctaReintentar = document.getElementById('inicio-cta-reintentar');
    const inicioAtajo = document.getElementById('inicio-atajo');
    const barraGanadoresTexto = document.getElementById('barra-ganadores-texto');
    const formatoNumero = new Intl.NumberFormat('es-MX');

    function mostrarInicio() {
        window.SelectorPremios?.ocultar();
        initialScreen.classList.remove('hidden');
        document.body.classList.add('en-inicio');
        cargarEstado();
    }

    function ocultarInicio() {
        initialScreen.classList.add('hidden');
        document.body.classList.remove('en-inicio');
    }

    function escaparHtml(texto) {
        const div = document.createElement('div');
        div.textContent = texto;
        return div.innerHTML;
    }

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

        barraGanadoresTexto.textContent = e.ganadores > 0 ? `Ganadores (${formatoNumero.format(e.ganadores)})` : 'Ganadores';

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
    document.getElementById('barra-ganadores').addEventListener('click', () => btnFlotante.click());
    document.getElementById('barra-sorteo-especial').addEventListener('click', () => modalSorteoEspecial.show());

    // Espacio o Enter ejecutan la acción principal visible en la pantalla de inicio
    document.addEventListener('keydown', (ev) => {
        if (ev.key !== ' ' && ev.key !== 'Enter') return;
        if (initialScreen.classList.contains('hidden')) return;
        if (document.querySelector('.modal.show')) return;
        if (ev.target.closest('button, a, input, textarea, select')) return; // el navegador ya lo maneja
        const accion = [startBtn, ctaGanadores, ctaAdmin, ctaReintentar].find(b => !b.classList.contains('hidden'));
        if (!accion) return;
        ev.preventDefault();
        accion.click();
    });

    // Pantalla completa
    const btnPantallaCompleta = document.getElementById('barra-pantalla-completa');
    const textoPantallaCompleta = document.getElementById('barra-pantalla-completa-texto');
    if (!document.fullscreenEnabled) {
        btnPantallaCompleta.classList.add('hidden');
    }
    btnPantallaCompleta.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch (error) {
            console.error(error);
        }
    });
    document.addEventListener('fullscreenchange', () => {
        const activa = !!document.fullscreenElement;
        textoPantallaCompleta.textContent = activa ? 'Salir de pantalla completa' : 'Pantalla completa';
        btnPantallaCompleta.querySelector('i').className = activa ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
    });

    // Acciones que usa el selector nuevo de premios (si está activo)
    window.SelectorPremios?.configurar({
        rifar: rifarPremio,
        inicio: mostrarInicio,
        ganadores: () => btnFlotante.click(),
        sorteoEspecial: () => modalSorteoEspecial.show(),
        pantallaCompleta: () => btnPantallaCompleta.click(),
    });

    mostrarInicio();
});