<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foto de perfil de cada usuario.
 *
 * Antes se guardaba en la sesión y se perdía al cerrarla. El archivo vive en el
 * disco privado; la columna solo guarda su ruta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('usuario', 'Foto_Usuario')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->string('Foto_Usuario', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuario', 'Foto_Usuario')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->dropColumn('Foto_Usuario');
            });
        }
    }
};
