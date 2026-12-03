<?php

namespace Tests\Feature;

use App\Models\Excursion;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Planes de las agencias: prueba gratis de 30 días, pago por transferencia,
 * aprobación del administrador y excursiones ocultas cuando el plan vence.
 */
class PlanesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function agencia(): Usuario
    {
        return Usuario::where('correo', 'info@brisatropical.test')->firstOrFail();
    }

    private function admin(): Usuario
    {
        return Usuario::where('correo', 'admin@explorard.test')->firstOrFail();
    }

    public function test_los_planes_tienen_los_precios_del_proyecto(): void
    {
        $this->assertEquals(1500, Plan::where('clave', 'mensual')->value('precio'));
        $this->assertEquals(15000, Plan::where('clave', 'anual')->value('precio'));
        $this->assertEquals(3000, Plan::where('clave', 'anual')->first()->ahorro());   // ahorra 2 meses
        $this->assertEquals(1250, Plan::where('clave', 'anual')->first()->precioPorMes());
    }

    public function test_una_agencia_nueva_tiene_30_dias_gratis(): void
    {
        $this->post('/registro', [
            'rol' => 'agencia',
            'nombre' => 'Rosa Díaz',
            'nombre_comercial' => 'Caribe Azul Tours',
            'correo' => 'rosa@caribeazul.test',
            'whatsapp' => '18095557777',
            'contrasena' => 'clave1234',
            'contrasena_confirmation' => 'clave1234',
        ])->assertRedirect(route('agencia.panel'));

        $agencia = Usuario::where('correo', 'rosa@caribeazul.test')->firstOrFail();
        $this->assertTrue($agencia->planVigente());
        $this->assertTrue($agencia->enPrueba());
        $this->assertTrue($agencia->plan_vence->isSameDay(today()->addDays(Plan::DIAS_DE_PRUEBA)));

        // Los turistas no tienen plan
        $this->assertNull(Usuario::where('correo', 'maria@correo.test')->value('plan_vence'));
    }

    public function test_si_el_plan_vence_sus_excursiones_se_ocultan(): void
    {
        $agencia = $this->agencia();
        $excursion = $agencia->excursiones()->where('disponible', true)->firstOrFail();

        $this->get(route('excursiones.show', $excursion))->assertOk();

        $agencia->update(['plan_vence' => today()->subDay()]);

        $this->assertFalse($agencia->fresh()->planVigente());
        $this->get(route('excursiones.show', $excursion))->assertNotFound();
        $this->get('/excursiones')->assertDontSee($excursion->titulo);
        $this->assertSame(0, Excursion::publicas()->where('agencia_id', $agencia->id)->count());

        // Nadie puede reservarla
        $turista = Usuario::where('correo', 'maria@correo.test')->firstOrFail();
        $this->actingAs($turista)
            ->post(route('reservas.store', $excursion), ['fecha' => today()->addWeek()->toDateString(), 'cantidad_personas' => 2])
            ->assertNotFound();
    }

    public function test_el_ultimo_dia_del_plan_todavia_se_ve(): void
    {
        $agencia = $this->agencia();
        $agencia->update(['plan_vence' => today()]);

        $this->assertTrue($agencia->fresh()->planVigente());
        $this->assertSame(1, $agencia->fresh()->diasDePlan());
        $this->assertGreaterThan(0, Excursion::publicas()->where('agencia_id', $agencia->id)->count());
    }

    public function test_la_agencia_ve_su_plan_y_puede_entrar_al_panel_aunque_este_vencido(): void
    {
        $agencia = $this->agencia();

        $this->actingAs($agencia)->get(route('agencia.plan'))
            ->assertOk()
            ->assertSee('Plan activo')
            ->assertSee('RD$ 15,000')
            ->assertSee('Ahorras RD$ 3,000')
            ->assertSee(config('explora.banco.numero'));

        $agencia->update(['plan_vence' => today()->subDays(3)]);

        $this->actingAs($agencia->fresh())->get(route('agencia.panel'))
            ->assertOk()
            ->assertSee('Tu plan venció');
        $this->actingAs($agencia->fresh())->get(route('agencia.reservas.index'))->assertOk();
    }

    public function test_la_agencia_envia_un_pago_con_su_comprobante(): void
    {
        Storage::fake('local');
        $agencia = $this->agencia();
        $mensual = Plan::where('clave', 'mensual')->firstOrFail();

        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), [
            'plan_id' => $mensual->id,
            'referencia' => '987654',
            'comprobante' => UploadedFile::fake()->create('comprobante.jpg', 120, 'image/jpeg'),
        ])->assertRedirect(route('agencia.plan'));

        $pago = Pago::where('agencia_id', $agencia->id)->where('estado', 'pendiente')->firstOrFail();
        $this->assertEquals(1500, $pago->monto);
        $this->assertSame(1, $pago->meses);
        Storage::disk('local')->assertExists($pago->comprobante);

        // No puede enviar otro mientras este espera revisión
        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), [
            'plan_id' => $mensual->id,
            'comprobante' => UploadedFile::fake()->create('otro.jpg', 120, 'image/jpeg'),
        ])->assertSessionHas('error');
        $this->assertSame(1, Pago::where('agencia_id', $agencia->id)->where('estado', 'pendiente')->count());
    }

    public function test_el_comprobante_es_obligatorio_y_debe_ser_foto_o_pdf(): void
    {
        Storage::fake('local');
        $agencia = $this->agencia();
        $plan = Plan::first();

        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), ['plan_id' => $plan->id])
            ->assertSessionHasErrors('comprobante');
        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), [
            'plan_id' => $plan->id,
            'comprobante' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('comprobante');
        $this->actingAs($agencia)->post(route('agencia.plan.pagar'), [
            'plan_id' => 999,
            'comprobante' => UploadedFile::fake()->create('pago.pdf', 50, 'application/pdf'),
        ])->assertSessionHasErrors('plan_id');
    }

    public function test_al_aprobar_un_pago_vencido_el_plan_empieza_hoy(): void
    {
        $agencia = $this->agencia();
        $agencia->update(['plan_vence' => today()->subDays(10)]);
        $pago = Pago::create(['agencia_id' => $agencia->id, 'plan_id' => Plan::where('clave', 'mensual')->value('id'),
            'monto' => 1500, 'meses' => 1, 'estado' => 'pendiente']);

        $this->actingAs($this->admin())->patch(route('admin.pagos.aprobar', $pago))->assertSessionHas('exito');

        $pago->refresh();
        $this->assertSame('aprobado', $pago->estado);
        $this->assertTrue($pago->vigente_desde->isSameDay(today()));
        $this->assertTrue($agencia->fresh()->plan_vence->isSameDay(today()->addMonthNoOverflow()->subDay()));
        $this->assertGreaterThan(0, Excursion::publicas()->where('agencia_id', $agencia->id)->count()); // vuelven a verse
    }

    public function test_al_aprobar_con_dias_restantes_se_suman_al_final(): void
    {
        $agencia = $this->agencia();
        $vence = today()->addDays(10);
        $agencia->update(['plan_vence' => $vence]);
        $pago = Pago::create(['agencia_id' => $agencia->id, 'plan_id' => Plan::where('clave', 'anual')->value('id'),
            'monto' => 15000, 'meses' => 12, 'estado' => 'pendiente']);

        $pago->aprobar();

        $this->assertTrue($pago->fresh()->vigente_desde->isSameDay($vence->copy()->addDay()));
        $this->assertTrue($agencia->fresh()->plan_vence->isSameDay($vence->copy()->addDay()->addMonthsNoOverflow(12)->subDay()));
        $this->assertFalse($agencia->fresh()->enPrueba());
    }

    public function test_el_admin_rechaza_un_pago_con_un_motivo(): void
    {
        $pago = Pago::where('estado', 'pendiente')->firstOrFail();
        $venceAntes = $pago->agencia->plan_vence;
        $admin = $this->admin();

        $this->actingAs($admin)->patch(route('admin.pagos.rechazar', $pago), ['nota' => ''])->assertSessionHasErrors('nota');
        $this->actingAs($admin)->patch(route('admin.pagos.rechazar', $pago), ['nota' => 'No llegó la transferencia'])
            ->assertSessionHas('exito');

        $this->assertSame('rechazado', $pago->fresh()->estado);
        $this->assertTrue($pago->agencia->fresh()->plan_vence->isSameDay($venceAntes));   // el plan no cambia

        // Un pago ya revisado no se puede aprobar después
        $this->actingAs($admin)->patch(route('admin.pagos.aprobar', $pago))->assertSessionHas('error');
        $this->assertSame('rechazado', $pago->fresh()->estado);

        // La agencia ve el motivo
        $this->actingAs($pago->agencia)->get(route('agencia.plan'))->assertSee('No llegó la transferencia');
    }

    public function test_el_admin_ve_los_pagos_el_comprobante_y_cambia_los_precios(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('comprobantes/prueba.png', 'imagen');
        $pago = Pago::where('estado', 'pendiente')->firstOrFail();
        $pago->update(['comprobante' => 'comprobantes/prueba.png']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.pagos.index'))
            ->assertOk()
            ->assertSee('Aventuras Jarabacoa')
            ->assertSee('Ver comprobante');
        $this->actingAs($admin)->get(route('admin.pagos.comprobante', $pago))
            ->assertOk()
            ->assertSee('imagen');

        $anual = Plan::where('clave', 'anual')->firstOrFail();
        $this->actingAs($admin)->patch(route('admin.planes.update', $anual), ['precio' => 14000, 'descripcion' => 'Oferta'])
            ->assertSessionHas('exito');
        $this->assertEquals(14000, $anual->fresh()->precio);
        $this->actingAs($admin)->patch(route('admin.planes.update', $anual), ['precio' => -5])->assertSessionHasErrors('precio');
    }

    public function test_solo_el_admin_ve_los_pagos_y_los_comprobantes(): void
    {
        $pago = Pago::firstOrFail();

        $this->get(route('admin.pagos.index'))->assertRedirect(route('login'));
        // El middleware de roles manda a cada quien a su propio panel
        $this->actingAs($this->agencia())->get(route('admin.pagos.index'))->assertRedirect(route('agencia.panel'));
        $this->actingAs($this->agencia())->get(route('admin.pagos.comprobante', $pago))->assertRedirect(route('agencia.panel'));
        $this->actingAs($this->agencia())->patch(route('admin.pagos.aprobar', $pago))->assertRedirect(route('agencia.panel'));
        $this->assertSame($pago->estado, $pago->fresh()->estado);   // la agencia no pudo aprobarlo

        $turista = Usuario::where('correo', 'maria@correo.test')->firstOrFail();
        $this->actingAs($turista)->get(route('agencia.plan'))->assertRedirect(route('turista.panel'));
    }
}
