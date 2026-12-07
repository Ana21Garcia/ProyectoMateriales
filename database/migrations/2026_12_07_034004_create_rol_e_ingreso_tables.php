<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas rol e ingreso de la base inventario_muebles.
 *
 * En XAMPP ya existen y se dejan intactas; solo se crean donde faltan
 * (por ejemplo, la base en memoria de las pruebas).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('rol')) {
            Schema::create('rol', function (Blueprint $table) {
                $table->integer('Id_Rol', true);
                $table->string('Nombre_Rol', 80);
                $table->string('Estado_Rol', 30)->nullable()->default('Activo');
                $table->integer('Id_Usuario')->nullable();
                $table->foreign('Id_Usuario', 'fk_rol_usuario')->references('Id_Usuario')->on('usuario')->nullOnDelete()->cascadeOnUpdate();
            });
        }

        if (! Schema::hasTable('ingreso')) {
            Schema::create('ingreso', function (Blueprint $table) {
                $table->integer('Id_Ingreso', true);
                $table->date('Fecha_Ingreso');
                $table->decimal('Precio', 12, 2)->default(0);
                $table->integer('Cantidad_Ingreso')->default(1);
                $table->string('Procedencia_Ingreso', 120)->nullable();
                $table->date('FechaVal_Ingreso')->nullable();
                $table->string('Estatus', 30)->nullable();
                $table->string('Factura_Ingreso', 80)->nullable();
                $table->integer('Id_Usuario')->nullable();
                $table->integer('Id_Mueble')->nullable();
                $table->foreign('Id_Usuario', 'fk_ingreso_usuario')->references('Id_Usuario')->on('usuario')->nullOnDelete()->cascadeOnUpdate();
                $table->foreign('Id_Mueble', 'fk_ingreso_mueble')->references('Id_Mueble')->on('mueble')->nullOnDelete()->cascadeOnUpdate();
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
