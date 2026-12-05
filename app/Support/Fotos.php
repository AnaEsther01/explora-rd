<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Ayuda para guardar y borrar las fotos que suben las agencias.
 *
 * En la base de datos guardamos la ruta empezando por «storage/...»,
 * igual que las fotos de ejemplo empiezan por «img/...».
 *
 * - En la computadora y en InfinityFree (disco «public»): las fotos se guardan en
 *   storage/app/public (o public/storage) y el servidor las muestra directamente.
 * - En Vercel (disco «supabase»): se guardan en Supabase Storage y la ruta /storage/...
 *   de Laravel manda al navegador a su dirección en Supabase (ver routes/web.php).
 *
 * El disco se elige en config/explora.php → disco_fotos.
 */
class Fotos
{
    public static function disco(): string
    {
        return config('explora.disco_fotos', 'public');
    }

    /** ¿Las fotos subidas están afuera del servidor (Supabase)? */
    public static function enLaNube(): bool
    {
        return static::disco() !== 'public';
    }

    /** Guarda una foto subida y devuelve su ruta (ej.: storage/excursiones/abc.jpg). */
    public static function guardar(UploadedFile $archivo, string $carpeta): string
    {
        $nombre = Str::random(20).'.'.$archivo->extension();

        return 'storage/'.$archivo->storeAs($carpeta, $nombre, ['disk' => static::disco(), 'visibility' => 'public']);
    }

    /** Borra una foto subida. Las fotos de ejemplo (img/...) nunca se borran. */
    public static function borrar(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'storage/')) {
            Storage::disk(static::disco())->delete(substr($ruta, strlen('storage/')));
        }
    }

    /**
     * ¿Existe esta foto? Las de ejemplo (img/...) se buscan en public/.
     * Las subidas a Supabase se dan por existentes (preguntarle a Supabase por cada foto haría lenta la página).
     */
    public static function existe(?string $ruta): bool
    {
        if (! $ruta) {
            return false;
        }
        if (static::enLaNube() && str_starts_with($ruta, 'storage/')) {
            return true;
        }

        return file_exists(public_path($ruta));
    }

    /** Dirección en Supabase de una foto subida (para la ruta /storage/...). */
    public static function urlEnLaNube(string $rutaDentroDelDisco): string
    {
        return Storage::disk(static::disco())->url($rutaDentroDelDisco);
    }
}
