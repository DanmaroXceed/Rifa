/*
 * Selector de premios: escenario (un premio a la vez) + tablero con todos los números.
 * Lo usa rifa.js cuando existe window.SelectorPremios (RIFA_SELECTOR_PREMIOS=nuevo).
 * rifa.js le entrega las acciones con SelectorPremios.configurar({...}).
 */
window.SelectorPremios = (function () {
    const $ = id => document.getElementById(id);
    const raiz = $('selector-premios');
    if (!raiz) return null;

    const formato = new Intl.NumberFormat('es-MX');
    let acciones = {};
    let todos = [];        // todos los premios, con su estado
    let disponibles = [];  // solo los que faltan por entregar
    let indice = 0;        // premio en pantalla dentro de "disponibles"
    let enTablero = null;  // premio seleccionado dentro del tablero
    let ocupado = false;

    // El icono lo asigna el servidor (config/premios_iconos.php)
    const icono = p => p.icono || 'bi-gift';

    const tarjeta = $('sp-tarjeta');
    const tablero = $('sp-tablero');
    const panelTodos = $('sp-todos');

    function pintarPremio(prefijo, p) {
        $(`${prefijo}icono`).className = `bi ${icono(p)} sp-icono`;
        $(`${prefijo}numero`).textContent = `PREMIO #${p.numero}`;
        $(`${prefijo}nombre`).textContent = p.premio;
        $(`${prefijo}mayor`).classList.toggle('hidden', !p.mayor);
    }

    function pintarEscenario(animar = true) {
        const p = disponibles[indice];
        if (!p) return;
        pintarPremio('sp-', p);
        tarjeta.classList.toggle('es-mayor', p.mayor);
        const iguales = disponibles.filter(x => x.premio === p.premio).length;
        $('sp-cantidad').textContent = iguales > 1 ? `Quedan ${iguales} premios iguales` : '';
        $('sp-anterior').disabled = indice === 0;
        $('sp-siguiente').disabled = indice >= disponibles.length - 1;

        const chips = $('sp-chips');
        chips.replaceChildren(...disponibles.slice(indice + 1, indice + 6).map((x, k) => {
            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'sp-chip';
            chip.dataset.indice = indice + 1 + k;
            const b = document.createElement('b');
            b.textContent = `#${x.numero}`;
            chip.append(b, ` ${x.premio}`);
            return chip;
        }));

        if (animar) {
            tarjeta.classList.remove('cambio');
            void tarjeta.offsetWidth; // reinicia la animación
            tarjeta.classList.add('cambio');
        }
    }

    function irA(nuevo) {
        if (nuevo < 0 || nuevo >= disponibles.length || nuevo === indice) return;
        indice = nuevo;
        pintarEscenario();
    }

    // ---------- Tablero ----------
    function construirTablero() {
        // Columnas según la cantidad de premios, para que el tablero llene el espacio
        const columnas = Math.max(6, Math.min(15, Math.ceil(Math.sqrt(todos.length * 1.2))));
        tablero.style.setProperty('--sp-columnas', columnas);
        tablero.style.setProperty('--sp-num-tam', todos.length > 150 ? 1.6 : 2.1);
        tablero.replaceChildren(...todos.map(p => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'sp-num' + (p.entregado ? ' entregado' : '') + (p.mayor ? ' mayor' : '');
            b.dataset.numero = p.numero;
            b.textContent = p.numero;
            b.title = p.entregado ? `${p.premio} (entregado)` : p.premio;
            b.disabled = p.entregado;
            return b;
        }));
    }

    function verEnTablero(p) {
        enTablero = p;
        tablero.querySelectorAll('.sp-num.sel').forEach(n => n.classList.remove('sel'));
        tablero.querySelector(`.sp-num[data-numero="${CSS.escape(p.numero)}"]`)?.classList.add('sel');
        pintarPremio('sp-det-', p);
    }

    function abrirTablero() {
        const actual = disponibles[indice];
        tablero.querySelectorAll('.sp-num.actual').forEach(n => n.classList.remove('actual'));
        tablero.querySelector(`.sp-num[data-numero="${CSS.escape(actual.numero)}"]`)?.classList.add('actual');
        verEnTablero(actual);
        panelTodos.classList.add('abierto');
        panelTodos.setAttribute('aria-hidden', 'false');
        $('sp-det-elegir').focus();
    }

    function cerrarTablero() {
        panelTodos.classList.remove('abierto');
        panelTodos.setAttribute('aria-hidden', 'true');
    }

    const tableroAbierto = () => panelTodos.classList.contains('abierto');

    // ---------- Acciones ----------
    async function rifar() {
        const p = disponibles[indice];
        if (!p || ocupado || !acciones.rifar) return;
        ocupado = true;
        $('sp-rifar').disabled = true;
        try {
            await acciones.rifar({ id: p.id, numero: p.numero, nombre: p.premio });
        } finally {
            ocupado = false;
            $('sp-rifar').disabled = false;
        }
    }

    $('sp-rifar').addEventListener('click', rifar);
    $('sp-anterior').addEventListener('click', () => irA(indice - 1));
    $('sp-siguiente').addEventListener('click', () => irA(indice + 1));
    $('sp-chips').addEventListener('click', e => {
        const chip = e.target.closest('.sp-chip');
        if (chip) irA(Number(chip.dataset.indice));
    });

    $('sp-ver-todos').addEventListener('click', abrirTablero);
    $('sp-todos-cerrar').addEventListener('click', cerrarTablero);
    panelTodos.addEventListener('click', e => { if (e.target === panelTodos) cerrarTablero(); });
    tablero.addEventListener('click', e => {
        const b = e.target.closest('.sp-num:not(.entregado)');
        if (b) verEnTablero(todos.find(p => p.numero === b.dataset.numero));
    });
    tablero.addEventListener('dblclick', e => {
        if (e.target.closest('.sp-num:not(.entregado)')) $('sp-det-elegir').click();
    });
    $('sp-det-elegir').addEventListener('click', () => {
        const nuevo = disponibles.findIndex(p => p.numero === enTablero?.numero);
        cerrarTablero();
        if (nuevo >= 0) {
            indice = nuevo;
            pintarEscenario();
        }
        $('sp-rifar').focus();
    });

    $('sp-barra-inicio').addEventListener('click', () => acciones.inicio?.());
    $('sp-barra-ganadores').addEventListener('click', () => acciones.ganadores?.());
    $('sp-barra-especial').addEventListener('click', () => acciones.sorteoEspecial?.());
    $('sp-barra-pantalla').addEventListener('click', () => acciones.pantallaCompleta?.());

    document.addEventListener('keydown', e => {
        if (raiz.classList.contains('hidden') || document.querySelector('.modal.show')) return;
        if (tableroAbierto()) {
            if (e.key === 'Escape') cerrarTablero();
            return;
        }
        if (e.key === 'ArrowLeft') { e.preventDefault(); irA(indice - 1); }
        else if (e.key === 'ArrowRight') { e.preventDefault(); irA(indice + 1); }
        else if ((e.key === 'Enter' || e.key === ' ') && !e.target.closest('button, a, input, textarea, select')) {
            e.preventDefault();
            rifar();
        }
    });

    return {
        configurar(nuevas) {
            acciones = nuevas;
        },

        /** Carga los premios y muestra el escenario. Devuelve cuántos quedan por entregar. */
        async mostrar() {
            const res = await fetch('/premios-tablero', { headers: { Accept: 'application/json' } });
            if (!res.ok) throw new Error(`HTTP ${res.status}`);
            const numeroPrevio = disponibles[indice]?.numero;
            todos = await res.json();
            disponibles = todos.filter(p => !p.entregado);
            if (!disponibles.length) return 0;

            // Conserva el premio en pantalla si sigue disponible; si ya se entregó,
            // queda el que seguía (mismo lugar en la lista)
            const previo = disponibles.findIndex(p => p.numero === numeroPrevio);
            indice = Math.max(0, Math.min(previo >= 0 ? previo : indice, disponibles.length - 1));

            const avance = `${formato.format(disponibles.length)} de ${formato.format(todos.length)}`;
            $('sp-avance').textContent = avance;
            $('sp-todos-avance').textContent = avance;
            construirTablero();
            pintarEscenario(false);
            cerrarTablero();
            raiz.classList.remove('hidden');
            document.body.classList.add('en-selector');
            $('sp-rifar').focus();
            return disponibles.length;
        },

        ocultar() {
            cerrarTablero();
            raiz.classList.add('hidden');
            document.body.classList.remove('en-selector');
        },
    };
})();
