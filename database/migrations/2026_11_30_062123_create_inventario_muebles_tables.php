<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de la base inventario_muebles (respaldo inventario_muebles.sql).
 *
 * En XAMPP las tablas ya existen y se dejan intactas; solo se crean donde
 * faltan (por ejemplo, la base en memoria de las pruebas).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('usuario')) {
            Schema::create('usuario', function (Blueprint $table) {
                $table->integer('Id_Usuario', true);
                $table->string('Nombre_Usuario', 100);
                $table->string('Correo_Usuario', 120)->unique();
                $table->string('APaterno_Usuario', 80);
                $table->string('AMaterno_Responsable', 80)->nullable();
                $table->string('Contra_Usuario', 255);
                $table->string('Area_adscripcion', 120)->nullable();
                $table->string('Estatus', 30)->nullable()->default('Activo');
            });
        }

        if (! Schema::hasTable('edificio')) {
            Schema::create('edificio', function (Blueprint $table) {
                $table->integer('Id_Edificio', true);
                $table->string('Nombre_Edificio', 100);
                $table->string('Descripcion_Edificio', 255)->nullable();
                $table->string('Planta', 50)->nullable();
                $table->string('Estatus', 30)->nullable()->default('Activo');
            });
        }

        if (! Schema::hasTable('area')) {
            Schema::create('area', function (Blueprint $table) {
                $table->integer('Id_Area', true);
                $table->string('Nombre_Area', 100);
                $table->string('Descripcion_Area', 255)->nullable();
                $table->string('Estatus', 30)->nullable()->default('Activo');
                $table->integer('Id_Edificio')->nullable();
                $table->foreign('Id_Edificio', 'fk_area_edificio')->references('Id_Edificio')->on('edificio')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('mueble')) {
            Schema::create('mueble', function (Blueprint $table) {
                $table->integer('Id_Mueble', true);
                $table->string('Nombre_Mueble', 120);
                $table->string('Descripcion_Mueble', 255)->nullable();
                $table->string('Modelo_Mueble', 100)->nullable();
                $table->string('Codigo_Mueble', 60)->nullable()->unique();
                $table->string('Categoria', 80)->nullable();
                $table->date('FechReg_Mueble')->nullable();
                $table->string('Marca_Mueble', 80)->nullable();
                $table->string('Estado_Mueble', 40)->nullable();
                $table->string('Descri_ubicacion', 255)->nullable();
                $table->integer('Id_Usuario')->nullable();
                $table->foreign('Id_Usuario', 'fk_mueble_usuario')->references('Id_Usuario')->on('usuario')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('resguardo')) {
            Schema::create('resguardo', function (Blueprint $table) {
                $table->integer('Folio_Resguardo', true);
                $table->date('Fech_Resguardo');
                $table->string('Estado_Resguardo', 40)->nullable();
                $table->integer('Id_Mueble')->nullable();
                $table->integer('Id_Usuario')->nullable();
                $table->integer('Id_Ubi')->nullable();
                $table->foreign('Id_Mueble', 'fk_resguardo_mueble')->references('Id_Mueble')->on('mueble')->nullOnDelete()->cascadeOnUpdate();
                $table->foreign('Id_Usuario', 'fk_resguardo_usuario')->references('Id_Usuario')->on('usuario')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('movimientos')) {
            Schema::create('movimientos', function (Blueprint $table) {
                $table->integer('Id_mov', true);
                $table->dateTime('Fech_mov');
                $table->string('Tipo_mov', 60);
                $table->date('FechVal_mov')->nullable();
                $table->string('Estado_mov', 40)->nullable();
                $table->text('Observaciones_mov')->nullable();
            });
        }
    }

    /**
     * Las tablas pertenecen a la base original, así que no se eliminan al revertir.
     */
    public function down(): void
    {
        //
    }
};
