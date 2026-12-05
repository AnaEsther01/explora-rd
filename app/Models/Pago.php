<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un pago que envía una agencia por su plan (transferencia bancaria + comprobante).
 * El administrador lo aprueba (y se extiende el plan) o lo rechaza.
 * Tabla: pagos
 */
#[Fillable([
    'agencia_id', 'plan_id', 'monto', 'meses', 'referencia', 'comprobante',
    'estado', 'nota', 'vigente_desde', 'vigente_hasta',
])]
class Pago extends Model
{
    public const ESTADOS = ['pendiente', 'aprobado', 'rechazado'];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'meses' => 'integer',
            'vigente_desde' => 'date',
            'vigente_hasta' => 'date',
        ];
    }

    /**
     * El administrador aprueba el pago: el plan de la agencia se alarga.
     * Si todavía le quedan días, los meses nuevos empiezan cuando termina su plan actual;
     * si ya venció, empiezan hoy.
     */
    public function aprobar(?string $nota = null): void
    {
        $agencia = $this->agencia;
        $hoy = Carbon::today();
        $desde = $agencia->plan_vence && $agencia->plan_vence->gte($hoy)
            ? $agencia->plan_vence->copy()->addDay()
            : $hoy;
        $hasta = $desde->copy()->addMonthsNoOverflow($this->meses)->subDay();

        $this->update([
            'estado' => 'aprobado',
            'nota' => $nota,
            'vigente_desde' => $desde,
            'vigente_hasta' => $hasta,
        ]);
        $agencia->update(['plan_vence' => $hasta]);
    }

    /** ¿Tiene un comprobante guardado que exista de verdad? */
    public function tieneComprobante(): bool
    {
        return $this->comprobante && \Illuminate\Support\Facades\Storage::disk(config('explora.disco_privado'))->exists($this->comprobante);
    }

    /** La agencia que envió el pago. */
    public function agencia(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'agencia_id');
    }

    /** El plan que pagó. */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
