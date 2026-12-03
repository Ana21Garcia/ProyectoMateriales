<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rol extends Model
{
    protected $table = 'rol';
    protected $primaryKey = 'Id_Rol';
    public $timestamps = false;

    protected $fillable = [
        'Nombre_Rol',
        'Estado_Rol',
        'Id_Usuario',
    ];

    // Relación inversa
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }
}