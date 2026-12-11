@extends('app')

@section('contenido')
    <link href="{{ asset('css/menu.css') }}?v={{ filemtime(public_path('css/menu.css')) }}" rel="stylesheet">
    @include('components.fondo')

    @php
        $fmt = fn ($n) => number_format($n);
    @endphp

    <div id="password-modal-overlay" class="password-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="modal-titulo">
        <div class="password-modal">
            <h2 id="modal-titulo">Confirmar acción</h2>
            <p id="modal-text-description"></p>
            <p id="modal-advertencia" class="modal-advertencia"></p>
            <input type="password" id="password-input" placeholder="Contraseña..." autocomplete="off">
            <div id="password-error">Contraseña incorrecta.</div>
            <div class="password-modal-buttons">
                <button id="confirm-reset-button">Confirmar</button>
                <button id="cancel-reset-button">Cancelar</button>
            </div>
        </div>
    </div>

    <div class="menu-container admin-main">
        <h1 class="menu-title admin-titulo">Administrar Datos</h1>

        <div class="admin-datos">
            {{-- Empleados --}}
            <section class="dato" aria-labelledby="dato-empleados">
                <div class="dato-info">
                    <i class="bi bi-people-fill dato-icono" aria-hidden="true"></i>
                    <div>
                        <h2 class="dato-titulo" id="dato-empleados">Empleados</h2>
                        <p class="dato-conteo"><strong data-conteo="empleados">{{ $fmt($resumen['empleados']) }}</strong> cargados</p>
                        <p class="dato-formato">CSV: numero_emp, nombre, area, direccion</p>
                    </div>
                </div>
                <div class="dato-acciones">
                    <label class="admin-btn admin-btn-cargar">
                        <input type="file" accept=".csv" class="file-input" data-carga="empleados">
                        <i class="bi bi-upload" aria-hidden="true"></i> Cargar CSV
                    </label>
                    <button type="button" class="admin-btn ver-lista-button" data-lista="empleados" aria-expanded="false">
                        <i class="bi bi-card-list" aria-hidden="true"></i> Ver lista
                    </button>
                    <button type="button" class="admin-btn admin-btn-peligro" data-accion="vaciar-empleados" data-requiere="empleados">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Vaciar
                    </button>
                </div>
            </section>

            {{-- Premios --}}
            <section class="dato" aria-labelledby="dato-premios">
                <div class="dato-info">
                    <i class="bi bi-gift-fill dato-icono" aria-hidden="true"></i>
                    <div>
                        <h2 class="dato-titulo" id="dato-premios">Premios</h2>
                        <p class="dato-conteo"><strong data-conteo="premios">{{ $fmt($resumen['premios']) }}</strong> cargados</p>
                        <p class="dato-formato">CSV: numero_premio, premio, pm, pdi</p>
                    </div>
                </div>
                <div class="dato-acciones">
                    <label class="admin-btn admin-btn-cargar">
                        <input type="file" accept=".csv" class="file-input" data-carga="premios">
                        <i class="bi bi-upload" aria-hidden="true"></i> Cargar CSV
                    </label>
                    <button type="button" class="admin-btn ver-lista-button" data-lista="premios" aria-expanded="false">
                        <i class="bi bi-card-list" aria-hidden="true"></i> Ver lista
                    </button>
                    <button type="button" class="admin-btn admin-btn-peligro" data-accion="vaciar-premios" data-requiere="premios">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Vaciar
                    </button>
                </div>
            </section>

            {{-- Ganadores de años anteriores: no participan --}}
            <section class="dato" aria-labelledby="dato-anteriores">
                <div class="dato-info">
                    <i class="bi bi-person-x-fill dato-icono" aria-hidden="true"></i>
                    <div>
                        <h2 class="dato-titulo" id="dato-anteriores">Ganadores anteriores</h2>
                        <p class="dato-conteo"><strong data-conteo="anteriores">{{ $fmt($resumen['anteriores']) }}</strong> cargados · no participan en la rifa</p>
                        <p class="dato-formato">CSV: numero_emp, nombre (puede ser el CSV de ganadores de otro año)</p>
                    </div>
                </div>
                <div class="dato-acciones">
                    <label class="admin-btn admin-btn-cargar">
                        <input type="file" accept=".csv" class="file-input" data-carga="anteriores">
                        <i class="bi bi-upload" aria-hidden="true"></i> Cargar CSV
                    </label>
                    <button type="button" class="admin-btn ver-lista-button" data-lista="anteriores" aria-expanded="false">
                        <i class="bi bi-card-list" aria-hidden="true"></i> Ver lista
                    </button>
                    <button type="button" class="admin-btn admin-btn-peligro" data-accion="vaciar-anteriores" data-requiere="anteriores">
                        <i class="bi bi-trash3" aria-hidden="true"></i> Vaciar
                    </button>
                </div>
            </section>

            {{-- Ganadores de la rifa actual --}}
            <section class="dato dato-destacado" aria-labelledby="dato-ganadores">
                <div class="dato-info">
                    <i class="bi bi-trophy-fill dato-icono" aria-hidden="true"></i>
                    <div>
                        <h2 class="dato-titulo" id="dato-ganadores">Ganadores de esta rifa</h2>
                        <p class="dato-conteo"><strong data-conteo="ganadores">{{ $fmt($resumen['ganadores']) }}</strong> registrados</p>
                        <p class="dato-formato">El CSV descargado sirve como "Ganadores anteriores" el próximo año</p>
                    </div>
                </div>
                <div class="dato-acciones">
                    <button type="button" class="admin-btn ver-lista-button" data-lista="ganadores" aria-expanded="false">
                        <i class="bi bi-card-list" aria-hidden="true"></i> Ver lista
                    </button>
                    <a href="{{ route('admin.ganadores.descargar') }}" class="admin-btn" data-requiere="ganadores" download>
                        <i class="bi bi-download" aria-hidden="true"></i> Descargar CSV
                    </a>
                    <button type="button" class="admin-btn admin-btn-peligro" data-accion="reiniciar-ganadores" data-requiere="ganadores">
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i> Reiniciar
                    </button>
                </div>
            </section>
        </div>

        <div class="admin-pie">
            <a href="{{ route('menu') }}" class="admin-btn admin-btn-grande">
                <i class="bi bi-arrow-left" aria-hidden="true"></i> Volver al menú
            </a>
            <button type="button" class="admin-btn admin-btn-grande admin-btn-peligro" data-accion="reiniciar-sistema">
                <i class="bi bi-exclamation-octagon" aria-hidden="true"></i> Reiniciar todo el sistema
            </button>
        </div>
    </div>

    {{-- Fuera de .admin-main: su transform rompería el position: fixed --}}
    <div id="message-container" class="avisos" aria-live="polite"></div>

    <aside id="lista-panel" class="lista-panel" aria-hidden="true">
        <div class="lista-panel-header">
            <div>
                <h2 id="lista-panel-titulo" class="lista-panel-titulo"></h2>
                <span id="lista-panel-resumen" class="lista-panel-resumen"></span>
            </div>
            <button type="button" id="lista-panel-cerrar" class="lista-panel-cerrar" aria-label="Cerrar lista">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>
        <div class="lista-panel-body">
            <table id="lista-tabla" class="table table-dark table-striped table-hover table-sm w-100"></table>
        </div>
    </aside>

    <script>
        const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
        const formatoNumero = new Intl.NumberFormat('es-MX');
        let conteos = @json($resumen);

        // --- Panel lateral para verificar listas ---
        const listaPanel = document.getElementById('lista-panel');
        const listaTitulo = document.getElementById('lista-panel-titulo');
        const listaResumen = document.getElementById('lista-panel-resumen');
        let listaActual = null;
        let tablaLista = null;
        const escapar = t => $('<div>').text(t ?? '').html();

        const listas = {
            empleados: {
                titulo: 'Lista de Empleados',
                url: "{{ route('admin.lista.empleados') }}",
                columnas: [
                    { title: 'No. Emp.', data: 'numero_emp' },
                    { title: 'Nombre', data: 'nombre' },
                    { title: 'Área', data: 'area' },
                    { title: 'Dirección', data: 'direccion' },
                    { title: 'Estado', data: null,
                      render: (e, type) => {
                          const [texto, clase] = e.ganador ? ['Ganador', 'bg-warning text-dark']
                              : e.restringido ? ['Ganó antes', 'bg-danger']
                              : ['Participa', 'bg-secondary'];
                          return type === 'display' ? `<span class="badge ${clase}">${texto}</span>` : texto;
                      } },
                ],
                resumen: d => `${d.length} empleados · ${d.filter(e => e.ganador).length} ganadores · ${d.filter(e => e.restringido).length} no participan (ganaron antes)`,
            },
            premios: {
                titulo: 'Lista de Premios',
                url: "{{ route('admin.lista.premios') }}",
                columnas: [
                    { title: 'No.', data: 'numero_premio', type: 'num' },
                    { title: 'Premio', data: 'premio' },
                    { title: 'Icono', data: 'categoria',
                      render: (c, type, p) => type === 'display'
                          ? `<i class="bi ${escapar(p.icono)} text-warning me-1"></i>${escapar(c)}`
                          : c },
                    { title: 'Ganador', data: 'ganador',
                      render: (g, type) => type === 'display'
                          ? (g ? `<span class="text-warning">${escapar(g)}</span>` : '<span class="badge bg-success">Disponible</span>')
                          : (g || 'Disponible') },
                ],
                resumen: d => `${d.length} premios · ${d.filter(p => !p.ganador).length} disponibles`,
            },
            anteriores: {
                titulo: 'Ganadores Anteriores',
                url: "{{ route('admin.lista.anteriores') }}",
                columnas: [
                    { title: 'No. Emp.', data: 'numero_emp' },
                    { title: 'Nombre', data: 'nombre' },
                    { title: 'Estado', data: 'en_empleados',
                      render: (si, type) => type === 'display'
                          ? (si ? '<span class="badge bg-danger">Excluido de la rifa</span>' : '<span class="badge bg-secondary">No está en la lista actual</span>')
                          : (si ? 'Excluido de la rifa' : 'No está en la lista actual') },
                ],
                resumen: d => `${d.length} ganadores anteriores · ${d.filter(g => g.en_empleados).length} excluidos de la rifa`,
            },
            ganadores: {
                titulo: 'Ganadores de esta rifa',
                url: "{{ route('admin.lista.ganadores') }}",
                columnas: [
                    { title: '#', data: 'orden', type: 'num' },
                    { title: 'No. Emp.', data: 'numero_emp' },
                    { title: 'Nombre', data: 'nombre' },
                    { title: 'Área', data: 'area' },
                    { title: 'Premio', data: null,
                      render: (g, type) => type === 'display'
                          ? (g.n_premio === 'EXTRA'
                              ? `<span class="badge bg-info text-dark">Especial</span> ${escapar(g.premio)}`
                              : `<span class="text-warning">${escapar(g.n_premio)}</span> · ${escapar(g.premio)}`)
                          : `${g.n_premio} ${g.premio}` },
                    { title: 'Hora', data: 'hora' },
                ],
                resumen: d => d.length ? `${d.length} ganadores · ${d.filter(g => g.n_premio === 'EXTRA').length} de sorteo especial` : 'Aún no hay ganadores',
            },
        };

        const idiomaTabla = {
            search: 'Buscar:',
            searchPlaceholder: 'Nombre, número, área...',
            lengthMenu: 'Mostrar _MENU_',
            info: '_START_–_END_ de _TOTAL_',
            infoEmpty: 'Sin registros',
            infoFiltered: '(de _MAX_)',
            zeroRecords: 'Sin coincidencias',
            emptyTable: 'La lista está vacía',
            paginate: { first: '«', last: '»', next: '›', previous: '‹' },
        };

        function marcarBotones() {
            document.querySelectorAll('.ver-lista-button').forEach(b => {
                const activo = b.dataset.lista === listaActual;
                b.classList.toggle('activo', activo);
                b.setAttribute('aria-expanded', activo);
            });
        }

        async function abrirLista(nombre) {
            const cfg = listas[nombre];
            listaActual = nombre;
            marcarBotones();
            listaTitulo.textContent = cfg.titulo;
            listaResumen.textContent = 'Cargando...';
            document.body.classList.add('panel-abierto');
            listaPanel.setAttribute('aria-hidden', 'false');

            try {
                const accion = `cargar la ${cfg.titulo.toLowerCase()}`;
                let res;
                try {
                    res = await fetch(cfg.url, { headers: { 'Accept': 'application/json' } });
                } catch (e) {
                    const err = errorDeConexion(accion);
                    throw Object.assign(new Error(err.titulo), { detalles: err.detalles });
                }
                if (!res.ok) {
                    const err = await describirError(res, accion);
                    throw Object.assign(new Error(err.titulo), { detalles: err.detalles });
                }
                const datos = await res.json();
                if (listaActual !== nombre) return; // se cambió de lista mientras cargaba

                if (tablaLista) {
                    tablaLista.destroy();
                    $('#lista-tabla').empty();
                }
                // Menos botones numéricos en pantallas angostas
                DataTable.ext.pager.numbers_length = window.matchMedia('(max-width: 767.98px)').matches ? 5 : 7;

                tablaLista = new DataTable('#lista-tabla', {
                    data: datos,
                    columns: cfg.columnas,
                    order: [],
                    pageLength: 25,
                    pagingType: 'simple_numbers',
                    language: idiomaTabla,
                });

                // Al cambiar de página u ordenar, regresar al inicio de la zona con scroll
                tablaLista.on('draw', () => {
                    const zonaScroll = document.querySelector('#lista-panel .dt-container > .row:nth-child(2)');
                    if (zonaScroll) zonaScroll.scrollTop = 0;
                });
                listaResumen.textContent = cfg.resumen(datos);
            } catch (e) {
                console.error(e);
                if (listaActual !== nombre) return;
                listaResumen.textContent = 'No se pudo cargar la lista.';
                mostrarAviso(e.detalles ? e.message : `No se pudo cargar la ${cfg.titulo.toLowerCase()}: la respuesta del servidor no es válida.`, false, e.detalles || []);
            }
        }

        function cerrarLista() {
            listaActual = null;
            marcarBotones();
            document.body.classList.remove('panel-abierto');
            listaPanel.setAttribute('aria-hidden', 'true');
        }

        document.querySelectorAll('.ver-lista-button').forEach(boton => {
            boton.addEventListener('click', () => {
                if (listaActual === boton.dataset.lista) {
                    cerrarLista();
                } else {
                    abrirLista(boton.dataset.lista);
                }
            });
        });

        document.getElementById('lista-panel-cerrar').addEventListener('click', cerrarLista);

        // --- Conteos de cada tarjeta ---
        function pintarConteos() {
            document.querySelectorAll('[data-conteo]').forEach(el => {
                el.textContent = formatoNumero.format(conteos[el.dataset.conteo] ?? 0);
            });
            // Sin registros no hay nada que vaciar ni descargar
            document.querySelectorAll('[data-requiere]').forEach(el => {
                const vacio = !conteos[el.dataset.requiere];
                el.classList.toggle('deshabilitado', vacio);
                el.setAttribute('aria-disabled', vacio);
                if (el.tagName === 'BUTTON') el.disabled = vacio;
                el.title = vacio ? 'La lista está vacía' : '';
            });
        }

        async function actualizarConteos() {
            try {
                const res = await fetch("{{ route('admin.resumen') }}", { headers: { 'Accept': 'application/json' } });
                if (res.ok) {
                    conteos = await res.json();
                    pintarConteos();
                }
            } catch (e) { console.error(e); }
        }

        pintarConteos();

        document.querySelector('a[data-requiere="ganadores"]').addEventListener('click', e => {
            if (!conteos.ganadores) e.preventDefault();
        });

        // --- Acciones que piden contraseña ---
        const n = clave => formatoNumero.format(conteos[clave] ?? 0);
        const nombreCarga = {
            empleados: { campo: 'empleados_csv', url: "{{ route('admin.upload.empleados') }}", nombre: 'empleados' },
            premios: { campo: 'prizes_csv', url: "{{ route('admin.upload.premios') }}", nombre: 'premios' },
            anteriores: { campo: 'ganadores_anteriores_csv', url: "{{ route('admin.upload.anteriores') }}", nombre: 'ganadores anteriores' },
        };

        const acciones = {
            'vaciar-empleados': () => ({
                titulo: 'Vaciar empleados',
                texto: `Se eliminarán los ${n('empleados')} empleados cargados.`,
                advertencia: conteos.ganadores ? `Los ${n('ganadores')} ganadores ya registrados se conservan.` : '',
                url: "{{ route('admin.vaciar', 'empleados') }}",
                accion: 'vaciar la lista de empleados',
                boton: 'Vaciar',
            }),
            'vaciar-premios': () => ({
                titulo: 'Vaciar premios',
                texto: `Se eliminarán los ${n('premios')} premios cargados.`,
                advertencia: conteos.ganadores ? `Los ${n('ganadores')} ganadores ya registrados se conservan.` : '',
                url: "{{ route('admin.vaciar', 'premios') }}",
                accion: 'vaciar la lista de premios',
                boton: 'Vaciar',
            }),
            'vaciar-anteriores': () => ({
                titulo: 'Vaciar ganadores anteriores',
                texto: `Se eliminarán los ${n('anteriores')} ganadores anteriores.`,
                advertencia: 'Esas personas volverán a participar en la rifa.',
                url: "{{ route('admin.vaciar', 'anteriores') }}",
                accion: 'vaciar la lista de ganadores anteriores',
                boton: 'Vaciar',
            }),
            'reiniciar-ganadores': () => ({
                titulo: 'Reiniciar ganadores',
                texto: `Se borrarán los ${n('ganadores')} ganadores de esta rifa y todos los premios volverán a estar disponibles.`,
                advertencia: 'Si los necesitas, primero usa "Descargar CSV".',
                url: "{{ route('admin.reset.ganadores') }}",
                accion: 'reiniciar los ganadores',
                boton: 'Reiniciar',
            }),
            'reiniciar-sistema': () => ({
                titulo: 'Reiniciar todo el sistema',
                texto: 'Se borrarán TODOS los datos: empleados, premios, ganadores anteriores y ganadores de esta rifa.',
                advertencia: 'Esta acción no se puede deshacer.',
                url: "{{ route('admin.reset') }}",
                accion: 'reiniciar el sistema',
                boton: 'Borrar todo',
            }),
        };

        document.querySelectorAll('[data-accion]').forEach(boton => {
            boton.addEventListener('click', () => {
                if (boton.disabled) return;
                abrirConfirmacion(acciones[boton.dataset.accion]());
            });
        });

        // Elegir un archivo abre directamente la confirmación de carga
        document.querySelectorAll('.file-input[data-carga]').forEach(input => {
            input.addEventListener('change', () => {
                const archivo = input.files[0];
                if (!archivo) return;
                const cfg = nombreCarga[input.dataset.carga];
                const limpiar = () => { input.value = ''; };

                if (!/\.csv$/i.test(archivo.name)) {
                    mostrarAviso(`El archivo de ${cfg.nombre} debe ser un CSV (.csv).`, false, [`Archivo elegido: ${archivo.name}`]);
                    return limpiar();
                }
                if (archivo.size === 0) {
                    mostrarAviso(`El archivo de ${cfg.nombre} está vacío.`, false, [`Archivo elegido: ${archivo.name}`]);
                    return limpiar();
                }

                const actuales = conteos[input.dataset.carga];
                const datos = new FormData();
                datos.append(cfg.campo, archivo);
                abrirConfirmacion({
                    titulo: `Cargar ${cfg.nombre}`,
                    texto: `Archivo: ${archivo.name}`,
                    advertencia: actuales ? `Reemplazará los ${formatoNumero.format(actuales)} registros actuales.` : '',
                    url: cfg.url,
                    datos,
                    accion: `cargar los ${cfg.nombre}`,
                    boton: 'Cargar',
                    segura: true,
                    alCerrar: limpiar,
                });
            });
        });

        // --- Modal de confirmación con contraseña ---
        const passwordModalOverlay = document.getElementById('password-modal-overlay');
        const modalTitulo = document.getElementById('modal-titulo');
        const modalTextDescription = document.getElementById('modal-text-description');
        const modalAdvertencia = document.getElementById('modal-advertencia');
        const confirmResetButton = document.getElementById('confirm-reset-button');
        const cancelResetButton = document.getElementById('cancel-reset-button');
        const passwordInput = document.getElementById('password-input');
        const passwordError = document.getElementById('password-error');
        let pendiente = null;

        function abrirConfirmacion(cfg) {
            pendiente = cfg;
            modalTitulo.textContent = cfg.titulo;
            modalTextDescription.textContent = cfg.texto;
            modalAdvertencia.textContent = cfg.advertencia || '';
            modalAdvertencia.style.display = cfg.advertencia ? 'block' : 'none';
            confirmResetButton.textContent = cfg.boton || 'Confirmar';
            confirmResetButton.classList.toggle('seguro', !!cfg.segura);
            passwordModalOverlay.style.display = 'flex';
            passwordInput.focus();
        }

        function closeModal() {
            passwordModalOverlay.style.display = 'none';
            passwordError.style.display = 'none';
            passwordInput.value = '';
            pendiente?.alCerrar?.();
            pendiente = null;
        }

        cancelResetButton.addEventListener('click', closeModal);
        passwordModalOverlay.addEventListener('click', e => {
            if (e.target === passwordModalOverlay) closeModal();
        });
        // La contraseña se valida en el servidor (ADMIN_PASSWORD en .env)
        confirmResetButton.addEventListener('click', () => {
            if (pendiente) ejecutar(pendiente, passwordInput.value);
        });
        passwordInput.addEventListener('keydown', e => {
            if (e.key === 'Enter') confirmResetButton.click();
        });
        document.addEventListener('keydown', e => {
            if (e.key !== 'Escape') return;
            if (passwordModalOverlay.style.display === 'flex') closeModal();
            else if (listaActual) cerrarLista();
        });

        // Aviso flotante en la parte superior. Éxito: 5 s. Error: 12 s (o clic para cerrar).
        function mostrarAviso(texto, exito, detalles = []) {
            const aviso = document.createElement('div');
            aviso.className = `aviso ${exito ? 'aviso-exito' : 'aviso-error'}`;
            aviso.setAttribute('role', exito ? 'status' : 'alert');
            aviso.title = 'Clic para cerrar';

            const icono = document.createElement('i');
            icono.className = `bi ${exito ? 'bi-check-circle-fill' : 'bi-exclamation-triangle-fill'}`;

            const cuerpo = document.createElement('div');
            cuerpo.className = 'aviso-cuerpo';
            const mensaje = document.createElement('span');
            mensaje.className = 'aviso-titulo';
            mensaje.textContent = texto;
            cuerpo.appendChild(mensaje);

            if (detalles.length) {
                const lista = document.createElement('ul');
                lista.className = 'aviso-detalles';
                detalles.forEach(d => {
                    const li = document.createElement('li');
                    li.textContent = d;
                    lista.appendChild(li);
                });
                cuerpo.appendChild(lista);
            }

            aviso.append(icono, cuerpo);
            document.getElementById('message-container').appendChild(aviso);

            const quitar = () => {
                if (aviso.classList.contains('saliendo')) return;
                aviso.classList.add('saliendo');
                aviso.addEventListener('animationend', () => aviso.remove(), { once: true });
            };
            aviso.addEventListener('click', quitar);
            setTimeout(quitar, exito ? 5000 : 12000);
        }

        // Convierte cualquier respuesta fallida en un mensaje claro: { titulo, detalles }
        async function describirError(response, accion) {
            let data = null;
            try { data = await response.clone().json(); } catch (e) { /* respuesta no JSON (p. ej. HTML de nginx) */ }

            const detallesServidor = Array.isArray(data?.detalles) ? data.detalles : [];
            const erroresValidacion = data?.errors ? Object.values(data.errors).flat() : [];

            switch (response.status) {
                case 403:
                    return { titulo: `Contraseña incorrecta: no se pudo ${accion}.`, detalles: [] };
                case 419:
                    return { titulo: 'La sesión expiró.', detalles: ['Recarga la página (F5) e intenta de nuevo.'] };
                case 413:
                    return { titulo: 'El archivo es demasiado grande para el servidor.', detalles: ['Reduce el tamaño del archivo o divide la lista.'] };
                case 422:
                    if (data?.status) return { titulo: data.status, detalles: detallesServidor };
                    if (erroresValidacion.length) return { titulo: `No se pudo ${accion}.`, detalles: erroresValidacion };
                    return { titulo: `No se pudo ${accion}: los datos enviados no son válidos.`, detalles: [] };
                case 404:
                    return { titulo: `No se pudo ${accion}: la ruta no existe en el servidor (404).`, detalles: [] };
                case 502:
                case 503:
                case 504:
                    return { titulo: `El servidor no está disponible (HTTP ${response.status}).`, detalles: ['Verifica que los contenedores de la aplicación estén encendidos.'] };
            }

            if (data?.status) return { titulo: data.status, detalles: detallesServidor };
            if (response.status >= 500) {
                return {
                    titulo: `Error interno del servidor al ${accion} (HTTP ${response.status}).`,
                    detalles: [data?.message || 'Revisa storage/logs/laravel.log para más información.'],
                };
            }
            return { titulo: `No se pudo ${accion} (HTTP ${response.status}).`, detalles: data?.message ? [data.message] : [] };
        }

        const errorDeConexion = accion => ({
            titulo: `No se pudo conectar con el servidor para ${accion}.`,
            detalles: ['Verifica la red y que la aplicación esté en línea.'],
        });

        async function ejecutar(cfg, password) {
            const formData = new FormData();
            if (cfg.datos) cfg.datos.forEach((valor, clave) => formData.append(clave, valor));
            formData.append('admin_password', password);
            confirmResetButton.disabled = true;

            try {
                let response;
                try {
                    response = await fetch(cfg.url, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    });
                } catch (e) {
                    console.error(e);
                    closeModal();
                    const err = errorDeConexion(cfg.accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                if (response.status === 403) {
                    // Se queda el modal abierto para reintentar; además se avisa arriba
                    passwordError.style.display = 'block';
                    passwordInput.value = '';
                    passwordInput.focus();
                    const err = await describirError(response, cfg.accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                closeModal();

                if (!response.ok) {
                    const err = await describirError(response, cfg.accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                let data = null;
                try { data = await response.json(); } catch (e) { /* respuesta inesperada */ }
                if (!data) {
                    mostrarAviso(`Respuesta inesperada del servidor al ${cfg.accion}.`, false, ['La acción pudo haberse completado; verifica las listas.']);
                    return;
                }

                mostrarAviso(data.status || (data.success ? 'Acción completada.' : `No se pudo ${cfg.accion}.`), !!data.success, data.detalles || []);

                if (data.success) {
                    await actualizarConteos();
                    // La lista abierta puede haber cambiado: refrescarla
                    if (listaActual) abrirLista(listaActual);
                }
            } finally {
                confirmResetButton.disabled = false;
            }
        }
    </script>
    <style>
        .password-modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            display: none;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            color: white;
        }

        .password-modal {
            background-color: #2c2c2c;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.5);
            text-align: center;
            width: 90%;
            max-width: 400px;
        }

        .password-modal h2 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #fff;
        }

        .password-modal input {
            width: 100%;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 5px;
            border: 1px solid #555;
            background-color: #333;
            color: #fff;
            box-sizing: border-box;
        }

        .password-modal-buttons button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin: 0 10px;
        }

        #confirm-reset-button {
            background-color: #e74c3c;
            color: white;
            font-weight: 700;
        }

        #confirm-reset-button.seguro {
            background-color: #f1cf5f;
            color: #1b1504;
        }

        #confirm-reset-button:disabled {
            opacity: 0.6;
            cursor: wait;
        }

        .modal-advertencia {
            color: #f1cf5f;
            font-weight: 600;
        }

        .password-modal p {
            overflow-wrap: anywhere;
        }

        #cancel-reset-button {
            background-color: #7f8c8d;
            color: white;
        }

        #password-error {
            color: #e74c3c;
            margin-top: 10px;
            display: none;
        }
    </style>
@endsection
