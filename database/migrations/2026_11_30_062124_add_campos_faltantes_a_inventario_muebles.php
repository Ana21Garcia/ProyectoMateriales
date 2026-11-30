<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas que el sistema necesita y que no vienen en inventario_muebles.sql.
 *
 * - movimientos: qué mueble se mueve y de qué área a qué área.
 * - mueble: el área donde se encuentra cada mueble.
 * - resguardo: la foto del mueble al resguardarlo.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('mueble', 'Id_Area')) {
            Schema::table('mueble', function (Blueprint $table) {
                $table->integer('Id_Area')->nullable();
                $table->foreign('Id_Area', 'fk_mueble_area')->references('Id_Area')->on('area')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasColumn('movimientos', 'Id_Mueble')) {
            Schema::table('movimientos', function (Blueprint $table) {
                $table->integer('Id_Mueble')->nullable();
                $table->integer('Id_Area_Origen')->nullable();
                $table->integer('Id_Area_Destino')->nullable();
                $table->foreign('Id_Mueble', 'fk_movimientos_mueble')->references('Id_Mueble')->on('mueble')->nullOnDelete()->cascadeOnUpdate();
                $table->foreign('Id_Area_Origen', 'fk_movimientos_area_origen')->references('Id_Area')->on('area')->nullOnDelete()->cascadeOnUpdate();
                $table->foreign('Id_Area_Destino', 'fk_movimientos_area_destino')->references('Id_Area')->on('area')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasColumn('resguardo', 'Foto_Resguardo')) {
            Schema::table('resguardo', function (Blueprint $table) {
                $table->string('Foto_Resguardo', 255)->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('resguardo', function (Blueprint $table) {
            $table->dropColumn('Foto_Resguardo');
        });

        Schema::table('movimientos', function (Blueprint $table) {
            $table->dropForeign('fk_movimientos_mueble');
            $table->dropForeign('fk_movimientos_area_origen');
            $table->dropForeign('fk_movimientos_area_destino');
            $table->dropColumn(['Id_Mueble', 'Id_Area_Origen', 'Id_Area_Destino']);
        });

        Schema::table('mueble', function (Blueprint $table) {
            $table->dropForeign('fk_mueble_area');
            $table->dropColumn('Id_Area');
        });
    }
};
