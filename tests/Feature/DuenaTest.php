<?php

namespace Tests\Feature;

use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * La cuenta de la dueña de Explora RD está protegida: no se puede borrar, suspender
 * ni dejar de ser administradora, y solo ella la puede editar.
 * (Su correo va en .env: EXPLORA_CORREO_DUENA. Aquí se usa la cuenta de prueba del administrador.)
 */
class DuenaTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Usuario $duena;

    private Usuario $otroAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['explora.duena' => 'ADMIN@explorard.test']);   // sin importar mayúsculas
        $this->duena = Usuario::where('correo', 'admin@explorard.test')->firstOrFail();
        $this->otroAdmin = Usuario::factory()->administrador()->create();
    }

    public function test_reconoce_a_la_duena(): void
    {
        $this->assertTrue($this->duena->esDuena());
        $this->assertFalse($this->otroAdmin->esDuena());

        config(['explora.duena' => null]);
        $this->assertFalse($this->duena->fresh()->esDuena());   // sin correo en .env, nadie es dueña
    }

    public function test_otro_administrador_no_puede_borrarla_ni_suspenderla(): void
    {
        $this->actingAs($this->otroAdmin)->delete(route('admin.usuarios.destroy', $this->duena))
            ->assertSessionHas('error', 'La cuenta de la dueña de Explora RD no se puede borrar.');
        $this->assertModelExists($this->duena);

        $this->actingAs($this->otroAdmin)->patch(route('admin.usuarios.activo', $this->duena))
            ->assertSessionHas('error');
        $this->assertTrue($this->duena->fresh()->activo);
    }

    public function test_otro_administrador_no_puede_editarla(): void
    {
        $this->actingAs($this->otroAdmin)->get(route('admin.usuarios.edit', $this->duena))
            ->assertRedirect(route('admin.usuarios.index'));

        $this->actingAs($this->otroAdmin)->put(route('admin.usuarios.update', $this->duena), [
            'rol' => 'turista', 'nombre' => 'Hackeada', 'correo' => 'otro@correo.test',
        ])->assertRedirect(route('admin.usuarios.index'));

        $this->duena->refresh();
        $this->assertSame('administrador', $this->duena->rol);
        $this->assertSame('admin@explorard.test', $this->duena->correo);
        $this->assertNotSame('Hackeada', $this->duena->nombre);
    }

    public function test_la_duena_edita_su_nombre_pero_no_su_rol_ni_su_correo(): void
    {
        $this->actingAs($this->duena)->put(route('admin.usuarios.update', $this->duena), [
            'rol' => 'administrador', 'nombre' => 'Ana Esther', 'correo' => 'admin@explorard.test',
        ])->assertSessionHas('exito');
        $this->assertSame('Ana Esther', $this->duena->fresh()->nombre);

        $this->actingAs($this->duena)->put(route('admin.usuarios.update', $this->duena), [
            'rol' => 'administrador', 'nombre' => 'Ana Esther', 'correo' => 'nuevo@correo.test',
        ])->assertSessionHas('error');
        $this->assertSame('admin@explorard.test', $this->duena->fresh()->correo);
    }

    public function test_el_candado_del_modelo_impide_borrarla_o_quitarle_el_rol(): void
    {
        $this->assertFalse($this->duena->delete());
        $this->assertModelExists($this->duena);

        $this->assertFalse($this->duena->fresh()->update(['rol' => 'turista']));
        $this->assertFalse($this->duena->fresh()->update(['activo' => false]));
        $this->assertSame('administrador', $this->duena->fresh()->rol);
        $this->assertTrue($this->duena->fresh()->activo);
    }

    public function test_los_demas_usuarios_se_siguen_administrando_normal(): void
    {
        $this->actingAs($this->duena)->patch(route('admin.usuarios.activo', $this->otroAdmin))->assertSessionHas('exito');
        $this->assertFalse($this->otroAdmin->fresh()->activo);

        $this->actingAs($this->duena)->delete(route('admin.usuarios.destroy', $this->otroAdmin))->assertSessionHas('exito');
        $this->assertModelMissing($this->otroAdmin);
    }

    public function test_la_lista_muestra_la_etiqueta_de_duena_sin_boton_de_borrar(): void
    {
        $this->actingAs($this->otroAdmin)->get(route('admin.usuarios.index'))
            ->assertSee('👑 Dueña')
            ->assertDontSee(route('admin.usuarios.destroy', $this->duena), false)
            ->assertDontSee(route('admin.usuarios.edit', $this->duena), false);
    }
}
