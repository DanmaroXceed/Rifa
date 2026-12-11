{{--
    Selector de premios (escenario + tablero).
    Se activa con RIFA_SELECTOR_PREMIOS=nuevo (valor por defecto) en .env.
    Para volver a la cuadrícula anterior: RIFA_SELECTOR_PREMIOS=clasico.
--}}
<link href="{{ asset('css/selector-premios.css') }}?v={{ filemtime(public_path('css/selector-premios.css')) }}" rel="stylesheet">

<section class="sp hidden" id="selector-premios" aria-labelledby="sp-titulo">
  <div class="sp-cuerpo">
    <header class="sp-encabezado">
        <p class="sp-evento">Posada Fiscalía {{ now()->year }}</p>
        <h1 class="sp-titulo" id="sp-titulo">Premio a rifar</h1>
        <p class="sp-avance"><strong id="sp-avance">–</strong> premios por entregar</p>
    </header>

    <div class="sp-centro">
        <button type="button" class="sp-btn sp-flecha" id="sp-anterior">
            <i class="bi bi-chevron-left" aria-hidden="true"></i>Anterior
        </button>
        <article class="sp-tarjeta" id="sp-tarjeta" aria-live="polite">
            <span class="sp-mayor hidden" id="sp-mayor"><i class="bi bi-star-fill" aria-hidden="true"></i> Premio mayor</span>
            <i class="bi bi-gift sp-icono" id="sp-icono" aria-hidden="true"></i>
            <p class="sp-numero" id="sp-numero">PREMIO #–</p>
            <h2 class="sp-nombre" id="sp-nombre">–</h2>
            <p class="sp-cantidad" id="sp-cantidad"></p>
            <button type="button" class="sp-btn sp-btn-oro sp-btn-xl" id="sp-rifar">
                <i class="bi bi-play-fill" aria-hidden="true"></i> Rifar este premio
            </button>
            <p class="sp-atajo"><kbd>Enter</kbd> rifar · <kbd>←</kbd> <kbd>→</kbd> cambiar premio</p>
        </article>
        <button type="button" class="sp-btn sp-flecha" id="sp-siguiente">
            <i class="bi bi-chevron-right" aria-hidden="true"></i>Siguiente
        </button>
    </div>

    <div class="sp-proximos">
        <span>Después:</span>
        <div class="sp-chips" id="sp-chips"></div>
        <button type="button" class="sp-btn" id="sp-ver-todos">
            <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i> Ver todos
        </button>
    </div>
  </div>

    <nav class="inicio-barra" aria-label="Opciones">
        <button type="button" class="inicio-barra-btn" id="sp-barra-inicio">
            <i class="bi bi-arrow-left" aria-hidden="true"></i><span>Inicio</span>
        </button>
        <div class="inicio-barra-grupo">
            <button type="button" class="inicio-barra-btn" id="sp-barra-ganadores">
                <i class="bi bi-trophy" aria-hidden="true"></i><span>Ganadores</span>
            </button>
            <button type="button" class="inicio-barra-btn" id="sp-barra-especial">
                <i class="bi bi-star" aria-hidden="true"></i><span>Sorteo especial</span>
            </button>
            <button type="button" class="inicio-barra-btn" id="sp-barra-pantalla">
                <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span>Pantalla completa</span>
            </button>
        </div>
    </nav>

    {{-- Tablero con todos los números --}}
    <div class="sp-todos" id="sp-todos" role="dialog" aria-modal="true" aria-labelledby="sp-todos-titulo" aria-hidden="true">
        <div class="sp-todos-caja">
            <div class="sp-todos-cab">
                <div>
                    <h2 id="sp-todos-titulo">Todos los premios</h2>
                    <p>Toca un número para ver el premio · <strong id="sp-todos-avance">–</strong> por entregar</p>
                </div>
                <button type="button" class="sp-btn" id="sp-todos-cerrar">
                    <i class="bi bi-x-lg" aria-hidden="true"></i> Cerrar
                </button>
            </div>
            <div class="sp-todos-cuerpo">
                <div class="sp-tablero" id="sp-tablero"></div>
                <aside class="sp-detalle">
                    <span class="sp-mayor hidden" id="sp-det-mayor"><i class="bi bi-star-fill" aria-hidden="true"></i> Premio mayor</span>
                    <i class="bi bi-gift sp-icono" id="sp-det-icono" aria-hidden="true"></i>
                    <p class="sp-numero" id="sp-det-numero">PREMIO #–</p>
                    <h2 class="sp-nombre" id="sp-det-nombre">–</h2>
                    <button type="button" class="sp-btn sp-btn-oro sp-btn-xl" id="sp-det-elegir">
                        <i class="bi bi-check-lg" aria-hidden="true"></i> Elegir este
                    </button>
                    <p class="sp-atajo">Regresa a la pantalla anterior con este premio listo para rifar</p>
                </aside>
            </div>
            <div class="sp-leyenda">
                <span><i class="sp-ley-disponible"></i>Disponible</span>
                <span><i class="sp-ley-entregado"></i>Entregado</span>
                <span><i class="sp-ley-elegido"></i>Seleccionado</span>
                <span><i class="sp-ley-actual"></i>En pantalla</span>
            </div>
        </div>
    </div>
</section>

<script src="{{ asset('js/selector-premios.js') }}?v={{ filemtime(public_path('js/selector-premios.js')) }}"></script>
