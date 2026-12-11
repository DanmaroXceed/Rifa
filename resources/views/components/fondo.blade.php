{{-- Fondo animado compartido (guirnalda de luces). Reemplaza al video anterior. --}}
<style>
    /* Solo en body (y no en html): así el navegador lo pinta como fondo de
       la página y el canvas con z-index negativo queda visible encima. */
    body {
        background: #0b1324;
    }

    #fondo-guirnalda {
        position: fixed;
        inset: 0;
        width: 100%;
        height: 100%;
        z-index: -1;
        display: block;
        pointer-events: none;
    }
</style>
<canvas id="fondo-guirnalda" aria-hidden="true"></canvas>
<script src="{{ asset('js/fondo-guirnalda.js') }}?v={{ filemtime(public_path('js/fondo-guirnalda.js')) }}" defer></script>
