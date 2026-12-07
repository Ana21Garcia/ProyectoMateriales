<?php

namespace App\Repositories;

use App\Enums\EstadoMueble;
use App\Enums\EstadoResguardo;
use App\Models\FacturaMueble;
use App\Models\Mueble;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Muebles (tabla mueble) y sus facturas de compra (tabla factura_mueble).
 *
 * Al guardar un mueble, su registro de inventario se actualiza solo (MuebleObserver);
 * aquí solo se fijan las piezas capturadas en el formulario.
 */
class MuebleRepository
{
    public function __construct(private InventarioRepository $inventario) {}

    /**
     * @return LengthAwarePaginator<int, Mueble>
     */
    public function paginar(?EstadoMueble $estado = null, ?string $buscar = null): LengthAwarePaginator
    {
        $consulta = Mueble::query()
            ->with(['area', 'usuario'])
            ->withCount('facturas')
            ->when($estado, fn (Builder $consulta) => $consulta->where('Estado_Mueble', $estado->value));

        CatalogoRepository::buscarPorPalabras($consulta, $buscar, fn (Builder $condicion, string $patron) => $condicion
            ->where('Nombre_Mueble', 'like', $patron)
            ->orWhere('Codigo_Mueble', 'like', $patron)
            ->orWhere('Categoria', 'like', $patron)
            ->orWhere('Marca_Mueble', 'like', $patron)
            ->orWhere('Modelo_Mueble', 'like', $patron)
            ->orWhereHas('area', fn (Builder $area) => $area->where('Nombre_Area', 'like', $patron)));

        return $consulta
            ->latest('FechReg_Mueble')
            ->latest('Id_Mueble')
            ->paginate(config('app.por_pagina'))
            ->withQueryString();
    }

    public function findOrFail(int $id): Mueble
    {
        return Mueble::query()
            ->with([
                'area.edificio',
                'usuario',
                'inventario',
                'facturas' => fn (HasMany $facturas) => $facturas->orderBy('Id_Factura'),
                'resguardos' => fn (HasMany $resguardos) => $resguardos->with('usuario')->orderByDesc('Fech_Resguardo'),
            ])
            ->findOrFail($id);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<UploadedFile>  $facturas
     */
    public function create(array $datos, array $facturas = []): Mueble
    {
        $mueble = DB::transaction(function () use ($datos) {
            $mueble = Mueble::query()->create([
                ...$this->normalizar($datos),
                'FechReg_Mueble' => now()->toDateString(),
                'Estado_Mueble' => $datos['estado_mueble'],
            ]);

            $this->inventario->sincronizar($mueble, (int) $datos['piezas']);

            return $mueble;
        });

        $this->agregarFacturas($mueble, $facturas);

        return $mueble;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @param  list<UploadedFile>  $facturas
     */
    public function update(int $id, array $datos, array $facturas = []): Mueble
    {
        $mueble = Mueble::query()->findOrFail($id);

        DB::transaction(function () use ($mueble, $datos) {
            $estadoActual = EstadoMueble::tryFrom((string) $mueble->Estado_Mueble);

            $mueble->update([
                ...$this->normalizar($datos),
                'Estado_Mueble' => $estadoActual?->loAsignaOtroModulo() ? $mueble->Estado_Mueble : $datos['estado_mueble'],
            ]);

            $this->inventario->sincronizar($mueble, (int) $datos['piezas']);
        });

        $this->agregarFacturas($mueble, $facturas);

        return $mueble->refresh();
    }

    /**
     * Un mueble con resguardos, movimientos o ingresos es historial: no se elimina.
     */
    public function tieneHistorial(Mueble $mueble): bool
    {
        return $mueble->resguardos()->exists()
            || $mueble->movimientos()->exists()
            || $mueble->ingresos()->exists();
    }

    public function tieneResguardoActivo(Mueble $mueble): bool
    {
        return $mueble->resguardos()->where('Estado_Resguardo', EstadoResguardo::Activo->value)->exists();
    }

    /**
     * Elimina el mueble, sus facturas (registros y archivos) y su registro de inventario.
     */
    public function delete(Mueble $mueble): void
    {
        $rutas = $mueble->facturas()->pluck('Ruta_Factura')->all();

        DB::transaction(fn () => $mueble->delete());

        Storage::disk(FacturaMueble::DISCO)->delete($rutas);
    }

    /**
     * @param  list<UploadedFile>  $archivos
     */
    public function agregarFacturas(Mueble $mueble, array $archivos): void
    {
        foreach ($archivos as $archivo) {
            $mueble->facturas()->create([
                'Nombre_Original' => mb_substr($archivo->getClientOriginalName(), 0, 255),
                'Ruta_Factura' => $archivo->store(FacturaMueble::CARPETA.'/'.$mueble->Id_Mueble, FacturaMueble::DISCO),
                'Tipo_Mime' => $archivo->getMimeType() ?? 'application/octet-stream',
                'Tamano_Bytes' => $archivo->getSize(),
                'Fecha_Subida' => now(),
            ]);
        }
    }

    public function facturaOrFail(int $idMueble, int $idFactura): FacturaMueble
    {
        return FacturaMueble::query()->where('Id_Mueble', $idMueble)->findOrFail($idFactura);
    }

    public function eliminarFactura(FacturaMueble $factura): void
    {
        Storage::disk(FacturaMueble::DISCO)->delete($factura->Ruta_Factura);
        $factura->delete();
    }

    /**
     * Muestra la factura en el navegador (PDF o imagen). Solo con sesión iniciada.
     */
    public function respuestaFactura(FacturaMueble $factura): ?StreamedResponse
    {
        $disco = Storage::disk(FacturaMueble::DISCO);

        if (! $disco->exists($factura->Ruta_Factura)) {
            return null;
        }

        return $disco->response($factura->Ruta_Factura, $factura->Nombre_Original, [
            'Content-Type' => $factura->Tipo_Mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function normalizar(array $datos): array
    {
        return [
            'Codigo_Mueble' => $datos['codigo_mueble'],
            'Nombre_Mueble' => $datos['nombre_mueble'],
            'Categoria' => $datos['categoria'],
            'Marca_Mueble' => $datos['marca_mueble'] ?? null,
            'Modelo_Mueble' => $datos['modelo_mueble'] ?? null,
            'Descripcion_Mueble' => $datos['descripcion_mueble'] ?? null,
            'Descri_ubicacion' => $datos['descri_ubicacion'] ?? null,
            'Id_Area' => (int) $datos['id_area'],
            'Id_Usuario' => isset($datos['id_usuario']) ? (int) $datos['id_usuario'] : null,
        ];
    }
}
