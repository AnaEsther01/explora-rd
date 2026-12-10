<?php

namespace Tests\Feature;

use App\Models\Pago;
use App\Models\Plan;
use App\Models\Usuario;
use App\Support\Fotos;
use App\Support\Monedas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Modo «nube» (Vercel + Supabase): las fotos van al disco «supabase» y los archivos privados
 * a «supabase_privado». Aquí se simulan con discos falsos (no se conecta a Supabase).
 */
class NubeTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        config(['explora.disco_fotos' => 'supabase', 'explora.disco_privado' => 'supabase_privado']);
        Storage::fake('supabase');
        Storage::fake('supabase_privado');
    }

    public function test_las_fotos_subidas_van_a_supabase(): void
    {
        $ruta = Fotos::guardar(UploadedFile::fake()->create('logo.png', 50, 'image/png'), 'logos');

        $this->assertStringStartsWith('storage/logos/', $ruta);
        Storage::disk('supabase')->assertExists(substr($ruta, strlen('storage/')));
        $this->assertTrue(Fotos::existe($ruta));
        $this->assertTrue(Fotos::existe('img/destinos/jarabacoa.jpg'));   // las fotos de ejemplo siguen en public/
        $this->assertFalse(Fotos::existe('img/no-existe.jpg'));

        Fotos::borrar($ruta);
        Storage::disk('supabase')->assertMissing(substr($ruta, strlen('storage/')));
    }

    public function test_la_ruta_storage_manda_a_la_foto_en_supabase(): void
    {
        $this->get('/storage/logos/abc.png')->assertStatus(301);
        $this->get('/storage/../.env')->assertNotFound();

        config(['explora.disco_fotos' => 'public']);   // en la computadora e InfinityFree no se usa
        $this->get('/storage/logos/abc.png')->assertNotFound();
    }

    public function test_los_comprobantes_y_las_tasas_van_al_cajon_privado(): void
    {
        $agencia = Usuario::where('correo', 'info@brisatropical.test')->firstOrFail();
        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), [
            'plan_id' => Plan::where('clave', 'mensual')->value('id'),
            'comprobante' => UploadedFile::fake()->create('pago.pdf', 80, 'application/pdf'),
        ]);

        $pago = Pago::where('agencia_id', $agencia->id)->where('estado', 'pendiente')->firstOrFail();
        Storage::disk('supabase_privado')->assertExists($pago->comprobante);
        $this->assertTrue($pago->tieneComprobante());

        $admin = Usuario::where('correo', 'admin@explorard.test')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.pagos.comprobante', $pago))->assertOk();

        Monedas::guardarTasas(['USD' => 61, 'EUR' => 70]);
        Storage::disk('supabase_privado')->assertExists('tasas.json');
        $this->assertEquals(61, Monedas::todas()['USD']['tasa']);
    }

    public function test_el_reporte_se_lee_desde_el_cajon_privado(): void
    {
        $admin = Usuario::where('correo', 'admin@explorard.test')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.reporte.ver'))->assertNotFound();

        Storage::disk('supabase_privado')->put('reportes/reporte.html', '<h1>Reporte de prueba</h1>');
        $this->actingAs($admin)->get(route('admin.reporte.ver'))->assertOk()->assertSee('Reporte de prueba');
        $this->actingAs($admin)->get(route('admin.reporte'))->assertOk();
    }

    public function test_explora_preparar_no_hace_nada_si_la_base_esta_al_dia(): void
    {
        $this->artisan('explora:preparar')
            ->expectsOutput('La base de datos ya estaba al día.')
            ->assertSuccessful();

        $this->assertSame(12, DB::table('destinos')->count());
    }

    public function test_explora_preparar_crea_los_cajones_una_sola_vez(): void
    {
        putenv('SUPABASE_URL=https://proyecto.supabase.co');
        putenv('SUPABASE_SERVICE_ROLE_KEY=llave-falsa');
        Http::fake(['*' => Http::sequence()
            ->push(['name' => 'explorard-publico'], 200)              // el público se crea
            ->push(['message' => 'The resource already exists'], 409), // el privado ya existía
        ]);

        try {
            $this->artisan('explora:preparar')->assertSuccessful();
            $this->assertTrue(Cache::get('explora.cajones_listos'));
            Http::assertSentCount(2);

            // La segunda vez ya no le pregunta nada a Supabase
            $this->artisan('explora:preparar')->assertSuccessful();
            Http::assertSentCount(2);
        } finally {
            putenv('SUPABASE_URL');
            putenv('SUPABASE_SERVICE_ROLE_KEY');
        }
    }
}
