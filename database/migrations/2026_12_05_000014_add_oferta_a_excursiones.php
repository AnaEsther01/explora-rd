<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ofertas: la agencia pone un descuento (%) a su excursión y, si quiere, hasta qué día vale.
     * - descuento: de 1 a 90 (NULL = sin oferta).
     * - oferta_hasta: último día de la oferta (NULL = sin fecha de fin).
     * El precio guardado no cambia: el descuento se calcula al mostrarlo.
     *
     * Además, cada reserva guarda el precio por persona del día en que se hizo
     * (con el descuento, si había oferta), así su total no cambia cuando la oferta termina.
     * Las reservas viejas quedan en NULL y usan el precio de la excursión.
     */
    public function up(): void
    {
        Schema::table('excursiones', function (Blueprint $table) {
            $table->unsignedTinyInteger('descuento')->nullable()->after('precio');
            $table->date('oferta_hasta')->nullable()->after('descuento');
        });

        Schema::table('reservas', function (Blueprint $table) {
            $table->decimal('precio_persona', 10, 2)->nullable()->after('cantidad_personas');
        });
    }

    public function down(): void
    {
        Schema::table('reservas', function (Blueprint $table) {
            $table->dropColumn('precio_persona');
        });
        Schema::table('excursiones', function (Blueprint $table) {
            $table->dropColumn(['descuento', 'oferta_hasta']);
        });
    }
};
