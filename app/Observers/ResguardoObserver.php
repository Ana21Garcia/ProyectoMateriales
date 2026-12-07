<?php

namespace App\Observers;

use App\Models\Mueble;
use App\Models\Resguardo;
use App\Repositories\InventarioRepository;

/**
 * Actualiza el inventario del mueble cuando su resguardo se crea, cambia o elimina.
 */
class ResguardoObserver
{
    public function __construct(private InventarioRepository $inventario) {}

    public function saved(Resguardo $resguardo): void
    {
        $this->sincronizarMuebles([$resguardo->Id_Mueble, $resguardo->getOriginal('Id_Mueble')]);
    }

    public function deleted(Resguardo $resguardo): void
    {
        $this->sincronizarMuebles([$resguardo->Id_Mueble]);
    }

    /**
     * Si el resguardo cambió de mueble, se actualizan el anterior y el nuevo.
     *
     * @param  list<int|null>  $ids
     */
    private function sincronizarMuebles(array $ids): void
    {
        Mueble::query()
            ->whereKey(array_unique(array_filter($ids)))
            ->get()
            ->each(fn (Mueble $mueble) => $this->inventario->sincronizar($mueble));
    }
}
