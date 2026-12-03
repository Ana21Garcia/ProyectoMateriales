<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Area extends Model
{
    protected $table = 'area';
protected $primaryKey = 'Id_Area';
public $timestamps = false;

public function muebles() {
    return $this->hasMany(Mueble::class, 'Id_Area', 'Id_Area');
}
}
