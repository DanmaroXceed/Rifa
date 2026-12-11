@extends('app')

@section('contenido')
    <link href="{{ asset('css/menu.css?v=' . time()) }}" rel="stylesheet">
    <div class="video-container">
        <video autoplay muted loop id="background-video">
            <source src="{{ asset('background.mp4') }}" type="video/mp4">
            Tu navegador no soporta el formato de video.
        </video>
    </div>

    <div id="password-modal-overlay" class="password-modal-overlay">
        <div class="password-modal">
            <h2>Confirmar Acción</h2>
            <p id="modal-text-description"></p>
            <input type="password" id="password-input" placeholder="Contraseña...">
            <div id="password-error">Contraseña incorrecta.</div>
            <div class="password-modal-buttons">
                <button id="confirm-reset-button">Confirmar</button>
                <button id="cancel-reset-button">Cancelar</button>
            </div>
        </div>
    </div>

    <div class="menu-container admin-main">
        <h1 class="menu-title">Administrar Datos</h1>

        <div class="admin-forms">
            @component('components.form-upload', [
                'id' => 'empleados_csv',
                'route' => 'admin.upload.empleados',
                'label' => 'Cargar Empleados',
                'lista' => 'empleados',
            ])
            @endcomponent

            @component('components.form-upload', [
                'id' => 'prizes_csv',
                'route' => 'admin.upload.premios',
                'label' => 'Cargar Premios',
                'lista' => 'premios',
            ])
            @endcomponent

            <form action="{{ route('admin.reset') }}" method="POST" class="upload-form" id="reset-sistema-form">
                @csrf
                <button type="submit" class="menu-button critical">
                    Reiniciar Sistema
                </button>
            </form>

            <form action="{{ route('admin.reset.ganadores') }}" method="POST" class="upload-form" id="reset-ganadores-form">
                @csrf
                <button type="submit" class="menu-button warning">
                    Reiniciar Ganadores
                </button>
            </form>
        </div>
        <br>
        <a href="{{ route('menu') }}" class="menu-button">Volver al Menú</a>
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
        document.querySelectorAll('.file-input').forEach(input => {
            input.addEventListener('change', function() {
                const fileName = this.files[0] ? this.files[0].name : 'Sin archivo seleccionado.';
                const label = this.nextElementSibling;
                const formGroupFile = this.closest('.form-group-file');
                const submitButton = formGroupFile.querySelector('.upload-button');

                label.querySelector('span').textContent = fileName;
                submitButton.style.display = this.files[0] ? 'block' : 'none';
            });
        });

        // --- Panel lateral para verificar listas ---
        const listaPanel = document.getElementById('lista-panel');
        const listaTitulo = document.getElementById('lista-panel-titulo');
        const listaResumen = document.getElementById('lista-panel-resumen');
        let listaActual = null;
        let tablaLista = null;

        const listas = {
            empleados: {
                titulo: 'Lista de Empleados',
                url: "{{ route('admin.lista.empleados') }}",
                columnas: [
                    { title: 'No. Emp.', data: 'numero_emp' },
                    { title: 'Nombre', data: 'nombre' },
                    { title: 'Área', data: 'area' },
                    { title: 'Estado', data: 'ganador',
                      render: (g, type) => type === 'display'
                          ? (g ? '<span class="badge bg-warning text-dark">Ganador</span>' : '<span class="badge bg-secondary">Participa</span>')
                          : (g ? 'Ganador' : 'Participa') },
                ],
                resumen: d => `${d.length} empleados · ${d.filter(e => e.ganador).length} ganadores`,
            },
            premios: {
                titulo: 'Lista de Premios',
                url: "{{ route('admin.lista.premios') }}",
                columnas: [
                    { title: 'No.', data: 'numero_premio', type: 'num' },
                    { title: 'Premio', data: 'premio' },
                    { title: 'Ganador', data: 'ganador',
                      render: (g, type) => type === 'display'
                          ? (g ? `<span class="text-warning">${$('<div>').text(g).html()}</span>` : '<span class="badge bg-success">Disponible</span>')
                          : (g || 'Disponible') },
                ],
                resumen: d => `${d.length} premios · ${d.filter(p => !p.ganador).length} disponibles`,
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
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && listaActual && passwordModalOverlay.style.display !== 'flex') cerrarLista();
        });

        // --- Unified Form and Modal Logic ---
        let formToSubmit = null;
        const passwordModalOverlay = document.getElementById('password-modal-overlay');
        const modalTextDescription = document.getElementById('modal-text-description');
        const confirmResetButton = document.getElementById('confirm-reset-button');
        const cancelResetButton = document.getElementById('cancel-reset-button');
        const passwordInput = document.getElementById('password-input');
        const passwordError = document.getElementById('password-error');

        // Single event listener for all upload forms
        document.querySelectorAll('.upload-form').forEach(form => {
            form.addEventListener('submit', function(event) {
                event.preventDefault();
                const formId = this.id;

                if (formId === 'reset-ganadores-form') {
                    formToSubmit = this;
                    modalTextDescription.textContent = 'Por favor, ingresa la contraseña para reiniciar los ganadores.';
                    openModal();
                } else if (formId === 'reset-sistema-form') {
                    formToSubmit = this;
                    modalTextDescription.textContent = 'Esta acción eliminará todos los datos. Ingresa la contraseña para reiniciar el sistema.';
                    openModal();
                } else {
                    const archivo = this.querySelector('.file-input')?.files[0];
                    const tipo = this.querySelector('[name="prizes_csv"]') ? 'premios' : 'empleados';
                    if (!archivo) {
                        mostrarAviso(`Selecciona un archivo CSV de ${tipo}.`, false);
                        return;
                    }
                    if (!/\.csv$/i.test(archivo.name)) {
                        mostrarAviso(`El archivo de ${tipo} debe ser un CSV (.csv).`, false, [`Archivo elegido: ${archivo.name}`]);
                        return;
                    }
                    if (archivo.size === 0) {
                        mostrarAviso(`El archivo de ${tipo} está vacío.`, false, [`Archivo elegido: ${archivo.name}`]);
                        return;
                    }
                    formToSubmit = this;
                    modalTextDescription.textContent = 'Esta acción reemplazará los datos actuales. Ingresa la contraseña para cargar el archivo.';
                    openModal();
                }
            });
        });

        // --- Modal Control Functions ---
        cancelResetButton.addEventListener('click', () => {
            closeModal();
        });

        passwordModalOverlay.addEventListener('click', (event) => {
            if (event.target === passwordModalOverlay) {
                closeModal();
            }
        });

        // La contraseña se valida en el servidor (ADMIN_PASSWORD en .env)
        confirmResetButton.addEventListener('click', () => {
            if (formToSubmit) {
                submitForm(formToSubmit, passwordInput.value);
            }
        });

        passwordInput.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') confirmResetButton.click();
        });

        function openModal() {
            passwordModalOverlay.style.display = 'flex';
            passwordInput.focus();
        }

        function closeModal() {
            passwordModalOverlay.style.display = 'none';
            passwordError.style.display = 'none';
            passwordInput.value = '';
            formToSubmit = null;
        }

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

        function accionDeFormulario(formElement) {
            switch (formElement.id) {
                case 'reset-sistema-form': return 'reiniciar el sistema';
                case 'reset-ganadores-form': return 'reiniciar los ganadores';
            }
            return formElement.querySelector('[name="prizes_csv"]') ? 'cargar los premios' : 'cargar los empleados';
        }

        async function submitForm(formElement, password) {
            const accion = accionDeFormulario(formElement);
            const formData = new FormData(formElement);
            formData.append('admin_password', password);
            confirmResetButton.disabled = true;

            try {
                let response;
                try {
                    response = await fetch(formElement.action, {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                            'Accept': 'application/json',
                        },
                    });
                } catch (e) {
                    console.error(e);
                    closeModal();
                    const err = errorDeConexion(accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                if (response.status === 403) {
                    // Se queda el modal abierto para reintentar; además se avisa arriba
                    passwordError.style.display = 'block';
                    passwordInput.value = '';
                    passwordInput.focus();
                    const err = await describirError(response, accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                closeModal();

                if (!response.ok) {
                    const err = await describirError(response, accion);
                    mostrarAviso(err.titulo, false, err.detalles);
                    return;
                }

                let data = null;
                try { data = await response.json(); } catch (e) { /* respuesta inesperada */ }
                if (!data) {
                    mostrarAviso(`Respuesta inesperada del servidor al ${accion}.`, false, ['La acción pudo haberse completado; verifica las listas.']);
                    return;
                }

                mostrarAviso(data.status || (data.success ? 'Acción completada.' : `No se pudo ${accion}.`), !!data.success, data.detalles || []);

                if (data.success) {
                    // Limpiar el archivo elegido tras una carga correcta
                    const input = formElement.querySelector('.file-input');
                    if (input) {
                        input.value = '';
                        input.dispatchEvent(new Event('change'));
                    }
                    // Si la lista abierta es la que se acaba de cargar o reiniciar, refrescarla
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