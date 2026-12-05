<?php

namespace App\Http\Controllers;

use App\Models\Excursion;
use App\Models\Reserva;
use App\Notifications\NuevaReservaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Reservas del turista: solicitar una reserva y cancelarla.
 * (Diagrama de flujo del Paso 5: «Llena y envía la solicitud de reserva»)
 */
class ReservaController extends Controller
{
    /** El turista envía la solicitud desde la ficha de la excursión. */
    public function store(Request $request, Excursion $excursion)
    {
        abort_unless($excursion->esPublica(), 404);

        $datos = $request->validate([
            'fecha' => ['required', 'date', 'after:today', 'before:+1 year'],
            'cantidad_personas' => ['required', 'integer', 'min:1', 'max:50'],
            'comentario' => ['nullable', 'string', 'max:500'],
        ], [
            'fecha.after' => __('Elige una fecha a partir de mañana.'),
            'fecha.before' => __('Solo se puede reservar hasta un año antes.'),
        ]);

        $turista = $request->user();

        // No dejar dos solicitudes activas de la misma excursión para la misma fecha
        $repetida = $turista->reservas()
            ->where('excursion_id', $excursion->id)
            ->whereDate('fecha', $datos['fecha'])
            ->where('estado', '!=', 'cancelada')
            ->exists();

        if ($repetida) {
            return back()->withInput()->with('error', __('Ya tienes una reserva de esta excursión para esa fecha. Revísala en «Mi cuenta».'));
        }

        // Cupo por fecha: se revisa y se guarda dentro de una transacción con candado,
        // para que dos turistas que reservan al mismo tiempo no pasen del cupo.
        $reserva = DB::transaction(function () use ($excursion, $turista, $datos) {
            $excursion = Excursion::whereKey($excursion->id)->lockForUpdate()->first();
            $libres = $excursion->cuposLibres($datos['fecha']);

            if ($libres !== null && $datos['cantidad_personas'] > $libres) {
                return null;
            }

            return $turista->reservas()->create([
                'excursion_id' => $excursion->id,
                'fecha' => $datos['fecha'],
                'cantidad_personas' => $datos['cantidad_personas'],
                'precio_persona' => $excursion->precioFinal(), // precio de hoy (con oferta, si hay)
                'comentario' => $datos['comentario'] ?? null,
                'estado' => 'pendiente',
            ]);
        });

        if (! $reserva) {
            $libres = $excursion->cuposLibres($datos['fecha']);

            return back()->withInput()->withErrors(['cantidad_personas' => $libres === 0
                ? __('Esa fecha ya está llena. Elige otra fecha o escríbele a la agencia por WhatsApp.')
                : trans_choice('Solo queda :count cupo para esa fecha.|Solo quedan :count cupos para esa fecha.', $libres)]);
        }

        // Aviso por correo a la agencia. Si el correo falla, la reserva igual queda guardada
        // y el error se anota en storage/logs/laravel.log.
        try {
            $excursion->agencia->notify(new NuevaReservaNotification($reserva));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('turista.panel')
            ->with('exito', __('¡Listo! Tu solicitud para «:titulo» fue enviada. La agencia te confirmará pronto.', ['titulo' => $excursion->titulo]));
    }

    /**
     * /excursiones/{slug}/cupos?fecha=2026-12-20 — cuántos cupos quedan para esa fecha.
     * Lo usa la ficha para avisar «Quedan 5 cupos» al elegir la fecha.
     */
    public function cupos(Request $request, Excursion $excursion)
    {
        abort_unless($excursion->esPublica(), 404);

        $fecha = $request->date('fecha');
        if (! $fecha) {
            return response()->json(['error' => true], 422);
        }

        return response()->json([
            'limite' => $excursion->cupo_diario,
            'libres' => $excursion->cuposLibres($fecha->format('Y-m-d')),
        ]);
    }

    /** El turista cancela su propia reserva (si la fecha todavía no llega). */
    public function cancelar(Request $request, Reserva $reserva)
    {
        abort_unless((int) $reserva->usuario_id === (int) $request->user()->id, 403, 'Esta reserva no es tuya.');

        if (! $reserva->puedeCancelarla()) {
            return back()->with('error', __('Esta reserva ya no se puede cancelar.'));
        }

        $reserva->update(['estado' => 'cancelada']);

        return back()->with('exito', __('Cancelaste tu reserva de «:titulo».', ['titulo' => $reserva->excursion->titulo]));
    }
}
