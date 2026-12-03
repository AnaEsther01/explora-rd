<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un plan que pagan las agencias para publicar en Explora RD (mensual o anual).
 * Tabla: planes
 */
#[Fillable(['clave', 'nombre', 'meses', 'precio', 'descripcion'])]
class Plan extends Model
{
    /** Laravel diría «plans»; la tabla se llama «planes». */
    protected $table = 'planes';

    /** Días gratis que recibe una agencia nueva para probar. */
    public const DIAS_DE_PRUEBA = 30;

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'meses' => 'integer',
        ];
    }

    /** Cuánto sale cada mes (ej.: el anual de RD$15,000 sale a RD$1,250 al mes). */
    public function precioPorMes(): float
    {
        return round((float) $this->precio / max(1, $this->meses), 2);
    }

    /** Cuánto se ahorra comparado con pagar el plan mensual esos mismos meses. */
    public function ahorro(): float
    {
        $mensual = static::where('meses', 1)->value('precio');

        return $mensual ? max(0, round((float) $mensual * $this->meses - (float) $this->precio, 2)) : 0;
    }

    /** Un plan tiene muchos pagos (1:N). */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }
}
