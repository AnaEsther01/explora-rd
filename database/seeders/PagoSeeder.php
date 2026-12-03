<?php

namespace Database\Seeders;

use App\Models\Pago;
use App\Models\Plan;
use App\Models\Usuario;
use Illuminate\Database\Seeder;

/**
 * Pagos de prueba de las agencias (los planes y sus precios los crea la migración).
 * - Brisa Tropical Tours pagó el plan anual hace 2 meses (aprobado).
 * - Aventuras Jarabacoa está en su prueba gratis, le quedan 5 días
 *   y ya envió el pago del plan mensual (esperando revisión del administrador).
 */
class PagoSeeder extends Seeder
{
    public function run(): void
    {
        $mensual = Plan::where('clave', 'mensual')->firstOrFail();
        $anual = Plan::where('clave', 'anual')->firstOrFail();

        $brisa = Usuario::where('correo', 'info@brisatropical.test')->firstOrFail();
        $desde = today()->subMonths(2);
        $hasta = $desde->copy()->addMonthsNoOverflow(12)->subDay();
        $pago = Pago::create([
            'agencia_id' => $brisa->id,
            'plan_id' => $anual->id,
            'monto' => $anual->precio,
            'meses' => $anual->meses,
            'referencia' => '2026-000123',
            'estado' => 'aprobado',
            'nota' => '¡Gracias por elegir Explora RD!',
            'vigente_desde' => $desde,
            'vigente_hasta' => $hasta,
        ]);
        $pago->forceFill(['created_at' => $desde, 'updated_at' => $desde])->save();
        $brisa->update(['plan_vence' => $hasta]);

        $aventuras = Usuario::where('correo', 'contacto@aventurasjarabacoa.test')->firstOrFail();
        $aventuras->update(['plan_vence' => today()->addDays(4)]);
        Pago::create([
            'agencia_id' => $aventuras->id,
            'plan_id' => $mensual->id,
            'monto' => $mensual->precio,
            'meses' => $mensual->meses,
            'referencia' => '2026-000456',
            'estado' => 'pendiente',
        ]);
    }
}
