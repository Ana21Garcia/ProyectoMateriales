<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Folio_Reporte: folio único de cada reporte guardado (REP-AAAA-0001).
 * La base de datos impide que dos reportes tengan el mismo folio.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reporte_guardado', function (Blueprint $table) {
            $table->string('Folio_Reporte', 20)->nullable()->after('Id_Reporte');
        });

        // Folio para los reportes que ya estaban guardados (mismo formato que los nuevos).
        DB::table('reporte_guardado')->orderBy('Id_Reporte')->get()
            ->each(fn (object $reporte) => DB::table('reporte_guardado')
                ->where('Id_Reporte', $reporte->Id_Reporte)
                ->update(['Folio_Reporte' => sprintf('REP-%s-%04d', substr((string) $reporte->created_at, 0, 4) ?: date('Y'), $reporte->Id_Reporte)]));

        Schema::table('reporte_guardado', function (Blueprint $table) {
            $table->unique('Folio_Reporte', 'uq_reporte_guardado_folio');
        });
    }

    public function down(): void
    {
        Schema::table('reporte_guardado', function (Blueprint $table) {
            $table->dropUnique('uq_reporte_guardado_folio');
            $table->dropColumn('Folio_Reporte');
        });
    }
};
