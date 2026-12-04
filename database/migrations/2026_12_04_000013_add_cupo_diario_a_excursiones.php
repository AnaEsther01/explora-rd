<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cupo por fecha: cuántas personas como máximo caben en una excursión cada día.
     * Vacío (NULL) = sin límite, como funcionaba antes.
     * Al reservar se suman las personas de las reservas pendientes y confirmadas de esa fecha.
     */
    public function up(): void
    {
        Schema::table('excursiones', function (Blueprint $table) {
            $table->unsignedSmallInteger('cupo_diario')->nullable()->after('ubicacion');
        });
    }

    public function down(): void
    {
        Schema::table('excursiones', function (Blueprint $table) {
            $table->dropColumn('cupo_diario');
        });
    }
};
