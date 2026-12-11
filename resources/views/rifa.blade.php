@extends('app')

@section('contenido')
<link href="{{ asset('css/rifa.css') }}?v={{ filemtime(public_path('css/rifa.css')) }}" rel="stylesheet">
<link href="{{ asset('css/rifa-escenas.css') }}?v={{ filemtime(public_path('css/rifa-escenas.css')) }}" rel="stylesheet">

@include('components.fondo')

<div class="inicio" id="initial-screen">
    <main class="inicio-centro">
        <p class="inicio-evento">Posada Fiscalía {{ now()->year }}</p>
        <h1 id="title" class="inicio-titulo">Rifa Navideña</h1>

        {{-- Se llena con el estado real de la rifa (rifa.js → /estado-rifa) --}}
        <div id="inicio-estado" class="inicio-estado" aria-live="polite">
            <p class="inicio-cargando">Consultando premios y participantes…</p>
        </div>

        <button id="start-btn" class="inicio-cta hidden" type="button">
            <i class="bi bi-play-fill" aria-hidden="true"></i>
            <span id="start-btn-texto">Iniciar rifa</span>
        </button>
        <a id="inicio-cta-admin" class="inicio-cta inicio-cta-secundario hidden" href="{{ route('admin') }}">
            <i class="bi bi-gear" aria-hidden="true"></i>
            <span>Ir a Administrar datos</span>
        </a>
        <button id="inicio-cta-ganadores" class="inicio-cta hidden" type="button">
            <i class="bi bi-trophy" aria-hidden="true"></i>
            <span>Ver ganadores</span>
        </button>
        <button id="inicio-cta-reintentar" class="inicio-cta inicio-cta-secundario hidden" type="button">
            <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
            <span>Reintentar</span>
        </button>

        <p id="inicio-atajo" class="inicio-atajo hidden">
            También puedes presionar <kbd>Espacio</kbd> o <kbd>Enter</kbd>
        </p>
    </main>

    <nav class="inicio-barra" aria-label="Opciones">
        <a class="inicio-barra-btn" href="{{ route('menu') }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i><span>Menú</span>
        </a>
        @include('components.rifa-barra-grupo')
    </nav>
</div>

{{-- Selector clásico (RIFA_SELECTOR_PREMIOS=clasico) --}}
<div class="content-overlay rf-con-barra hidden" id="premios-screen">
    <h2 class="section-title">Selecciona un premio para rifar</h2>
    <div id="premios-container" class="premios-grid"></div>
</div>

{{-- Sorteo: carrete de nombres y, al detenerse, el recuadro del ganador --}}
<section class="rf-pantalla rf-con-barra hidden" id="ruleta-screen" aria-live="polite">
    <header class="rf-encabezado">
        <p class="rf-evento">Posada Fiscalía {{ now()->year }}</p>
        <div class="rf-premio-activo">
            <i id="premio-activo-icono" class="bi bi-gift" aria-hidden="true"></i>
            <span id="premio-activo-numero" class="rf-premio-activo-num">PREMIO</span>
            <strong id="premio-activo-nombre">Cargando…</strong>
        </div>
    </header>

    <div class="rf-escenario" id="rf-escenario">
        <p class="rf-sorteando" id="rf-sorteando">Sorteando entre <strong id="rf-participantes">…</strong> participantes</p>
        <div class="rf-carrete" aria-hidden="true">
            <div class="rf-tira" id="rf-tira"></div>
            <div class="rf-ventana"></div>
        </div>
    </div>

    <article class="rf-ganador hidden" id="ganador-final-container">
        <div class="rf-ganador-trofeo"><i class="bi bi-trophy-fill" aria-hidden="true"></i></div>
        <p class="rf-ganador-felicidades">¡Felicidades!</p>
        <h2 class="rf-ganador-nombre" id="ganador-nombre"></h2>
        <p class="rf-ganador-datos">
            <span id="ganador-area"></span>
            <span id="ganador-numero" class="rf-ganador-emp"></span>
        </p>
        <div class="rf-ganador-premio">
            <i id="ganador-premio-icono" class="bi bi-gift" aria-hidden="true"></i>
            <div>
                <small id="ganador-premio-num"></small>
                <strong id="ganador-premio"></strong>
            </div>
        </div>
        <button id="btn-continuar" class="rf-btn rf-btn-oro rf-btn-xl" type="button">
            <i class="bi bi-arrow-right-circle-fill" aria-hidden="true"></i><span>Siguiente premio</span>
        </button>
        <p class="rf-atajo"><kbd>Enter</kbd> siguiente premio</p>
    </article>
</section>

{{-- Todos los premios entregados --}}
<section class="rf-pantalla rf-con-barra hidden" id="fin-rifa-screen">
    <div class="rf-fin">
        <div class="rf-ganador-trofeo rf-fin-trofeo"><i class="bi bi-trophy-fill" aria-hidden="true"></i></div>
        <p class="rf-evento">Posada Fiscalía {{ now()->year }}</p>
        <h2 class="rf-titulo">¡Rifa terminada!</h2>
        <p class="rf-texto" id="fin-rifa-texto">Se entregaron todos los premios.</p>
        <div class="rf-acciones">
            <button id="btn-ver-ganadores" class="rf-btn rf-btn-oro rf-btn-xl" type="button">
                <i class="bi bi-trophy-fill" aria-hidden="true"></i><span>Ver ganadores</span>
            </button>
            <a class="rf-btn rf-btn-grande" href="{{ route('admin.ganadores.descargar') }}">
                <i class="bi bi-download" aria-hidden="true"></i><span>Descargar lista</span>
            </a>
        </div>
        <p class="rf-texto rf-texto-chico">¿Llegó otro premio? Agrégalo con <strong>Nuevo premio</strong> y la rifa continúa.</p>
    </div>
</section>

{{-- Lista completa de ganadores --}}
<section class="rf-pantalla rf-con-barra hidden" id="ganadores-screen">
    <header class="rf-encabezado">
        <p class="rf-evento">Posada Fiscalía {{ now()->year }}</p>
        <h2 class="rf-titulo rf-titulo-chico">Ganadores</h2>
        <p class="rf-texto" id="ganadores-resumen"></p>
    </header>
    <div id="lista-ganadores" class="rf-ganadores-lista"></div>
    <button id="btn-volver-inicio" class="rf-btn rf-btn-oro" type="button">
        <i class="bi bi-house-fill" aria-hidden="true"></i><span>Volver al inicio</span>
    </button>
</section>

{{-- Barra para las pantallas de sorteo, final y ganadores (inicio y selector tienen la suya) --}}
<nav class="inicio-barra rf-barra" id="rf-barra" aria-label="Opciones">
    <button type="button" class="inicio-barra-btn" data-rifa-accion="inicio">
        <i class="bi bi-house" aria-hidden="true"></i><span>Inicio</span>
    </button>
    @include('components.rifa-barra-grupo')
</nav>

<canvas id="rf-confeti" class="rf-confeti" aria-hidden="true"></canvas>

{{-- Modal: ganadores --}}
<div class="modal fade rf-modal" id="modalGanadores" tabindex="-1" aria-labelledby="modalGanadoresLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-scrollable modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h2 class="modal-title" id="modalGanadoresLabel"><i class="bi bi-trophy-fill" aria-hidden="true"></i> Ganadores</h2>
        <button type="button" class="rf-btn rf-btn-chico" data-bs-dismiss="modal">
            <i class="bi bi-x-lg" aria-hidden="true"></i><span>Cerrar</span>
        </button>
      </div>
      <div class="modal-body" id="lista-ganadores-modal">
        <p class="rf-texto">Cargando…</p>
      </div>
    </div>
  </div>
</div>

{{-- Modal: sorteo especial --}}
<div class="modal fade rf-modal" id="modalSorteoEspecial" tabindex="-1" aria-labelledby="modalSorteoEspecialLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h2 id="modalSorteoEspecialLabel" class="modal-title"><i class="bi bi-star-fill" aria-hidden="true"></i> Sorteo especial</h2>
        <button type="button" class="rf-btn rf-btn-chico" data-bs-dismiss="modal">
            <i class="bi bi-x-lg" aria-hidden="true"></i><span>Cerrar</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <div id="sorteo-especial-inicio" class="rf-modal-centro">
            <p class="rf-texto">Se rifará un premio especial entre los participantes que aún no han ganado.</p>
            <button id="btn-iniciar-sorteo-especial" class="rf-btn rf-btn-oro rf-btn-xl" type="button">
                <i class="bi bi-play-fill" aria-hidden="true"></i><span>Iniciar sorteo</span>
            </button>
        </div>

        <div id="sorteo-especial-ruleta" class="hidden">
            <div class="rf-carrete rf-carrete-chico" aria-hidden="true">
                <div class="rf-tira" id="rf-tira-especial"></div>
                <div class="rf-ventana"></div>
            </div>
            <p id="nombre-animacion-especial" class="rf-texto rf-texto-chico">Sorteando…</p>
        </div>

        <div id="sorteo-especial-ganador" class="hidden rf-modal-centro">
            <p class="rf-ganador-felicidades">¡Felicidades!</p>
            <p id="ganador-nombre-especial" class="rf-ganador-nombre rf-ganador-nombre-chico"></p>
            <p id="ganador-area-especial" class="rf-ganador-datos"></p>
            <div class="rf-ganador-premio"><i class="bi bi-star-fill" aria-hidden="true"></i><div><strong>Premio especial</strong></div></div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- Modal: nuevo premio --}}
<div class="modal fade rf-modal" id="modalNuevoPremio" tabindex="-1" aria-labelledby="modalNuevoPremioLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form class="modal-content" id="form-nuevo-premio" novalidate>
      <div class="modal-header">
        <h2 id="modalNuevoPremioLabel" class="modal-title"><i class="bi bi-plus-circle-fill" aria-hidden="true"></i> Nuevo premio</h2>
        <button type="button" class="rf-btn rf-btn-chico" data-bs-dismiss="modal">
            <i class="bi bi-x-lg" aria-hidden="true"></i><span>Cerrar</span>
        </button>
      </div>
      <div class="modal-body">
        <p class="rf-texto rf-texto-chico rf-izq">Se agrega a la lista de premios y queda listo para rifarse.</p>
        <label class="rf-campo">
            <span>Nombre del premio</span>
            <input type="text" id="np-nombre" maxlength="150" required autocomplete="off" placeholder="Ej. Televisor 50 pulgadas">
        </label>
        <div class="rf-vista-icono" id="np-vista" aria-live="polite">
            <i class="bi bi-gift" id="np-vista-icono" aria-hidden="true"></i><span id="np-vista-texto">El icono se elige según el nombre</span>
        </div>
        <div class="rf-campos-fila">
            <label class="rf-campo">
                <span>Número</span>
                <input type="text" id="np-numero" maxlength="5" autocomplete="off" inputmode="numeric">
            </label>
            <label class="rf-check">
                <input type="checkbox" id="np-mayor"><span>Premio mayor</span>
            </label>
        </div>
        <label class="rf-campo">
            <span>Contraseña de administración</span>
            <input type="password" id="np-clave" required autocomplete="current-password">
        </label>
        <p class="rf-aviso hidden" id="np-error" role="alert"></p>
      </div>
      <div class="modal-footer">
        <button type="button" class="rf-btn" data-bs-dismiss="modal"><i class="bi bi-x-lg" aria-hidden="true"></i><span>Cancelar</span></button>
        <button type="submit" class="rf-btn rf-btn-oro" id="np-guardar"><i class="bi bi-check-lg" aria-hidden="true"></i><span>Agregar premio</span></button>
      </div>
    </form>
  </div>
</div>

<script>
    window.csrfToken = "{{ csrf_token() }}";
</script>
@if (config('app.selector_premios') !== 'clasico')
    @include('components.selector-premios')
@endif
<script src="{{ asset('js/rifa.js') }}?v={{ filemtime(public_path('js/rifa.js')) }}"></script>
@endsection
