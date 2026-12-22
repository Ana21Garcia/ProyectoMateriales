<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fecha y hora en que la persona aceptó los Términos y condiciones y el Aviso de privacidad.
 *
 * No está en el diagrama de clases: se agrega como constancia de la aceptación, que se
 * pide una sola vez al crear la cuenta. Vacía en cuentas creadas antes de este cambio
 * o por un administrador.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('usuario', 'Terminos_Aceptados')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->dateTime('Terminos_Aceptados')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('usuario', 'Terminos_Aceptados')) {
            Schema::table('usuario', function (Blueprint $table) {
                $table->dropColumn('Terminos_Aceptados');
            });
        }
    }
};
