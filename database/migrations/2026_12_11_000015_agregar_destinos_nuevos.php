<?php

use App\Models\Destino;
use Database\Seeders\DestinosNuevosSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Agrega los 8 destinos nuevos (Las Terrenas, Isla Saona, Bayahibe, Cabarete, Los Haitises,
     * Lago Enriquillo, Pico Duarte y Salto del Limón) a una página que YA tiene destinos,
     * por ejemplo la publicada en Vercel. No cambia ninguna tabla: solo agrega datos.
     *
     * Si la base está vacía (instalación nueva o pruebas) no hace nada: ahí los agregan
     * los seeders junto con los otros 12 destinos.
     */
    public function up(): void
    {
        if (Destino::count() === 0) {
            return;
        }

        (new DestinosNuevosSeeder)->run();
    }

    public function down(): void
    {
        $nombres = array_column(DestinosNuevosSeeder::DESTINOS, 'nombre');

        // Solo se borran si ninguna excursión los usa
        Destino::whereIn('nombre', $nombres)->whereDoesntHave('excursiones')->delete();
    }
};
