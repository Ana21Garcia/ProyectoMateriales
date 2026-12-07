<?php

namespace App\Repositories;

use App\Enums\Estatus;
use App\Models\Area;
use App\Models\Movimiento;
use App\Models\Resguardo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Fluent;

/**
 * Áreas del instituto (tabla area): Nombre_Area, Descripcion_Area, Estatus e
 * Id_Edificio. La planta se toma del edificio al que pertenece el área.
 */
class AreaRepository
{
    public function __construct(private CatalogoRepository $catalogo) {}

    /**
     * Áreas de la página actual con su número de muebles.
     *
     * @return LengthAwarePaginator<int, Fluent>
     */
    public function all(?Estatus $estatus = null, ?string $buscar = null): LengthAwarePaginator
    {
        return Area::query()
            ->with('edificio')
            ->withCount('muebles')
            ->when($estatus, fn ($consulta) => $consulta->where('Estatus', $estatus->value))
            ->when($buscar, function ($consulta, string $buscar) {
                $consulta->where(function ($condicion) use ($buscar) {
                    $condicion->where('Nombre_Area', 'like', "%{$buscar}%")
                        ->orWhere('Descripcion_Area', 'like', "%{$buscar}%")
                        ->orWhereHas('edificio', fn ($edificio) => $edificio
                            ->where('Nombre_Edificio', 'like', "%{$buscar}%")
                            ->orWhere('Planta', 'like', "%{$buscar}%"));
                });
            })
            ->orderBy('Nombre_Area')
            ->paginate(config('app.por_pagina'))
            ->withQueryString()
            ->through(fn (Area $area) => $this->hydrate($area));
    }

    public function findOrFail(int $id): Fluent
    {
        return $this->hydrate(Area::query()->with('edificio')->withCount('muebles')->findOrFail($id));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Fluent
    {
        $area = Area::query()->create($this->normalizar($data));

        return $this->findOrFail($area->Id_Area);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Fluent
    {
        Area::query()->findOrFail($id)->update($this->normalizar($data));

        return $this->findOrFail($id);
    }

    /**
     * Un área con muebles, resguardos o movimientos forma parte del historial
     * y no se elimina; en su lugar se marca como Inactiva.
     */
    public function estaEnUso(int $id): bool
    {
        return Area::query()->whereKey($id)->whereHas('muebles')->exists()
            || Resguardo::query()->where('Id_Ubi', $id)->exists()
            || Movimiento::query()->where('Id_Area_Origen', $id)->orWhere('Id_Area_Destino', $id)->exists();
    }

    public function delete(int $id): void
    {
        Area::query()->findOrFail($id)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizar(array $data): array
    {
        return [
            'Nombre_Area' => trim($data['nombre_area']),
            'Descripcion_Area' => filled($data['descripcion_area'] ?? null) ? trim($data['descripcion_area']) : null,
            'Estatus' => $data['estatus'],
            'Id_Edificio' => (int) $data['id_edificio'],
        ];
    }

    private function hydrate(Area $area): Fluent
    {
        return new Fluent([
            ...$this->catalogo->areaFluent($area)->toArray(),
            'estatus' => Estatus::tryFrom((string) $area->Estatus) ?? Estatus::Activo,
            'muebles_count' => $area->muebles_count ?? 0,
        ]);
    }
}
