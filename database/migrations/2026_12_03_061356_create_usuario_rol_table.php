<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('usuario_rol', function (Blueprint $table) {
            $table->id();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
       Schema::create('usuario_rol', function (Blueprint $table) {
    $table->unsignedBigInteger('Id_Usuario');
    $table->unsignedBigInteger('Id_Rol');
    
    $table->foreign('Id_Usuario')->references('Id_Usuario')->on('usuario')->onDelete('cascade');
    $table->foreign('Id_Rol')->references('Id_Rol')->on('rol')->onDelete('cascade');
    
    $table->primary(['Id_Usuario', 'Id_Rol']);
});
    }
};
