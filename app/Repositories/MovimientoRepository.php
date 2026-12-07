<?php

namespace App\Repositories;

use App\Enums\EstadoMovimiento;
use App\Enums\TipoMovimiento;
use App\Models\Movimiento;
use App\Models\Mueble;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

/**
 * Movimientos de muebles entre áreas (tabla movimientos).
 *
 * Columnas del respaldo: Id_mov, Fech_mov, Tipo_mov, FechVal_mov, Estado_mov
 * y Observaciones_mov. Se agregaron Id_Mueble, Id_Area_Origen e
 * Id_Area_Destino para saber qué mueble se mueve y hacia dónde.
 */
class MovimientoRepository
{
    private const RELACIONES = ['mueble.area.edificio', 'mueble.usuario', 'areaOrigen.edificio', 'areaDestino.edificio'];

    public function __construct(private CatalogoRepository $catalogo) {}

    /**
     * Movimientos de la página actual; la búsqueda y los filtros se resuelven en la base.
     *
     * @return LengthAwarePaginator<int, Fluent>
     */
    public function all(?EstadoMovimiento $estado = null, ?string $buscar = null, ?TipoMovimiento $tipo = null): LengthAwarePaginator
    {
        $consulta = Movimiento::query()
            ->with(self::RELACIONES)
            ->when($estado, fn ($consulta) => $consulta->where('Estado_mov', $estado->value))
            ->when($tipo, fn ($consulta) => $consulta->where('Tipo_mov', $tipo->value));

        CatalogoRepository::buscarPorPalabras($consulta, $buscar, function (Builder $condicion, string $patron) {
            $tiposQueCoinciden = collect(TipoMovimiento::cases())
                ->filter(fn (TipoMovimiento $caso) => str_contains(mb_strtolower($caso->label()), mb_strtolower(trim($patron, '%'))))
                ->map->value
                ->all();

            $condicion->where('Observaciones_mov', 'like', $patron)
                ->orWhereIn('Tipo_mov', $tiposQueCoinciden)
                ->orWhereHas('mueble', fn (Builder $mueble) => $mueble
                    ->where('Nombre_Mueble', 'like', $patron)
                    ->orWhere('Codigo_Mueble', 'like', $patron)
                    ->orWhere('Categoria', 'like', $patron)
                    ->orWhere('Marca_Mueble', 'like', $patron))
                ->orWhereHas('areaOrigen', fn (Builder $area) => $area->where('Nombre_Area', 'like', $patron))
                ->orWhereHas('areaDestino', fn (Builder $area) => $area->where('Nombre_Area', 'like', $patron));
        });

        return $consulta
            ->orderByDesc('Fech_mov')
            ->orderByDesc('Id_mov')
            ->paginate(config('app.por_pagina'))
            ->withQueryString()
            ->through(fn (Movimiento $movimiento) => $this->hydrate($movimiento));
    }

    public function findOrFail(int $id): Fluent
    {
        return $this->hydrate(Movimiento::query()->with(self::RELACIONES)->findOrFail($id));
    }

    /**
     * Movimientos de un periodo (por fecha del movimiento) para el generador de reportes.
     *
     * @return Collection<int, Fluent>
     */
    public function delPeriodo(?string $desde, ?string $hasta, ?EstadoMovimiento $estado = null, ?TipoMovimiento $tipo = null): Collection
    {
        return Movimiento::query()
            ->with(self::RELACIONES)
            ->when($desde, fn ($consulta) => $consulta->whereDate('Fech_mov', '>=', $desde))
            ->when($hasta, fn ($consulta) => $consulta->whereDate('Fech_mov', '<=', $hasta))
            ->when($estado, fn ($consulta) => $consulta->where('Estado_mov', $estado->value))
            ->when($tipo, fn ($consulta) => $consulta->where('Tipo_mov', $tipo->value))
            ->orderBy('Fech_mov')
            ->orderBy('Id_mov')
            ->get()
            ->map(fn (Movimiento $movimiento) => $this->hydrate($movimiento));
    }

    /**
     * Movimientos elegidos para un reporte, en el orden del listado.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Fluent>
     */
    public function porIds(array $ids): Collection
    {
        return Movimiento::query()
            ->with(self::RELACIONES)
            ->whereKey($ids)
            ->orderByDesc('Fech_mov')
            ->orderByDesc('Id_mov')
            ->get()
            ->map(fn (Movimiento $movimiento) => $this->hydrate($movimiento));
    }

    /**
     * Indica si el mueble ya tiene otro movimiento en curso.
     */
    public function muebleTieneMovimientoEnCurso(int $idMueble, ?int $exceptoIdMov = null): bool
    {
        return Movimiento::query()
            ->where('Id_Mueble', $idMueble)
            ->where('Estado_mov', EstadoMovimiento::EnCurso->value)
            ->when($exceptoIdMov, fn ($consulta) => $consulta->whereKeyNot($exceptoIdMov))
            ->exists();
    }

    /**
     * Registra un movimiento nuevo. Siempre inicia "En curso" y toma como
     * origen el área actual del mueble.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Fluent
    {
        $movimiento = Movimiento::query()->create([
            ...$this->normalizar($data),
            'Estado_mov' => EstadoMovimiento::EnCurso->value,
            'FechVal_mov' => null,
        ]);

        return $this->findOrFail($movimiento->Id_mov);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Fluent
    {
        Movimiento::query()->findOrFail($id)->update($this->normalizar($data));

        return $this->findOrFail($id);
    }

    /**
     * Cierra un movimiento en curso y aplica el efecto sobre el mueble:
     * - Completada: un traslado lleva el mueble al área destino; un movimiento
     *   de tipo Baja deja el mueble dado de baja.
     * - Baja: el mueble queda marcado como dado de baja.
     * - Rechazada: el mueble no cambia.
     */
    public function cambiarEstado(int $id, EstadoMovimiento $estado, ?string $observaciones = null): Fluent
    {
        DB::transaction(function () use ($id, $estado, $observaciones) {
            $movimiento = Movimiento::query()->lockForUpdate()->findOrFail($id);

            $movimiento->Estado_mov = $estado;
            $movimiento->FechVal_mov = now()->toDateString();

            if (filled($observaciones)) {
                $movimiento->Observaciones_mov = trim(($movimiento->Observaciones_mov ?? '')."\n".$observaciones);
            }

            $movimiento->save();

            $esBaja = $estado === EstadoMovimiento::Baja
                || ($estado === EstadoMovimiento::Completada && $movimiento->Tipo_mov === TipoMovimiento::Baja);

            if ($esBaja) {
                $this->catalogo->cambiarEstadoMueble($movimiento->Id_Mueble, Mueble::ESTADO_BAJA);
            } elseif ($estado === EstadoMovimiento::Completada && $movimiento->Id_Area_Destino) {
                $this->catalogo->moverMueble($movimiento->Id_Mueble, $movimiento->Id_Area_Destino);
            }
        });

        return $this->findOrFail($id);
    }

    public function delete(int $id): void
    {
        Movimiento::query()->findOrFail($id)->delete();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizar(array $data): array
    {
        $tipo = TipoMovimiento::from($data['tipo_mov']);
        $mueble = Mueble::query()->findOrFail((int) $data['id_mueble']);

        return [
            'Id_Mueble' => $mueble->Id_Mueble,
            'Id_Area_Origen' => $mueble->Id_Area,
            'Id_Area_Destino' => $tipo->requiereAreaDestino() ? (int) $data['id_area_destino'] : null,
            'Tipo_mov' => $tipo->value,
            'Fech_mov' => $data['fech_mov'],
            'Observaciones_mov' => $data['observaciones_mov'] ?? null,
        ];
    }

    private function hydrate(Movimiento $movimiento): Fluent
    {
        return CatalogoRepository::aFluent($movimiento, [
            'fech_mov' => substr((string) $movimiento->Fech_mov, 0, 10),
            'fechval_mov' => $movimiento->FechVal_mov ? substr((string) $movimiento->FechVal_mov, 0, 10) : null,
            'tipo_mov' => $movimiento->Tipo_mov,
            'estado_mov' => $movimiento->Estado_mov,
            'mueble' => $movimiento->mueble ? $this->catalogo->muebleFluent($movimiento->mueble) : null,
            'area_origen' => $movimiento->areaOrigen ? $this->catalogo->areaFluent($movimiento->areaOrigen) : null,
            'area_destino' => $movimiento->areaDestino ? $this->catalogo->areaFluent($movimiento->areaDestino) : null,
        ]);
    }
}
