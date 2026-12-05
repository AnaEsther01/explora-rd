<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Usuario;
use App\Support\Monedas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pagos y planes de las agencias:
 * el administrador revisa los comprobantes, aprueba o rechaza cada pago
 * y cambia los precios de los planes.
 */
class PagoAdminController extends Controller
{
    public function index(Request $request)
    {
        $estado = in_array($request->query('estado'), Pago::ESTADOS, true) ? $request->query('estado') : null;

        $pagos = Pago::with(['agencia', 'plan'])
            ->when($estado, fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("estado = 'pendiente' desc") // primero los que esperan revisión
            ->latest()
            ->paginate(10)
            ->withQueryString();

        // Cómo están las agencias: al día o con el plan vencido
        $agencias = Usuario::where('rol', 'agencia')->get();
        $resumen = [
            'al_dia' => $agencias->filter->planVigente()->count(),
            'vencidas' => $agencias->reject->planVigente()->count(),
            'ingresos_mes' => Pago::where('estado', 'aprobado')
                ->whereBetween('updated_at', [now()->startOfMonth(), now()->endOfMonth()])->sum('monto'),
        ];

        return view('admin.pagos.index', [
            'pagos' => $pagos,
            'estado' => $estado,
            'planes' => Plan::orderBy('meses')->get(),
            'resumen' => $resumen,
        ]);
    }

    /** Ver el comprobante (foto o PDF). Está en una carpeta privada: solo el administrador lo abre. */
    public function comprobante(Pago $pago)
    {
        abort_unless($pago->tieneComprobante(), 404);

        $disco = Storage::disk(config('explora.disco_privado'));

        return response($disco->get($pago->comprobante), 200, [
            'Content-Type' => $disco->mimeType($pago->comprobante) ?: 'application/octet-stream',
            'Content-Disposition' => 'inline; filename="comprobante-'.$pago->id.'.'.pathinfo($pago->comprobante, PATHINFO_EXTENSION).'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Aprobar: el plan de la agencia se alarga los meses que pagó. */
    public function aprobar(Request $request, Pago $pago)
    {
        if ($pago->estado !== 'pendiente') {
            return back()->with('error', 'El pago #'.$pago->id.' ya fue revisado.');
        }

        $datos = $request->validate(['nota' => ['nullable', 'string', 'max:255']]);
        $pago->aprobar($datos['nota'] ?? null);

        return back()->with('exito', 'Pago #'.$pago->id.' aprobado. '.$pago->agencia->nombreVisible()
            .' tiene su plan hasta el '.$pago->vigente_hasta->format('d/m/Y').'.');
    }

    /** Rechazar: hay que decirle a la agencia por qué (ej.: «No llegó la transferencia»). */
    public function rechazar(Request $request, Pago $pago)
    {
        if ($pago->estado !== 'pendiente') {
            return back()->with('error', 'El pago #'.$pago->id.' ya fue revisado.');
        }

        $datos = $request->validate(
            ['nota' => ['required', 'string', 'max:255']],
            ['nota.required' => 'Escribe por qué rechazas el pago: la agencia lo verá en «Mi plan».']
        );
        $pago->update(['estado' => 'rechazado', 'nota' => $datos['nota']]);

        return back()->with('exito', 'Pago #'.$pago->id.' rechazado.');
    }

    /** Tasas de cambio para mostrar los precios en dólares y euros a los turistas. */
    public function actualizarTasas(Request $request)
    {
        $datos = $request->validate([
            'USD' => ['required', 'numeric', 'min:1', 'max:10000'],
            'EUR' => ['required', 'numeric', 'min:1', 'max:10000'],
        ], [], ['USD' => 'tasa del dólar', 'EUR' => 'tasa del euro']);

        Monedas::guardarTasas($datos);

        return back()->with('exito', 'Tasas guardadas: 1 US$ = RD$ '.$datos['USD'].' · 1 € = RD$ '.$datos['EUR'].'.');
    }

    /** Cambiar el precio de un plan (los pagos ya enviados conservan su precio). */
    public function actualizarPlan(Request $request, Plan $plan)
    {
        $datos = $request->validate([
            'precio' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'descripcion' => ['nullable', 'string', 'max:255'],
        ]);

        $plan->update($datos);

        return back()->with('exito', 'Precio del '.$plan->nombre.' actualizado: RD$ '.number_format($plan->precio).'.');
    }
}
