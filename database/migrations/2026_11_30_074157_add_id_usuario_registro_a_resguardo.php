<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Id_Usuario_Registro: usuario que capturó el resguardo. Cada persona solo
 * ve los resguardos que ella registró. (Id_Usuario sigue siendo el responsable.)
 */
return new class extends Migration
{
    private const CORREO_DUENA_INICIAL = 'maria.lopez@itssmt.edu.mx';

    public function up(): void
    {
        if (! Schema::hasColumn('resguardo', 'Id_Usuario_Registro')) {
            Schema::table('resguardo', function (Blueprint $table) {
                $table->integer('Id_Usuario_Registro')->nullable();
                $table->foreign('Id_Usuario_Registro', 'fk_resguardo_usuario_registro')
                    ->references('Id_Usuario')->on('usuario')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        // Los resguardos que ya existían quedan a nombre de María López.
        $idDuena = DB::table('usuario')->where('Correo_Usuario', self::CORREO_DUENA_INICIAL)->value('Id_Usuario');

        if ($idDuena) {
            DB::table('resguardo')->whereNull('Id_Usuario_Registro')->update(['Id_Usuario_Registro' => $idDuena]);
        }
    }

    public function down(): void
    {
        Schema::table('resguardo', function (Blueprint $table) {
            $table->dropForeign('fk_resguardo_usuario_registro');
            $table->dropColumn('Id_Usuario_Registro');
        });
    }
};
