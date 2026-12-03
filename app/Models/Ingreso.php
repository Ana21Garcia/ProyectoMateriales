<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingreso extends Model
{
    // Le decimos el nombre exacto de la tabla en tu BD
    protected $table = 'ingreso'; 
    
    // Laravel asume que la llave primaria es 'id', pero usualmente 
    // en estos proyectos se usa 'Id_Ingreso' o 'id_ingreso'. 
    // Si tu tabla tiene otra, cámbialo aquí:
    protected $primaryKey = 'Id_Ingreso'; 
    
    // Desactivamos los timestamps si tu tabla no tiene created_at y updated_at
    public $timestamps = false; 

    // Campos que se pueden llenar masivamente
    protected $fillable = [
        'Id_Usuario',
        'Id_Mueble',
        'Fech_Ingreso',
        'Cantidad',
        'Observaciones',
    ];

    // Relación con tu tabla 'usuario'
    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }

    // Relación con tu tabla 'mueble'
    public function mueble()
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }
}