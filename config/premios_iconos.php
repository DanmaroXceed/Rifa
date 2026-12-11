<?php

/*
|--------------------------------------------------------------------------
| Iconos de premios
|--------------------------------------------------------------------------
|
| El icono de cada premio se elige por palabras de su nombre. Se revisan las
| categorías EN ORDEN y gana la primera que coincide; por eso las frases más
| específicas ("CARRO MULTIUSOS", "SECADORA DE CABELLO") van antes que las
| generales ("CARRO", "SECADORA").
|
| Cómo se comparan las palabras:
|   - Sin importar mayúsculas, acentos ni signos: "Cámara" = "CAMARA".
|   - Palabra completa, con plural opcional: "TELEVISOR" coincide con
|     "TELEVISORES", pero "CAMA" NO coincide con "CAMARA".
|   - Se pueden usar frases de varias palabras: "TEATRO EN CASA".
|
| Para agregar un premio nuevo basta con añadir su palabra clave a la
| categoría correcta (o crear una categoría). Los iconos son de Bootstrap
| Icons 1.11: https://icons.getbootstrap.com
|
| Si no hay coincidencia exacta se tolera un error de dedo en palabras
| largas ("BATIDOTRA" → BATIDORA, "HUMIFICADOR" → HUMIDIFICADOR).
|
| Si ninguna categoría coincide se usa 'predeterminado'. En Administrar datos
| → Premios → Ver lista se ve qué icono recibió cada premio.
|
*/

return [

    'predeterminado' => ['icono' => 'bi-gift', 'nombre' => 'Regalo'],

    'categorias' => [
        // --- Frases que deben ganar antes que palabras más generales ---
        ['nombre' => 'Organización', 'icono' => 'bi-bookshelf', 'palabras' => [
            'CARRO MULTIUSOS', 'CARRITO MULTIUSOS', 'CARRO ORGANIZADOR', 'CARRITO DE COCINA',
        ]],
        ['nombre' => 'Cuidado personal', 'icono' => 'bi-magic', 'palabras' => [
            'SECADORA DE CABELLO', 'SECADORA DE PELO', 'PLANCHA DE CABELLO', 'PLANCHA PARA CABELLO',
            'PLANCHA DE PELO', 'RIZADOR', 'ONDULADOR', 'RASURADORA', 'AFEITADORA', 'CORTADORA DE CABELLO',
            'PERFUME', 'LOCION', 'MAQUILLAJE', 'KIT DE BELLEZA', 'CEPILLO ALISADOR', 'CEPILLO DE AIRE',
            'CEPILLO SECADOR', 'CEPILLO ELECTRICO',
        ]],
        ['nombre' => 'Ejercicio', 'icono' => 'bi-heart-pulse', 'palabras' => [
            'BICICLETA ESTATICA', 'CAMINADORA', 'ELIPTICA', 'PESAS', 'MANCUERNAS', 'TAPETE DE YOGA',
        ]],
        ['nombre' => 'Audio', 'icono' => 'bi-speaker', 'palabras' => [
            'TEATRO EN CASA', 'BARRA DE SONIDO', 'MINICOMPONENTE', 'BOCINA', 'BAFLE', 'ALEXA', 'ECHO DOT',
            'ECHO POP', 'MODULAR', 'ESTEREO',
        ]],
        ['nombre' => 'Seguridad', 'icono' => 'bi-camera-video', 'palabras' => [
            'CAMARA DE SEGURIDAD', 'CAMARA DE VIGILANCIA', 'CAMARA WIFI', 'CAMARA IP', 'VIDEOPORTERO',
        ]],

        // Antes que Muebles / Accesorios / Tarjeta: "JUEGO DE MESA", "TECLADO MUSICAL", "MONEDERO DE PIEL"
        ['nombre' => 'Juguetes', 'icono' => 'bi-puzzle', 'palabras' => ['JUGUETE', 'JUEGO DE MESA', 'LEGO', 'PELUCHE', 'MUNECA']],
        ['nombre' => 'Música', 'icono' => 'bi-music-note-beamed', 'palabras' => ['GUITARRA', 'TECLADO MUSICAL', 'KARAOKE', 'MICROFONO']],
        ['nombre' => 'Bolsas', 'icono' => 'bi-handbag', 'palabras' => ['BOLSA', 'BOLSO', 'CARTERA', 'MONEDERO DE PIEL']],

        // --- Vehículos ---
        ['nombre' => 'Motocicleta', 'icono' => 'bi-scooter', 'palabras' => [
            'MOTO', 'MOTOCICLETA', 'ITALIKA', 'MOTONETA', 'SCOOTER', 'CUATRIMOTO',
        ]],
        ['nombre' => 'Bicicleta', 'icono' => 'bi-bicycle', 'palabras' => ['BICICLETA', 'BICI']],
        ['nombre' => 'Automóvil', 'icono' => 'bi-car-front', 'palabras' => ['AUTO', 'AUTOMOVIL', 'COCHE', 'CAMIONETA']],

        // --- Tecnología ---
        ['nombre' => 'Televisión', 'icono' => 'bi-tv', 'palabras' => [
            'TELEVISOR', 'TELEVISION', 'TV', 'SMART TV', 'PANTALLA', 'ROKU', 'FIRE TV', 'CHROMECAST',
        ]],
        ['nombre' => 'Tableta', 'icono' => 'bi-tablet', 'palabras' => ['TABLETA', 'TABLET', 'IPAD']],
        ['nombre' => 'Celular', 'icono' => 'bi-phone', 'palabras' => [
            'CELULAR', 'SMARTPHONE', 'TELEFONO', 'IPHONE', 'MOTOROLA', 'SAMSUNG GALAXY',
        ]],
        ['nombre' => 'Computadora', 'icono' => 'bi-laptop', 'palabras' => [
            'LAPTOP', 'COMPUTADORA', 'NOTEBOOK', 'MACBOOK', 'CHROMEBOOK', 'PC',
        ]],
        ['nombre' => 'Monitor', 'icono' => 'bi-display', 'palabras' => ['MONITOR']],
        ['nombre' => 'Impresora', 'icono' => 'bi-printer', 'palabras' => ['IMPRESORA', 'MULTIFUNCIONAL']],
        ['nombre' => 'Audífonos', 'icono' => 'bi-headphones', 'palabras' => [
            'AUDIFONOS', 'AUDIFONO', 'AIRPODS', 'DIADEMA', 'HEADSET',
        ]],
        ['nombre' => 'Cámara', 'icono' => 'bi-camera', 'palabras' => ['CAMARA', 'CAMARA FOTOGRAFICA', 'GOPRO']],
        ['nombre' => 'Reloj inteligente', 'icono' => 'bi-smartwatch', 'palabras' => [
            'SMARTWATCH', 'RELOJ INTELIGENTE', 'SMARTBAND', 'APPLE WATCH',
        ]],
        ['nombre' => 'Videojuegos', 'icono' => 'bi-controller', 'palabras' => [
            'CONSOLA', 'XBOX', 'PLAYSTATION', 'PS5', 'PS4', 'NINTENDO', 'SWITCH', 'CONTROL INALAMBRICO',
        ]],
        ['nombre' => 'Proyector', 'icono' => 'bi-projector', 'palabras' => ['PROYECTOR']],
        ['nombre' => 'Accesorios de cómputo', 'icono' => 'bi-usb-drive', 'palabras' => [
            'MEMORIA USB', 'USB', 'DISCO DURO', 'TECLADO', 'MOUSE', 'RATON', 'ROUTER', 'POWER BANK', 'CARGADOR',
        ]],

        // --- Hogar y cocina ---
        ['nombre' => 'Café', 'icono' => 'bi-cup-hot', 'palabras' => ['CAFETERA', 'MOLINO DE CAFE', 'TETERA', 'HERVIDOR', 'HERVIDORA', 'JARRA HERVIDORA']],
        ['nombre' => 'Electrodomésticos de cocina', 'icono' => 'bi-egg-fried', 'palabras' => [
            'LICUADORA', 'BATIDORA', 'FREIDORA', 'FREIDORA DE AIRE', 'HORNO', 'MICROONDAS', 'SANDWICHERA',
            'TOSTADOR', 'TOSTADORA', 'WAFLERA', 'PROCESADOR DE ALIMENTOS', 'EXTRACTOR DE JUGOS', 'EXPRIMIDOR',
            'OLLA', 'OLLA EXPRESS', 'OLLA DE LENTO COCIMIENTO', 'ARROCERA', 'PARRILLA ELECTRICA', 'ESTUFA',
            'BATERIA DE COCINA', 'SARTEN', 'CUCHILLOS', 'JUEGO DE CUCHILLOS',
        ]],
        ['nombre' => 'Asador', 'icono' => 'bi-fire', 'palabras' => ['ASADOR', 'PARRILLA', 'BRASERO', 'DISCO PARA ASAR']],
        ['nombre' => 'Vajilla y cristalería', 'icono' => 'bi-cup', 'palabras' => [
            'VAJILLA', 'TAZA', 'TAZAS', 'VASO', 'COPA', 'PLATO', 'JARRA', 'CUBIERTOS', 'TERMO', 'TUPPER',
            'TOPPER', 'CONTENEDORES', 'TARRO', 'FRUTERO', 'ENSALADERA', 'CHAROLA', 'DULCERO', 'REFRACTARIO',
        ]],
        ['nombre' => 'Frío', 'icono' => 'bi-snow', 'palabras' => ['HIELERA', 'REFRIGERADOR', 'FRIGOBAR', 'CONGELADOR', 'ENFRIADOR']],
        ['nombre' => 'Clima', 'icono' => 'bi-fan', 'palabras' => [
            'VENTILADOR', 'CALENTADOR', 'CALEFACTOR', 'AIRE ACONDICIONADO', 'PURIFICADOR', 'HUMIDIFICADOR',
        ]],
        ['nombre' => 'Limpieza', 'icono' => 'bi-wind', 'palabras' => [
            'ASPIRADORA', 'ROBOT ASPIRADORA', 'TRAPEADOR', 'HIDROLAVADORA', 'LAVADORA', 'SECADORA', 'PLANCHA',
        ]],
        ['nombre' => 'Blancos', 'icono' => 'bi-moon-stars', 'palabras' => [
            'COBERTOR', 'COBIJA', 'EDREDON', 'COLCHA', 'SABANAS', 'ALMOHADA', 'ALMOHADAS', 'TOALLA',
            'TOALLAS', 'MANTA', 'FRAZADA', 'COJIN',
        ]],
        ['nombre' => 'Muebles', 'icono' => 'bi-lamp', 'palabras' => [
            'SOFA', 'SILLON', 'SALA', 'CAMA', 'COLCHON', 'MESA', 'SILLA', 'TABURETE', 'BANCO', 'ESCRITORIO',
            'COMEDOR', 'BURO', 'LAMPARA', 'ESPEJO', 'PERCHERO',
        ]],
        ['nombre' => 'Organización', 'icono' => 'bi-bookshelf', 'palabras' => [
            'ESTANTE', 'ESTANTERIA', 'ANAQUEL', 'RACK', 'REPISA', 'LIBRERO', 'ORGANIZADOR', 'CAJONERA',
            'ZAPATERA', 'CARRO', 'CARRITO', 'GABINETE', 'ARCHIVERO',
        ]],

        // --- Otros ---
        ['nombre' => 'Herramientas', 'icono' => 'bi-tools', 'palabras' => [
            'TALADRO', 'ROTOMARTILLO', 'HERRAMIENTA', 'HERRAMIENTAS', 'CAJA DE HERRAMIENTAS', 'PULIDORA',
            'ESMERILADORA', 'COMPRESOR', 'DESARMADORES', 'SIERRA',
        ]],
        ['nombre' => 'Viaje', 'icono' => 'bi-suitcase', 'palabras' => ['MALETA', 'MALETAS', 'EQUIPAJE', 'VALIJA']],
        ['nombre' => 'Mochila', 'icono' => 'bi-backpack', 'palabras' => ['MOCHILA', 'BACKPACK']],
        ['nombre' => 'Paseo', 'icono' => 'bi-airplane', 'palabras' => ['VIAJE', 'HOSPEDAJE', 'HOTEL', 'BOLETO DE AVION', 'VUELO']],
        ['nombre' => 'Dinero', 'icono' => 'bi-cash-coin', 'palabras' => [
            'EFECTIVO', 'DINERO', 'BONO', 'PREMIO EN EFECTIVO', 'PESOS',
        ]],
        ['nombre' => 'Tarjeta de regalo', 'icono' => 'bi-credit-card', 'palabras' => [
            'TARJETA DE REGALO', 'GIFT CARD', 'MONEDERO', 'VALE', 'VALES', 'CERTIFICADO DE REGALO',
        ]],
        ['nombre' => 'Canasta', 'icono' => 'bi-basket', 'palabras' => [
            'CANASTA', 'CANASTA NAVIDENA', 'DESPENSA', 'ARCON', 'VINO', 'VINOS', 'TEQUILA', 'BOTELLA', 'WHISKY',
        ]],
        ['nombre' => 'Reloj', 'icono' => 'bi-clock', 'palabras' => ['RELOJ', 'DESPERTADOR']],
        ['nombre' => 'Joyería', 'icono' => 'bi-gem', 'palabras' => ['JOYERIA', 'ANILLO', 'COLLAR', 'PULSERA', 'ARETES']],
        ['nombre' => 'Lentes', 'icono' => 'bi-sunglasses', 'palabras' => ['LENTES', 'GAFAS']],
        ['nombre' => 'Jardín', 'icono' => 'bi-flower1', 'palabras' => ['JARDIN', 'PLANTA', 'MACETA', 'PODADORA']],
    ],

];
