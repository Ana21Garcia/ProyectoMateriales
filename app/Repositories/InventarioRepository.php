<?php

namespace App\Repositories;

use App\Enums\EstadoInventario;
use App\Enums\EstadoMueble;
use App\Enums\EstadoResguardo;
use App\Models\Inventario;
use App\Models\Mueble;
use App\Models\Resguardo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Inventario (tabla inventario): solo se consulta desde la interfaz.
 *
 * Cada registro refleja un mueble. Se crea y actualiza solo cuando cambia el
 * mueble o alguno de sus resguardos (ver MuebleObserver y ResguardoObserver):
 * el estado se calcula y las piezas se capturan en el formulario del mueble.
 */
class InventarioRepository
{
    /**
     * @return LengthAwarePaginator<int, Inventario>
     */
    public function paginar(?EstadoInventario $estado = null, ?string $buscar = null): LengthAwarePaginator
    {
        $consulta = Inventario::query()
            ->with([
                'mueble.area.edificio',
                'mueble.usuario',
                'mueble.resguardos' => fn (HasMany $resguardos) => $resguardos
                    ->where('Estado_Resguardo', EstadoResguardo::Activo->value)
                    ->with('usuario'),
            ])
            ->when($estado, fn (Builder $consulta) => $consulta->where('Estado_Inven', $estado->value));

        CatalogoRepository::buscarPorPalabras($consulta, $buscar, fn (Builder $condicion, string $patron) => $condicion
            ->where('Folio_Inven', 'like', $patron)
            ->orWhereHas('mueble', fn (Builder $mueble) => $mueble
                ->where('Nombre_Mueble', 'like', $patron)
                ->orWhere('Codigo_Mueble', 'like', $patron)
                ->orWhere('Categoria', 'like', $patron)
                ->orWhere('Marca_Mueble', 'like', $patron)
                ->orWhereHas('area', fn (Builder $area) => $area->where('Nombre_Area', 'like', $patron))));

        return $consulta
            ->orderByDesc('Id_Inven')
            ->paginate(config('app.por_pagina'))
            ->withQueryString();
    }

    /**
     * Pone el inventario del mueble al día con sus datos y resguardos.
     *
     * Un mueble en revisión (ingreso pendiente) aún no forma parte del inventario, y
     * uno dado de baja que nunca estuvo en él no se agrega.
     *
     * @param  int|null  $piezas  Piezas capturadas en el formulario; si es null se conservan las actuales.
     */
    public function sincronizar(Mueble $mueble, ?int $piezas = null): ?Inventario
    {
        $registro = Inventario::query()->where('Id_Mueble', $mueble->Id_Mueble)->first();

        if ($mueble->Estado_Mueble === EstadoMueble::EnRevision->value) {
            $registro?->delete();

            return null;
        }

        if (! $registro && $mueble->Estado_Mueble === EstadoMueble::Baja->value) {
            return null;
        }

        $cantidad = $piezas ?? $registro?->Cantidad_Inven ?? 1;
        $tieneResguardoActivo = Resguardo::query()
            ->where('Id_Mueble', $mueble->Id_Mueble)
            ->where('Estado_Resguardo', EstadoResguardo::Activo->value)
            ->exists();

        $datos = [
            'Cantidad_Inven' => $cantidad,
            'Estado_Inven' => EstadoInventario::calcular($mueble->Estado_Mueble, $tieneResguardoActivo, $cantidad),
        ];

        if ($registro) {
            $registro->update($datos);

            return $registro;
        }

        $registro = Inventario::query()->create([...$datos, 'Folio_Inven' => 'INV-PENDIENTE', 'Id_Mueble' => $mueble->Id_Mueble]);
        $registro->update(['Folio_Inven' => Inventario::formatearFolio($registro->Id_Inven)]);

        return $registro;
    }

    /**
     * Sincroniza todos los muebles (para llenar el inventario la primera vez).
     *
     * @return int Número de muebles revisados.
     */
    public function sincronizarTodo(): int
    {
        $total = 0;

        Mueble::query()->orderBy('Id_Mueble')->each(function (Mueble $mueble) use (&$total) {
            $this->sincronizar($mueble);
            $total++;
        });

        return $total;
    }

    /**
     * Quita del inventario el registro de un mueble eliminado.
     */
    public function quitar(int $idMueble): void
    {
        Inventario::query()->where('Id_Mueble', $idMueble)->delete();
    }
}
