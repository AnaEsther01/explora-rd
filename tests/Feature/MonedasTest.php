<?php

namespace Tests\Feature;

use App\Models\Excursion;
use App\Models\Usuario;
use App\Support\Monedas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Precios en pesos, dólares o euros: el turista elige la moneda en el menú
 * y el administrador escribe las tasas. Las agencias siempre cobran en pesos.
 */
class MonedasTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Monedas::guardarTasas(['USD' => 60, 'EUR' => 70]);
    }

    public function test_por_defecto_los_precios_salen_en_pesos(): void
    {
        $this->get('/excursiones/catamaran-a-isla-saona')
            ->assertOk()
            ->assertSee('RD$ 5,900')
            ->assertDontSee('La agencia cobra en pesos dominicanos');
    }

    public function test_convierte_a_dolares_y_euros(): void
    {
        $this->assertSame('RD$ 6,000', Monedas::formatear(6000, 'DOP'));
        $this->assertSame('US$ 100', Monedas::formatear(6000, 'USD'));
        $this->assertSame('€ 86', Monedas::formatear(6000, 'EUR'));   // 6000 / 70 = 85.7 → 86
    }

    public function test_el_turista_elige_dolares_y_se_recuerda(): void
    {
        $this->get('/moneda/USD')->assertRedirect();

        $this->get('/excursiones/catamaran-a-isla-saona')
            ->assertSee('US$ 98')                                        // 5,900 / 60
            ->assertSee('La agencia cobra en pesos dominicanos: RD$ 5,900 por persona.', false)
            ->assertSee('data-tasa="60"', false);

        $this->get('/excursiones')->assertSee('US$ 98');
        $this->get('/destinos/punta-cana')->assertSee('US$');
    }

    public function test_una_moneda_que_no_existe_se_ignora(): void
    {
        $this->get('/moneda/BTC');
        $this->get('/excursiones/catamaran-a-isla-saona')->assertSee('RD$ 5,900');
    }

    public function test_reservar_sigue_guardando_el_precio_en_pesos(): void
    {
        $this->get('/moneda/EUR');
        $turista = Usuario::where('correo', 'maria@correo.test')->firstOrFail();
        $excursion = Excursion::where('slug', 'catamaran-a-isla-saona')->firstOrFail();

        $this->actingAs($turista)
            ->post(route('reservas.store', $excursion), ['fecha' => today()->addDays(30)->toDateString(), 'cantidad_personas' => 2])
            ->assertRedirect(route('turista.panel'));

        $this->assertEquals(5900, $excursion->fresh()->precio);   // el precio de la excursión no cambia
    }

    public function test_el_administrador_cambia_las_tasas(): void
    {
        $admin = Usuario::where('correo', 'admin@explorard.test')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.pagos.index'))->assertSee('Tasas de cambio para los turistas');

        $this->actingAs($admin)->patch(route('admin.tasas.update'), ['USD' => 59, 'EUR' => 64])->assertSessionHas('exito');
        $this->assertEquals(59, Monedas::todas()['USD']['tasa']);
        $this->assertEquals(64, Monedas::todas()['EUR']['tasa']);
        $this->assertNotNull(Monedas::actualizado());

        $this->actingAs($admin)->patch(route('admin.tasas.update'), ['USD' => 0, 'EUR' => 'abc'])
            ->assertSessionHasErrors(['USD', 'EUR']);

        // Solo el administrador
        $agencia = Usuario::where('correo', 'info@brisatropical.test')->firstOrFail();
        $this->actingAs($agencia)->patch(route('admin.tasas.update'), ['USD' => 1, 'EUR' => 1])
            ->assertRedirect(route('agencia.panel'));
        $this->assertEquals(59, Monedas::todas()['USD']['tasa']);
    }

    public function test_el_selector_sale_en_el_menu(): void
    {
        $this->get('/')
            ->assertSee(route('moneda', 'USD'), false)
            ->assertSee(route('moneda', 'EUR'), false);
    }
}
