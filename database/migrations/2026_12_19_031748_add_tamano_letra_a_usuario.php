<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tamaño de letra que eligió cada persona en «Ajustes de cuenta» (chica, mediana, grande o muy grande).
 *
 * No está en el diagrama de clases: se agrega para que la preferencia siga a la persona
 * en cualquier computadora donde inicie sesión. Vacía equivale a «mediana».
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('usuario', 'Tamano_Letra')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->string('Tamano_Letra', 20)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuario', 'Tamano_Letra')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->dropColumn('Tamano_Letra');
            });
        }
    }
};
