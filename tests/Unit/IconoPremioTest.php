<?php

namespace Tests\Unit;

use App\Support\IconoPremio;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class IconoPremioTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        IconoPremio::reiniciar();
    }

    #[DataProvider('casos')]
    public function test_asigna_la_categoria_esperada(string $premio, string $categoria): void
    {
        $this->assertSame($categoria, IconoPremio::para($premio)['categoria']);
    }

    public static function casos(): array
    {
        return [
            ['MOTO ITALIKA', 'Motocicleta'],
            ['Televisor LG 32"', 'Televisión'],
            ['Pantalla 40" Hisense', 'Televisión'],
            ['Cámara de seguridad', 'Seguridad'],
            ['Cámara fotográfica Canon', 'Cámara'],
            ['SOFA CAMA', 'Muebles'],                       // "CAMA" no debe confundirse con "CAMARA"
            ['CARRO MULTIUSOS 10 CAJONES', 'Organización'],
            ['Secadora de cabello', 'Cuidado personal'],    // frase antes que "SECADORA"
            ['Juego de mesa Monopoly', 'Juguetes'],
            ['IMPRESORAS', 'Impresora'],                    // plural
            ['BATIDOTRA HAMILTON BEACH', 'Electrodomésticos de cocina'], // error de dedo
            ['HUMIFICADOR 1S10', 'Clima'],
            ['Cosa desconocida', 'Regalo'],
        ];
    }

    public function test_sin_coincidencia_usa_el_predeterminado(): void
    {
        $r = IconoPremio::para('XYZ');
        $this->assertTrue($r['generico']);
        $this->assertSame('bi-gift', $r['icono']);
    }

    public function test_respeta_cambios_en_la_configuracion(): void
    {
        config(['premios_iconos.categorias' => [
            ['nombre' => 'Patineta', 'icono' => 'bi-star', 'palabras' => ['PATINETA']],
        ]]);
        IconoPremio::reiniciar();

        $this->assertSame('bi-star', IconoPremio::para('Patinetas eléctricas')['icono']);
    }
}
