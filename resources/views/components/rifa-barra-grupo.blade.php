{{-- Botones de la barra inferior que se repiten en todas las pantallas de la rifa.
     rifa.js los maneja por su atributo data-rifa-accion. --}}
<div class="inicio-barra-grupo">
    <button type="button" class="inicio-barra-btn" data-rifa-accion="ganadores">
        <i class="bi bi-trophy" aria-hidden="true"></i><span class="js-ganadores-texto">Ganadores</span>
    </button>
    <button type="button" class="inicio-barra-btn" data-rifa-accion="especial">
        <i class="bi bi-star" aria-hidden="true"></i><span>Sorteo especial</span>
    </button>
    <button type="button" class="inicio-barra-btn" data-rifa-accion="nuevo-premio">
        <i class="bi bi-plus-circle" aria-hidden="true"></i><span>Nuevo premio</span>
    </button>
    <button type="button" class="inicio-barra-btn" data-rifa-accion="pantalla">
        <i class="bi bi-arrows-fullscreen" aria-hidden="true"></i><span class="js-pantalla-texto">Pantalla completa</span>
    </button>
</div>
