<?php

namespace App\Console\Commands;

use App\Repositories\InventarioRepository;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('inventario:sincronizar')]
#[Description('Pone el inventario al día con los muebles y resguardos existentes (agrega los muebles que falten)')]
class SincronizarInventario extends Command
{
    public function handle(InventarioRepository $inventario): int
    {
        $total = $inventario->sincronizarTodo();

        $this->components->info("Inventario sincronizado: se revisaron {$total} muebles.");

        return self::SUCCESS;
    }
}
