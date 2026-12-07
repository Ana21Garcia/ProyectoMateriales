<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabla inventario de la base inventario_muebles: existencias de cada mueble.
 *
 * En XAMPP ya existe y se deja intacta; solo se crea donde falta
 * (por ejemplo, la base en memoria de las pruebas).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('inventario')) {
            Schema::create('inventario', function (Blueprint $table) {
                $table->integer('Id_Inven', true);
                $table->string('Folio_Inven', 60);
                $table->integer('Cantidad_Inven')->default(0);
                $table->string('Estado_Inven', 40)->nullable();
                $table->integer('Id_Mueble')->nullable();
                $table->foreign('Id_Mueble', 'fk_inventario_mueble')->references('Id_Mueble')->on('mueble')->nullOnDelete()->cascadeOnUpdate();
            });
        }
    }

    /**
     * La tabla pertenece a la base original, así que no se elimina al revertir.
     */
    public function down(): void
    {
        //
    }
};
