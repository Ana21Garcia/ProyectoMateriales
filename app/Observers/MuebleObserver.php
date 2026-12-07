<?php

namespace App\Observers;

use App\Models\Mueble;
use App\Repositories\InventarioRepository;

/**
 * Mantiene el inventario al día cada vez que se guarda o elimina un mueble.
 */
class MuebleObserver
{
    public function __construct(private InventarioRepository $inventario) {}

    public function saved(Mueble $mueble): void
    {
        $this->inventario->sincronizar($mueble);
    }

    public function deleting(Mueble $mueble): void
    {
        $this->inventario->quitar($mueble->Id_Mueble);
    }
}
