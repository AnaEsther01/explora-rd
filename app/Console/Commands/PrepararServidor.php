<?php

namespace App\Console\Commands;

use App\Models\Destino;
use Database\Seeders\ProduccionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Http;

/**
 * php artisan explora:preparar
 *
 * Lo corre el contenedor de Vercel cada vez que arranca (ver Dockerfile.vercel):
 *  1. Crea las tablas que falten (migraciones). Si no hay nada nuevo, termina rápido.
 *  2. Si la base de datos está vacía, carga los 12 destinos (ProduccionSeeder).
 *  3. Si las fotos van a Supabase, crea sus dos «cajones» (público y privado) si no existen.
 */
class PrepararServidor extends Command
{
    protected $signature = 'explora:preparar';

    protected $description = 'Prepara la base de datos y el almacenamiento del servidor (Vercel)';

    public function handle(): int
    {
        // Se cuentan las migraciones hechas antes y después: si no cambió nada, termina rápido
        $contar = fn () => Schema::hasTable('migrations') ? DB::table('migrations')->count() : 0;
        $antes = $contar();
        Artisan::call('migrate', ['--force' => true, '--no-interaction' => true]);
        if ($contar() === $antes) {
            $this->info('La base de datos ya estaba al día.');

            return self::SUCCESS;
        }
        $this->info('Migraciones aplicadas.');

        if (Destino::count() === 0) {
            $this->call('db:seed', ['--class' => ProduccionSeeder::class, '--force' => true]);
            $this->info('Se cargaron los 12 destinos.');
        }

        if (config('explora.disco_fotos') === 'supabase') {
            $this->crearCajon(config('filesystems.disks.supabase.bucket'), true);
            $this->crearCajon(config('filesystems.disks.supabase_privado.bucket'), false);
        }

        return self::SUCCESS;
    }

    /** Crea un «bucket» de Supabase Storage (si ya existe, Supabase responde con un error que se ignora). */
    private function crearCajon(string $nombre, bool $publico): void
    {
        $url = rtrim((string) env('SUPABASE_URL'), '/');
        $llave = (string) env('SUPABASE_SERVICE_ROLE_KEY');
        if ($url === '' || $llave === '') {
            $this->warn("No se pudo crear el cajón «{$nombre}»: faltan SUPABASE_URL o SUPABASE_SERVICE_ROLE_KEY.");

            return;
        }

        $respuesta = Http::withToken($llave)->withHeaders(['apikey' => $llave])->timeout(15)
            ->post($url.'/storage/v1/bucket', ['id' => $nombre, 'name' => $nombre, 'public' => $publico]);

        $this->info($respuesta->successful()
            ? "Cajón «{$nombre}» creado."
            : "Cajón «{$nombre}»: ya existía o no se pudo crear (código {$respuesta->status()}).");
    }
}
