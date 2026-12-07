<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Facturas de compra de cada mueble (PDF o imagen, máximo 2 por mueble).
 *
 * El archivo se guarda en el disco privado del servidor; la tabla solo guarda
 * la ruta y los datos del archivo para no cargar la base con contenido binario.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factura_mueble', function (Blueprint $table) {
            $table->integer('Id_Factura', true);
            $table->integer('Id_Mueble');
            $table->string('Nombre_Original', 255);
            $table->string('Ruta_Factura', 255);
            $table->string('Tipo_Mime', 100);
            $table->unsignedInteger('Tamano_Bytes');
            $table->dateTime('Fecha_Subida');
            $table->foreign('Id_Mueble', 'fk_factura_mueble')->references('Id_Mueble')->on('mueble')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factura_mueble');
    }
};
