<?php

namespace Tests\Feature;

use App\Models\Excursion;
use App\Models\Reserva;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ofertas y descuentos: la agencia pone un % de descuento (y, si quiere, hasta qué día vale).
 * La oferta sale en las tarjetas, la ficha, la portada y el catálogo, y se quita sola al vencer.
 */
class OfertasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function samana(): Excursion
    {
        return Excursion::where('slug', 'experiencia-de-playa-en-samana')->firstOrFail();   // RD$ 18,500 con 15 %
    }

    public function test_calcula_el_precio_con_descuento(): void
    {
        $excursion = $this->samana();

        $this->assertTrue($excursion->enOferta());
        $this->assertEquals(15725, $excursion->precioFinal());   // 18,500 − 15 %
        $this->assertSame('RD$ 15,725', $excursion->precioVisible());
        $this->assertSame('RD$ 18,500', $excursion->precioAntesVisible());

        $sinOferta = Excursion::where('slug', 'catamaran-a-isla-saona')->firstOrFail();
        $this->assertFalse($sinOferta->enOferta());
        $this->assertEquals(5900, $sinOferta->precioFinal());
    }

    public function test_la_oferta_vencida_se_quita_sola(): void
    {
        $excursion = $this->samana();

        $excursion->update(['oferta_hasta' => today()]);   // el último día todavía vale
        $this->assertTrue($excursion->fresh()->enOferta());

        $excursion->update(['oferta_hasta' => today()->subDay()]);
        $this->assertFalse($excursion->fresh()->enOferta());
        $this->assertEquals(18500, $excursion->fresh()->precioFinal());
        $this->assertSame(0, Excursion::publicas()->enOferta()->where('id', $excursion->id)->count());
    }

    public function test_la_ficha_y_la_portada_muestran_la_oferta(): void
    {
        $excursion = $this->samana();
        $excursion->update(['oferta_hasta' => today()->addDays(10)]);

        $this->get(route('excursiones.show', $excursion))
            ->assertSee('Oferta especial -15%')
            ->assertSee('<del>RD$ 18,500</del>', false)
            ->assertSee('RD$ 15,725')
            ->assertSee('Oferta válida hasta el')
            ->assertSee('data-precio="15725"', false);

        $this->get('/')
            ->assertSee('Ofertas especiales')
            ->assertSee('-15%')
            ->assertSee($excursion->titulo);
    }

    public function test_sin_ofertas_la_portada_no_muestra_la_seccion(): void
    {
        Excursion::query()->update(['descuento' => null]);

        $this->get('/')->assertDontSee('id="ofertas"', false);
    }

    public function test_el_catalogo_filtra_solo_ofertas(): void
    {
        $this->get('/excursiones?ofertas=1')
            ->assertSee('Experiencia de playa en Samaná')
            ->assertDontSee('Catamarán a isla Saona');
    }

    public function test_la_reserva_guarda_el_precio_con_descuento(): void
    {
        $excursion = $this->samana();
        $turista = Usuario::where('correo', 'maria@correo.test')->firstOrFail();

        $this->actingAs($turista)
            ->post(route('reservas.store', $excursion), ['fecha' => today()->addDays(15)->toDateString(), 'cantidad_personas' => 2])
            ->assertRedirect(route('turista.panel'));

        $reserva = Reserva::where('usuario_id', $turista->id)->where('excursion_id', $excursion->id)->latest('id')->firstOrFail();
        $this->assertEquals(15725, $reserva->precio_persona);
        $this->assertEquals(31450, $reserva->total());

        // Aunque la oferta termine, el total de esa reserva no cambia
        $excursion->update(['descuento' => null]);
        $this->assertEquals(31450, $reserva->fresh()->total());
    }

    public function test_la_agencia_pone_y_quita_la_oferta(): void
    {
        $excursion = Excursion::where('slug', 'catamaran-a-isla-saona')->firstOrFail();
        $agencia = $excursion->agencia;
        $datos = [
            'titulo' => $excursion->titulo, 'tipo' => $excursion->tipo, 'categoria' => $excursion->categoria,
            'destino_id' => $excursion->destino_id, 'descripcion' => $excursion->descripcion,
            'precio' => (float) $excursion->precio, 'duracion' => $excursion->duracion,
            'ubicacion' => $excursion->ubicacion, 'disponible' => 1,
        ];
        $hasta = today()->addWeek()->toDateString();

        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['descuento' => 20, 'oferta_hasta' => $hasta]);
        $this->assertSame(20, $excursion->fresh()->descuento);
        $this->assertTrue($excursion->fresh()->enOferta());

        // Sin descuento no hay oferta: la fecha también se borra
        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['descuento' => '', 'oferta_hasta' => $hasta]);
        $this->assertNull($excursion->fresh()->descuento);
        $this->assertNull($excursion->fresh()->oferta_hasta);

        // Descuento fuera de rango o fecha pasada: no se guarda
        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['descuento' => 95])
            ->assertSessionHasErrors('descuento');
        $this->actingAs($agencia)->put(route('agencia.excursiones.update', $excursion), $datos + ['descuento' => 10, 'oferta_hasta' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors('oferta_hasta');
    }
}
