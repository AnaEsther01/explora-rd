<?php

namespace App\Http\Controllers\Agencia;

use App\Http\Controllers\Controller;
use App\Models\Pago;
use App\Models\Plan;
use Illuminate\Http\Request;

/**
 * «Mi plan» del panel de la agencia: cuánto le queda a su plan, los precios,
 * la cuenta del banco para transferir y el formulario para enviar el comprobante.
 */
class PlanAgenciaController extends Controller
{
    public function index(Request $request)
    {
        $agencia = $request->user();

        return view('agencia.plan', [
            'agencia' => $agencia,
            'planes' => Plan::orderBy('meses')->get(),
            'pagos' => $agencia->pagos()->with('plan')->latest()->get(),
            'pendiente' => $agencia->pagos()->where('estado', 'pendiente')->exists(),
            'banco' => config('explora.banco'),
        ]);
    }

    /** La agencia avisa que ya transfirió: elige el plan y sube el comprobante. */
    public function store(Request $request)
    {
        $agencia = $request->user();

        // Un pago a la vez: el administrador revisa el que está pendiente antes de recibir otro
        if ($agencia->pagos()->where('estado', 'pendiente')->exists()) {
            return back()->with('error', 'Ya tienes un pago esperando revisión. Te avisaremos cuando el administrador lo revise.');
        }

        $datos = $request->validate([
            'plan_id' => ['required', 'exists:planes,id'],
            'referencia' => ['nullable', 'string', 'max:60'],
            'comprobante' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
        ], [
            'comprobante.required' => 'Sube la foto o el PDF del comprobante de la transferencia.',
            'comprobante.mimes' => 'El comprobante debe ser una foto (JPG, PNG o WEBP) o un PDF.',
            'comprobante.max' => 'El comprobante no puede pesar más de 4 MB.',
        ]);

        $plan = Plan::findOrFail($datos['plan_id']);

        // El comprobante se guarda en una carpeta PRIVADA: solo el administrador lo puede ver
        $ruta = $request->file('comprobante')->store('comprobantes', config('explora.disco_privado'));

        Pago::create([
            'agencia_id' => $agencia->id,
            'plan_id' => $plan->id,
            'monto' => $plan->precio,   // se guarda el precio de hoy, por si después cambia
            'meses' => $plan->meses,
            'referencia' => $datos['referencia'] ?? null,
            'comprobante' => $ruta,
            'estado' => 'pendiente',
        ]);

        return redirect()->route('agencia.plan')
            ->with('exito', '¡Recibimos tu pago del '.$plan->nombre.'! El administrador lo revisará pronto y tu plan se extenderá.');
    }
}
