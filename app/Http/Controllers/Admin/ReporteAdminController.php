<?php

namespace App\Http\Controllers\Admin;

use App\Console\Commands\GenerarReporte;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * «Reporte» del panel del administrador: muestra el reporte de estadísticas
 * que crea Python (python/reporte.py) y permite generarlo de nuevo con un botón.
 *
 * Python lo escribe en storage/app/reportes/reporte.html. En Vercel cada visita puede
 * llegar a un contenedor distinto, así que además se copia al disco privado (Supabase)
 * y se lee desde ahí (config/explora.php → disco_privado).
 */
class ReporteAdminController extends Controller
{
    private const EN_EL_DISCO = 'reportes/reporte.html';

    private function archivo(): string
    {
        return GenerarReporte::carpeta().DIRECTORY_SEPARATOR.'reporte.html';
    }

    /** ¿El reporte se guarda afuera del servidor (Supabase)? */
    private function enLaNube(): bool
    {
        return config('explora.disco_privado') !== 'local';
    }

    public function index()
    {
        if ($this->enLaNube()) {
            $disco = Storage::disk(config('explora.disco_privado'));
            $existe = $disco->exists(self::EN_EL_DISCO);
            $fecha = $existe ? \Illuminate\Support\Carbon::createFromTimestamp($disco->lastModified(self::EN_EL_DISCO)) : null;
        } else {
            $existe = File::exists($this->archivo());
            $fecha = $existe ? \Illuminate\Support\Carbon::createFromTimestamp(File::lastModified($this->archivo())) : null;
        }
        $fecha = $fecha?->timezone(config('app.timezone'));

        return view('admin.reporte', compact('existe', 'fecha'));
    }

    /** Botón «Generar reporte»: ejecuta el mismo comando que «php artisan explora:reporte». */
    public function generar()
    {
        try {
            $codigo = Artisan::call('explora:reporte');
        } catch (\Throwable $e) {
            // Algunos hostings gratuitos no dejan ejecutar programas (como Python)
            report($e);

            return back()->with('error', 'Este servidor no permite ejecutar Python, así que el reporte no se puede crear aquí. Créalo en la computadora con «php artisan explora:reporte».');
        }

        if ($codigo !== 0) {
            report(new \RuntimeException('Falló explora:reporte: '.Artisan::output()));

            return back()->with('error', 'No se pudo crear el reporte. Revisa que Python y matplotlib estén instalados (ver python/LEEME.md).');
        }

        // En Vercel: se copia a Supabase para que cualquier contenedor lo pueda mostrar
        if ($this->enLaNube() && File::exists($this->archivo())) {
            Storage::disk(config('explora.disco_privado'))->put(self::EN_EL_DISCO, File::get($this->archivo()));
        }

        return back()->with('exito', 'Reporte actualizado con los datos de este momento.');
    }

    /** La página del reporte (se muestra dentro del panel y se puede abrir aparte para imprimir). */
    public function ver()
    {
        if ($this->enLaNube()) {
            $disco = Storage::disk(config('explora.disco_privado'));
            abort_unless($disco->exists(self::EN_EL_DISCO), 404);
            $html = $disco->get(self::EN_EL_DISCO);
        } else {
            abort_unless(File::exists($this->archivo()), 404);
            $html = File::get($this->archivo());
        }

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
