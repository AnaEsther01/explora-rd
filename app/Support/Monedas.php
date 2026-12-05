<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Precios en pesos, dólares o euros.
 *
 * - Los precios se guardan y se cobran SIEMPRE en pesos dominicanos (RD$).
 * - El turista elige en el menú cómo quiere verlos (RD$, US$ o €); se recuerda en su sesión.
 * - Las tasas de cambio las escribe el administrador; se guardan en storage/app/private/tasas.json.
 *   Si ese archivo no existe, se usan las de config/explora.php.
 */
class Monedas
{
    public const PREDETERMINADA = 'DOP';

    private const ARCHIVO = 'tasas.json';

    /** Las monedas con su símbolo, nombre y tasa (cuántos pesos vale 1 unidad). */
    public static function todas(): array
    {
        $monedas = config('explora.monedas');
        foreach (static::tasasGuardadas() as $codigo => $tasa) {
            if (isset($monedas[$codigo]) && $codigo !== self::PREDETERMINADA) {
                $monedas[$codigo]['tasa'] = (float) $tasa;
            }
        }

        return $monedas;
    }

    /** La moneda que eligió el visitante (RD$ si no eligió ninguna). */
    public static function actual(): string
    {
        $codigo = session('moneda', self::PREDETERMINADA);

        return array_key_exists($codigo, config('explora.monedas')) ? $codigo : self::PREDETERMINADA;
    }

    public static function existe(string $codigo): bool
    {
        return array_key_exists($codigo, config('explora.monedas'));
    }

    /** Convierte un monto en pesos a otra moneda. */
    public static function convertir(float $pesos, ?string $codigo = null): float
    {
        $tasa = (float) (static::todas()[$codigo ?? static::actual()]['tasa'] ?? 1);

        return $tasa > 0 ? $pesos / $tasa : $pesos;
    }

    /** Un monto en pesos, escrito en la moneda elegida. Ej.: «US$ 94» o «RD$ 5,900». */
    public static function formatear(float $pesos, ?string $codigo = null): string
    {
        $codigo ??= static::actual();
        $simbolo = static::todas()[$codigo]['simbolo'] ?? 'RD$';

        return $simbolo.' '.number_format(round(static::convertir($pesos, $codigo)), 0, '.', ',');
    }

    /** El administrador guarda las tasas nuevas. */
    public static function guardarTasas(array $tasas): void
    {
        Storage::disk(config('explora.disco_privado'))->put(self::ARCHIVO, json_encode(
            array_map('floatval', $tasas) + ['actualizado' => now()->toDateTimeString()],
            JSON_PRETTY_PRINT
        ));
        app()->forgetInstance('explora.tasas');
    }

    /** Cuándo se cambiaron las tasas por última vez (null si nunca). */
    public static function actualizado(): ?string
    {
        return static::leer()['actualizado'] ?? null;
    }

    private static function tasasGuardadas(): array
    {
        return array_filter(static::leer(), fn ($v, $k) => $k !== 'actualizado' && is_numeric($v) && $v > 0, ARRAY_FILTER_USE_BOTH);
    }

    /** Lee el archivo de tasas una sola vez por visita (queda guardado en la aplicación). */
    private static function leer(): array
    {
        if (! app()->bound('explora.tasas')) {
            try {
                $disco = Storage::disk(config('explora.disco_privado'));
                $tasas = $disco->exists(self::ARCHIVO) ? (json_decode($disco->get(self::ARCHIVO), true) ?: []) : [];
            } catch (\Throwable $e) {
                // Si no se pueden leer (por ejemplo, Supabase no responde), se usan las tasas de config/explora.php
                report($e);
                $tasas = [];
            }
            app()->instance('explora.tasas', $tasas);
        }

        return app('explora.tasas');
    }
}
