<?php

namespace App\Repositories;

use App\Enums\EstadoIngreso;
use App\Models\Ingreso;
use App\Models\Mueble;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Ingresos de muebles: registro, consulta y aprobación (tabla ingreso).
 */
class IngresoRepository
{
    public function __construct(private MuebleRepository $muebles) {}

    /**
     * @return LengthAwarePaginator<int, Ingreso>
     */
    public function paginar(?EstadoIngreso $estado = null, ?string $buscar = null): LengthAwarePaginator
    {
        $buscar = trim((string) $buscar);

        return Ingreso::query()
            ->with(['usuario', 'mueble'])
            ->when($estado, fn (Builder $consulta) => $consulta->where('Estatus', $estado))
            ->when($buscar !== '', fn (Builder $consulta) => $consulta->where(function (Builder $filtro) use ($buscar) {
                $filtro->where('Procedencia_Ingreso', 'like', "%{$buscar}%")
                    ->orWhere('Factura_Ingreso', 'like', "%{$buscar}%")
                    ->orWhereHas('mueble', fn (Builder $mueble) => $mueble
                        ->where('Nombre_Mueble', 'like', "%{$buscar}%")
                        ->orWhere('Codigo_Mueble', 'like', "%{$buscar}%"));
            }))
            ->latest('Fecha_Ingreso')
            ->latest('Id_Ingreso')
            ->paginate(config('app.por_pagina'))
            ->withQueryString();
    }

    public function findOrFail(int $id): Ingreso
    {
        return Ingreso::query()
            ->with(['usuario', 'mueble.area', 'mueble.facturas' => fn (HasMany $facturas) => $facturas->orderBy('Id_Factura')])
            ->findOrFail($id);
    }

    /**
     * Registra el mueble (en revisión), su ingreso pendiente de aprobación y los
     * archivos de la factura, que se guardan como facturas de compra del mueble.
     *
     * @param  array<string, mixed>  $datos
     * @param  array<int, UploadedFile>  $facturas
     */
    public function registrar(array $datos, array $facturas = []): Ingreso
    {
        $ingreso = DB::transaction(function () use ($datos) {
            $mueble = Mueble::query()->create([
                'Nombre_Mueble' => $datos['nombre_mueble'],
                'Codigo_Mueble' => $datos['codigo_mueble'],
                'Categoria' => $datos['categoria'],
                'Marca_Mueble' => $datos['marca_mueble'] ?? null,
                'Descripcion_Mueble' => $datos['descripcion_mueble'] ?? null,
                'FechReg_Mueble' => $datos['fecha_ingreso'],
                'Estado_Mueble' => Mueble::ESTADO_EN_REVISION,
                'Id_Area' => $datos['id_area'],
                'Id_Usuario' => $datos['id_usuario'],
            ]);

            return Ingreso::query()->create([
                'Fecha_Ingreso' => $datos['fecha_ingreso'],
                'Precio' => $datos['precio'] ?? 0,
                'Cantidad_Ingreso' => 1,
                'Procedencia_Ingreso' => $datos['procedencia_ingreso'] ?? null,
                'Factura_Ingreso' => $datos['factura_ingreso'] ?? null,
                'Estatus' => EstadoIngreso::Pendiente,
                'Id_Usuario' => $datos['id_usuario'],
                'Id_Mueble' => $mueble->Id_Mueble,
            ]);
        });

        $this->muebles->agregarFacturas($ingreso->mueble, $facturas);

        return $ingreso;
    }

    /**
     * Aprueba o rechaza un ingreso. Al aprobarlo, el mueble queda en buen estado
     * y entra solo al inventario (MuebleObserver).
     */
    public function cambiarEstado(Ingreso $ingreso, EstadoIngreso $estado): void
    {
        DB::transaction(function () use ($ingreso, $estado) {
            $ingreso->update(['Estatus' => $estado, 'FechaVal_Ingreso' => now()]);

            $ingreso->mueble?->update([
                'Estado_Mueble' => $estado === EstadoIngreso::Aprobado ? Mueble::ESTADO_BUENO : Mueble::ESTADO_BAJA,
            ]);
        });
    }
}
