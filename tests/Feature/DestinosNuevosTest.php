<?php

namespace Tests\Feature;

use App\Models\Destino;
use Database\Seeders\DestinosNuevosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Los 8 «lugares que enamoran» agregados el 11/12/2026: Las Terrenas, Isla Saona, Bayahibe,
 * Cabarete, Los Haitises, Lago Enriquillo, Pico Duarte y Salto del Limón.
 */
class DestinosNuevosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function migracion(): object
    {
        return require database_path('migrations/2026_12_11_000015_agregar_destinos_nuevos.php');
    }

    public function test_los_8_destinos_estan_completos(): void
    {
        $this->assertSame(20, Destino::count());

        foreach (DestinosNuevosSeeder::DESTINOS as $datos) {
            $destino = Destino::where('nombre', $datos['nombre'])->firstOrFail();

            $this->assertNotNull($destino->latitud, "{$destino->nombre} sin ubicación");
            $this->assertCount(5, $destino->actividades);
            $this->assertNotEmpty($destino->traducciones['en']['descripcion']);
            $this->assertNotEmpty($destino->traducciones['fr']['descripcion']);

            // Cada foto existe y tiene su crédito (Pico Duarte todavía no tiene foto)
            if ($destino->foto) {
                $this->assertFileExists(public_path($destino->foto));
                $this->assertStringContainsString($destino->foto, file_get_contents(public_path('img/CREDITOS.txt')));
            }
        }
    }

    public function test_cada_destino_nuevo_tiene_su_pagina(): void
    {
        $this->get('/destinos/las-terrenas')->assertOk()
            ->assertSee('Las Terrenas')->assertSee('Playa Cosón y playa Bonita')
            ->assertSee('img/destinos/las-terrenas.jpg');

        $this->get('/destinos/salto-del-limon')->assertOk()->assertSee('Cabalgata hasta la cascada');
        $this->get('/destinos/pico-duarte')->assertOk()->assertSee('3,087 metros');   // sin foto: sale el marcador

        $this->get('/destinos')->assertOk()->assertSee('Isla Saona')->assertSee('Lago Enriquillo');
    }

    public function test_salen_traducidos(): void
    {
        $this->get('/idioma/en');
        $this->get('/destinos/cabarete')->assertSee('Kitesurfing and windsurfing lessons');

        $this->get('/idioma/fr');
        $this->get('/destinos/los-haitises')->assertSee('Balade en bateau dans les mangroves');
    }

    public function test_la_migracion_los_agrega_a_una_pagina_ya_publicada_sin_tocar_lo_demas(): void
    {
        // Como la página publicada antes de hoy: solo los 12 de siempre, y uno editado por el administrador
        Destino::whereIn('nombre', array_column(DestinosNuevosSeeder::DESTINOS, 'nombre'))->delete();
        Destino::where('nombre', 'Jarabacoa')->update(['provincia' => 'Editado por el administrador']);
        $this->assertSame(12, Destino::count());

        $this->migracion()->up();
        $this->migracion()->up();   // si se corre dos veces no los repite

        $this->assertSame(20, Destino::count());
        $this->assertSame('Editado por el administrador', Destino::where('nombre', 'Jarabacoa')->value('provincia'));
    }

    public function test_la_migracion_no_hace_nada_si_la_base_esta_vacia(): void
    {
        Destino::query()->each(fn (Destino $d) => $d->excursiones()->delete());
        Destino::query()->delete();

        $this->migracion()->up();

        $this->assertSame(0, Destino::count());   // ahí los carga ProduccionSeeder con los otros 12
    }
}
