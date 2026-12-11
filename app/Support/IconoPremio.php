<?php

namespace App\Support;

/**
 * Elige el icono de un premio a partir de su nombre, con el diccionario
 * de config/premios_iconos.php (categorías en orden de prioridad).
 */
class IconoPremio
{
    /** @var array<int, array{nombre: string, icono: string, patron: string}>|null */
    private static ?array $reglas = null;

    /**
     * @return array{icono: string, categoria: string, generico: bool}
     */
    public static function para(?string $nombre): array
    {
        $texto = ' ' . self::normalizar((string) $nombre) . ' ';

        foreach (self::reglas() as $regla) {
            if (preg_match($regla['patron'], $texto)) {
                return ['icono' => $regla['icono'], 'categoria' => $regla['nombre'], 'generico' => false];
            }
        }

        // Respaldo: tolera errores de dedo en palabras largas
        foreach (explode(' ', trim($texto)) as $palabra) {
            $largo = strlen($palabra);
            if ($largo < 6) {
                continue;
            }
            $tolerancia = $largo >= 10 ? 2 : 1;
            foreach (self::reglas() as $regla) {
                foreach ($regla['sueltas'] as $clave) {
                    if (abs(strlen($clave) - $largo) <= $tolerancia && levenshtein($palabra, $clave) <= $tolerancia) {
                        return ['icono' => $regla['icono'], 'categoria' => $regla['nombre'], 'generico' => false];
                    }
                }
            }
        }

        $predeterminado = config('premios_iconos.predeterminado', ['icono' => 'bi-gift', 'nombre' => 'Regalo']);

        return ['icono' => $predeterminado['icono'], 'categoria' => $predeterminado['nombre'], 'generico' => true];
    }

    /** Mayúsculas, sin acentos ni signos, con espacios simples: "Cámara 4K-Pro" → "CAMARA 4K PRO". */
    public static function normalizar(string $texto): string
    {
        $texto = mb_strtoupper($texto, 'UTF-8');
        $texto = strtr($texto, [
            'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U', 'Ñ' => 'N',
            'À' => 'A', 'È' => 'E', 'Ì' => 'I', 'Ò' => 'O', 'Ù' => 'U',
        ]);
        $texto = preg_replace('/[^A-Z0-9]+/', ' ', $texto);

        return trim(preg_replace('/\s+/', ' ', $texto));
    }

    /** Olvida las reglas calculadas (útil en pruebas al cambiar la configuración). */
    public static function reiniciar(): void
    {
        self::$reglas = null;
    }

    private static function reglas(): array
    {
        if (self::$reglas !== null) {
            return self::$reglas;
        }

        self::$reglas = [];
        foreach (config('premios_iconos.categorias', []) as $categoria) {
            $normalizadas = array_values(array_filter(array_map(
                fn ($p) => self::normalizar($p),
                $categoria['palabras'] ?? []
            )));
            if (!$normalizadas) {
                continue;
            }
            $palabras = array_map(fn ($p) => preg_quote($p, '/'), $normalizadas);
            // Las frases más largas primero; palabra completa con plural opcional (S / ES)
            usort($palabras, fn ($a, $b) => strlen($b) <=> strlen($a));
            self::$reglas[] = [
                'nombre' => $categoria['nombre'],
                'icono' => $categoria['icono'],
                'patron' => '/ (?:' . implode('|', $palabras) . ')(?:ES|S)? /',
                // Palabras sueltas de 6+ letras para la búsqueda tolerante
                'sueltas' => array_values(array_filter($normalizadas, fn ($p) => !str_contains($p, ' ') && strlen($p) >= 6)),
            ];
        }

        return self::$reglas;
    }
}
