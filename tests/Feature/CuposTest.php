<?php

namespace Tests\Feature;

use App\Models\Excursion;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Cupo por fecha: una excursión puede tener un máximo de personas por día.
 * Se cuentan las reservas pendientes y confirmadas; las canceladas no ocupan cupo.
 */
class CuposTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function excursion(int $cupo = 10): Excursion
    {
        $excursion = Excursion::where('slug', 'catamaran-a-isla-saona')->firstOrFail();
        $excursion->update(['cupo_diario' => $cupo]);

        return $excursion;
    }

    private function turista(string $correo = 'maria@correo.test'): Usuario
    {
        return Usuario::where('correo', $correo)->firstOrFail();
    }

    private function fecha(): string
    {
        return today()->addDays(20)->toDateString();
    }

    private function ocupar(Excursion $excursion, int $personas, string $estado = 'confirmada'): void
    {
        Reserva::create([
            'usuario_id' => Usuario::factory()->create()->id,
            'excursion_id' => $excursion->id,
            'fecha' => $this->fecha(),
            'cantidad_personas' => $personas,
            'estado' => $estado,
        ]);
    }

    public function test_cuenta_los_cupos_libres_de_una_fecha(): void
    {
        $excursion = $this->excursion(10);
        $this->ocupar($excursion, 4, 'confirmada');
        $this->ocupar($excursion, 3, 'pendiente');
        $this->ocupar($excursion, 5, 'cancelada');   // las canceladas no ocupan cupo

        $this->assertSame(3, $excursion->cuposLibres($this->fecha()));
        $this->assertSame(10, $excursion->cuposLibres(today()->addDays(21)->toDateString()));

        $excursion->update(['cupo_diario' => null]);
        $this->assertNull($excursion->fresh()->cuposLibres($this->fecha()));   // sin límite
    }

    public function test_se_puede_reservar_si_hay_cupo(): void
    {
        $excursion = $this->excursion(10);
        $this->ocupar($excursion, 6);

        $this->actingAs($this->turista())
            ->post(route('reservas.store', $excursion), ['fecha' => $this->fecha(), 'cantidad_personas' => 4])
            ->assertRedirect(route('turista.panel'));

        $this->assertSame(0, $excursion->cuposLibres($this->fecha()));
    }

    public function test_no_deja_pasar_del_cupo_y_dice_cuantos_quedan(): void
    {
        $excursion = $this->excursion(10);
        $this->ocupar($excursion, 7);

        $this->actingAs($this->turista())
            ->post(route('reservas.store', $excursion), ['fecha' => $this->fecha(), 'cantidad_personas' => 4])
            ->assertSessionHasErrors(['cantidad_personas' => 'Solo quedan 3 cupos para esa fecha.']);

        $this->assertSame(0, $this->turista()->reservas()
            ->where('excursion_id', $excursion->id)->whereDate('fecha', $this->fecha())->count());
    }

    public function test_una_fecha_llena_no_acepta_mas_reservas(): void
    {
        $excursion = $this->excursion(5);
        $this->ocupar($excursion, 5);

        $this->actingAs($this->turista())
            ->post(route('reservas.store', $excursion), ['fecha' => $this->fecha(), 'cantidad_personas' => 1])
            ->assertSessionHasErrors('cantidad_personas');
    }

    public function test_la_ficha_muestra_el_maximo_y_la_consulta_de_cupos_responde(): void
    {
        $excursion = $this->excursion(40);
        $this->ocupar($excursion, 15);

        $this->get(route('excursiones.show', $excursion))
            ->assertSee('Máximo 40 personas por día.')
            ->assertSee(route('excursiones.cupos', $excursion), false);

        $this->getJson(route('excursiones.cupos', $excursion).'?fecha='.$this->fecha())
            ->assertOk()
            ->assertExactJson(['limite' => 40, 'libres' => 25]);

        $this->getJson(route('excursiones.cupos', $excursion))->assertStatus(422);   // falta la fecha
    }

    public function test_la_consulta_de_cupos_no_cambia_la_pagina_a_la_que_se_vuelve(): void
    {
        $excursion = $this->excursion(40);
        $ficha = route('excursiones.show', $excursion);

        $this->get($ficha);
        // Así la manda app.js: como consulta interna
        $this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->getJson(route('excursiones.cupos', $excursion).'?fecha='.$this->fecha());

        // Al cambiar el idioma o la moneda, se vuelve a la ficha (no a la consulta de cupos)
        $this->get('/moneda/USD')->assertRedirect($ficha);
    }

    public function test_sin_cupo_la_ficha_no_muestra_el_aviso(): void
    {
        $excursion = Excursion::where('slug', 'rafting-en-el-rio-yaque-del-norte')->firstOrFail();
        $this->assertNull($excursion->cupo_diario);

        $this->get(route('excursiones.show', $excursion))->assertDontSee('id="avisoCupos"', false);
    }

    public function test_la_agencia_pone_el_cupo_de_su_excursion(): void
    {
        $excursion = Excursion::where('slug', 'catamaran-a-isla-saona')->firstOrFail();
        $agencia = $excursion->agencia;
        $datos = [
            'titulo' => $excursion->titulo, 'tipo' => $excursion->tipo, 'categoria' => $excursion->categoria,
            'destino_id' => $excursion->destino_id, 'descripcion' => $excursion->descripcion,
            'precio' => (float) $excursion->precio, 'duracion' => $excursion->duracion,
            'ubicacion' => $excursion->ubicacion, 'disponible' => 1,
        ];

        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['cupo_diario' => 25]);
        $this->assertSame(25, $excursion->fresh()->cupo_diario);

        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['cupo_diario' => '']);
        $this->assertNull($excursion->fresh()->cupo_diario);   // vacío = sin límite

        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['cupo_diario' => 0])
            ->assertSessionHasErrors('cupo_diario');
    }
}
