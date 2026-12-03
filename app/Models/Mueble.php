<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mueble extends Model
{
    protected $table = 'mueble';
    protected $primaryKey = 'Id_Mueble';
    public $timestamps = false;

    // Asegúrate de que estos campos existan en tu tabla mueble
    protected $fillable = [
        'Codigo_Mueble',
        'Nombre_Mueble',
        'Marca_Mueble',
        'Categoria',
        'Id_Area',
        'Id_Usuario',
        'Estado_Mueble',
        'Descripcion',
    ];

    // Relación con Area (necesaria para la vista de inventario)
    public function area()
    {
        return $this->belongsTo(Area::class, 'Id_Area', 'Id_Area');
    }

    // Relación con Usuario (esta es la que causaba el error)
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }
}