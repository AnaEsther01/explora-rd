<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Suscripción de las agencias: lo que pagan por estar en Explora RD.
     *
     * - «planes»: los planes que se pueden comprar (mensual y anual) con su precio.
     *   El administrador cambia los precios desde su panel.
     * - «pagos»: cada pago que envía una agencia (transferencia + comprobante).
     *   El administrador lo aprueba o lo rechaza.
     * - «usuarios.plan_vence»: hasta qué día puede publicar la agencia.
     *   Las agencias nuevas tienen 30 días gratis para probar.
     */
    public function up(): void
    {
        Schema::create('planes', function (Blueprint $table) {
            $table->id();
            $table->string('clave', 20)->unique();      // mensual, anual
            $table->string('nombre', 60);
            $table->unsignedTinyInteger('meses');       // cuántos meses da el plan
            $table->decimal('precio', 10, 2);           // en pesos dominicanos (RD$)
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        // Los dos planes que pidió el proyecto: el anual sale como 10 meses (ahorra 2)
        DB::table('planes')->insert([
            ['clave' => 'mensual', 'nombre' => 'Plan mensual', 'meses' => 1, 'precio' => 1500,
                'descripcion' => 'Pagas mes por mes.', 'created_at' => now(), 'updated_at' => now()],
            ['clave' => 'anual', 'nombre' => 'Plan anual', 'meses' => 12, 'precio' => 15000,
                'descripcion' => 'Pagas 10 meses y te llevas 12: ahorras 2 meses.', 'created_at' => now(), 'updated_at' => now()],
        ]);

        Schema::create('pagos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agencia_id')->constrained('usuarios')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('planes')->restrictOnDelete();
            $table->decimal('monto', 10, 2);            // precio del plan el día que pagó
            $table->unsignedTinyInteger('meses');
            $table->string('referencia', 60)->nullable(); // número de la transferencia
            $table->string('comprobante')->nullable();    // foto o PDF del comprobante (privado)
            $table->enum('estado', ['pendiente', 'aprobado', 'rechazado'])->default('pendiente');
            $table->string('nota', 255)->nullable();      // mensaje del administrador (ej.: por qué se rechazó)
            $table->date('vigente_desde')->nullable();    // se llenan al aprobar
            $table->date('vigente_hasta')->nullable();
            $table->timestamps();
        });

        Schema::table('usuarios', function (Blueprint $table) {
            $table->date('plan_vence')->nullable()->after('activo');
        });

        // Las agencias que ya existían reciben sus 30 días de prueba desde hoy
        DB::table('usuarios')->where('rol', 'agencia')->update(['plan_vence' => now()->addDays(30)->toDateString()]);
    }

    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropColumn('plan_vence');
        });
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('planes');
    }
};
