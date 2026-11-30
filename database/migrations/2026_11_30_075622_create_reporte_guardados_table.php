<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Reportes armados y guardados por cada usuario para volver a generarlos
 * (no está en el diagrama original; sigue el mismo estilo de nombres).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reporte_guardado', function (Blueprint $table) {
            $table->integer('Id_Reporte', true);
            $table->string('Nombre_Reporte', 100);
            $table->string('Modulo', 30);
            $table->date('Fecha_Inicio')->nullable();
            $table->date('Fecha_Fin')->nullable();
            $table->json('Filtros')->nullable();
            $table->json('Columnas');
            $table->integer('Id_Usuario');
            $table->timestamps();

            $table->foreign('Id_Usuario', 'fk_reporte_guardado_usuario')
                ->references('Id_Usuario')->on('usuario')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reporte_guardado');
    }
};
