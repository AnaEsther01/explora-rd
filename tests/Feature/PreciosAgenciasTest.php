<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Support\Monedas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Precios de los planes en «Únete como agencia» (portada, /agencias y registro):
 * salen en pesos y en dólares, y siguen la moneda que eligió el visitante.
 */
class PreciosAgenciasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Monedas::guardarTasas(['USD' => 60, 'EUR' => 70]);   // RD$1,500 = US$25 y RD$15,000 = US$250
    }

    public function test_la_portada_muestra_los_planes_en_pesos_y_dolares(): void
    {
        $this->get('/')->assertOk()->assertSeeInOrder([
            'Plan mensual', 'RD$ 1,500', '≈ US$ 25',
            'Ahorras RD$ 3,000', 'Plan anual', 'RD$ 15,000', '≈ US$ 250', 'Sale a RD$ 1,250 al mes.',
            'Los primeros 30 días son gratis.',
        ]);
    }

    public function test_la_pagina_de_agencias_tambien_muestra_los_precios(): void
    {
        $this->get('/agencias')->assertOk()
            ->assertSee('RD$ 1,500')->assertSee('≈ US$ 25')
            ->assertSee('RD$ 15,000')->assertSee('≈ US$ 250');
    }

    public function test_el_registro_de_agencia_muestra_el_resumen_de_precios(): void
    {
        $this->get('/registro?tipo=agencia')->assertOk()
            ->assertSee('Los primeros 30 días son gratis.')
            ->assertSeeInOrder(['RD$ 1,500', '(≈ US$ 25)', 'RD$ 15,000', '(≈ US$ 250)']);
    }

    public function test_en_dolares_el_precio_grande_sale_en_dolares_y_debajo_en_pesos(): void
    {
        $this->get('/moneda/USD');

        $this->get('/')->assertOk()
            ->assertSeeInOrder(['US$ 25', 'RD$ 1,500', 'US$ 250', 'RD$ 15,000'])
            ->assertSee('El precio en US$ es aproximado.')
            ->assertDontSee('≈ US$ 25');
    }

    public function test_si_el_administrador_cambia_el_precio_se_ve_al_momento(): void
    {
        Plan::where('clave', 'mensual')->update(['precio' => 1800]);

        $this->get('/')->assertSee('RD$ 1,800')->assertSee('≈ US$ 30')->assertDontSee('RD$ 1,500');
    }

    public function test_los_precios_salen_traducidos(): void
    {
        $this->get('/idioma/en');
        $this->get('/')->assertSee('Monthly plan')->assertSee('The first 30 days are free.');

        $this->get('/idioma/fr');
        $this->get('/')->assertSee('Forfait annuel')->assertSee('Les 30 premiers jours sont gratuits.');
    }
}
