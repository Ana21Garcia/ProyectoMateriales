<?php

namespace App\Repositories;

use App\Enums\EstadoMovimiento;
use App\Enums\EstadoResguardo;
use App\Enums\ModuloReporte;
use App\Enums\TipoMovimiento;
use App\Models\ReporteGuardado;
use App\Models\Usuario;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Fluent;

/**
 * Datos de los reportes armados por el usuario (periodo, filtros y columnas)
 * y los reportes que cada usuario guarda para volver a generarlos.
 */
class ReporteRepository
{
    public function __construct(
        private MovimientoRepository $movimientos,
        private ResguardoRepository $resguardos,
    ) {}

    /**
     * Arma el reporte listo para mostrarse, descargarse en PDF o en Excel.
     *
     * @param  array{modulo: string, fecha_inicio?: ?string, fecha_fin?: ?string, estado?: ?string, tipo?: ?string, persona?: ?int, columnas: list<string>, nombre?: ?string}  $parametros
     * @return array{titulo: string, folio: ?string, periodo: string, modulo: ModuloReporte, encabezados: list<string>, filas: list<list<string>>, total: int}
     */
    public function armar(array $parametros): array
    {
        $modulo = ModuloReporte::from($parametros['modulo']);
        $columnas = $this->columnasValidas($modulo, $parametros['columnas']);
        $registros = $this->registros($modulo, $parametros);

        $persona = $modulo === ModuloReporte::Resguardos ? Usuario::query()->find($parametros['persona'] ?? null) : null;
        $periodo = $this->describirPeriodo($parametros['fecha_inicio'] ?? null, $parametros['fecha_fin'] ?? null);

        return [
            'titulo' => match (true) {
                filled($parametros['nombre'] ?? null) => $parametros['nombre'],
                $persona !== null => "Resguardos de {$persona->nombreCompleto()}",
                default => "Reporte de {$modulo->label()}",
            },
            'folio' => $parametros['folio'] ?? null,
            'periodo' => $persona ? "{$periodo} · Responsable: {$persona->nombreCompleto()}" : $periodo,
            'modulo' => $modulo,
            'encabezados' => array_values(array_map(fn (string $columna) => $modulo->columnas()[$columna], $columnas)),
            'filas' => $this->filas($modulo, $registros, $columnas),
            'total' => $registros->count(),
        ];
    }

    /**
     * Filas de texto para un conjunto de registros ya obtenidos (reporte general por selección).
     *
     * @param  Collection<int, Fluent>  $registros
     * @param  list<string>  $columnas
     * @return list<list<string>>
     */
    public function filas(ModuloReporte $modulo, Collection $registros, array $columnas): array
    {
        return $registros
            ->map(fn (Fluent $registro) => array_map(fn (string $columna) => $this->valor($modulo, $registro, $columna), $columnas))
            ->values()
            ->all();
    }

    /**
     * @return LengthAwarePaginator<int, ReporteGuardado>
     */
    public function guardados(): LengthAwarePaginator
    {
        return ReporteGuardado::query()
            ->where('Id_Usuario', Auth::id())
            ->latest('updated_at')
            ->paginate(config('app.por_pagina'), pageName: 'pagina_guardados')
            ->withQueryString();
    }

    public function guardadoOrFail(int $id): ReporteGuardado
    {
        return ReporteGuardado::query()->where('Id_Usuario', Auth::id())->findOrFail($id);
    }

    /**
     * @param  array{modulo: string, fecha_inicio?: ?string, fecha_fin?: ?string, estado?: ?string, tipo?: ?string, persona?: ?int, columnas: list<string>, nombre: string}  $parametros
     */
    public function guardar(array $parametros): ReporteGuardado
    {
        $modulo = ModuloReporte::from($parametros['modulo']);

        return DB::transaction(function () use ($modulo, $parametros) {
            $reporte = ReporteGuardado::query()->create([
                'Nombre_Reporte' => $parametros['nombre'],
                'Modulo' => $modulo,
                'Fecha_Inicio' => $parametros['fecha_inicio'] ?? null,
                'Fecha_Fin' => $parametros['fecha_fin'] ?? null,
                'Filtros' => [
                    'estado' => $parametros['estado'] ?? null,
                    'tipo' => $modulo === ModuloReporte::Movimientos ? ($parametros['tipo'] ?? null) : null,
                    'persona' => $modulo === ModuloReporte::Resguardos ? ($parametros['persona'] ?? null) : null,
                ],
                'Columnas' => $this->columnasValidas($modulo, $parametros['columnas']),
                'Id_Usuario' => Auth::id(),
            ]);

            // El folio sale del número interno, que la base nunca reutiliza (ni al
            // borrar reportes); además la columna es única.
            $reporte->update(['Folio_Reporte' => self::formatearFolio($reporte->Id_Reporte)]);

            return $reporte;
        });
    }

    /**
     * Folio con formato REP-AAAA-0001.
     */
    public static function formatearFolio(int $numero): string
    {
        return sprintf('REP-%d-%04d', now()->year, $numero);
    }

    /**
     * Folio que recibirá el próximo reporte que se guarde (solo informativo).
     */
    public function siguienteFolio(): string
    {
        return self::formatearFolio(((int) ReporteGuardado::query()->max('Id_Reporte')) + 1);
    }

    public function eliminarGuardado(int $id): void
    {
        $this->guardadoOrFail($id)->delete();
    }

    /**
     * Parámetros de un reporte guardado, con la misma forma que los del formulario.
     *
     * @return array{modulo: string, fecha_inicio: ?string, fecha_fin: ?string, estado: ?string, tipo: ?string, persona: ?int, columnas: list<string>, nombre: string, folio: string}
     */
    public function parametrosDe(ReporteGuardado $reporte): array
    {
        return [
            'modulo' => $reporte->Modulo->value,
            'fecha_inicio' => $reporte->Fecha_Inicio?->toDateString(),
            'fecha_fin' => $reporte->Fecha_Fin?->toDateString(),
            'estado' => $reporte->Filtros['estado'] ?? null,
            'tipo' => $reporte->Filtros['tipo'] ?? null,
            'persona' => $reporte->Filtros['persona'] ?? null,
            'columnas' => $reporte->Columnas,
            'nombre' => $reporte->Nombre_Reporte,
            'folio' => $reporte->Folio_Reporte,
        ];
    }

    public function describirPeriodo(?string $desde, ?string $hasta): string
    {
        $formato = fn (string $fecha) => Carbon::parse($fecha)->format('d/m/Y');

        return match (true) {
            filled($desde) && filled($hasta) => "Del {$formato($desde)} al {$formato($hasta)}",
            filled($desde) => "Desde el {$formato($desde)}",
            filled($hasta) => "Hasta el {$formato($hasta)}",
            default => 'Todo el periodo',
        };
    }

    /**
     * @param  array<string, mixed>  $parametros
     * @return Collection<int, Fluent>
     */
    private function registros(ModuloReporte $modulo, array $parametros): Collection
    {
        $desde = $parametros['fecha_inicio'] ?? null;
        $hasta = $parametros['fecha_fin'] ?? null;

        return match ($modulo) {
            ModuloReporte::Movimientos => $this->movimientos->delPeriodo(
                $desde,
                $hasta,
                EstadoMovimiento::tryFrom((string) ($parametros['estado'] ?? '')),
                TipoMovimiento::tryFrom((string) ($parametros['tipo'] ?? '')),
            ),
            ModuloReporte::Resguardos => $this->resguardos->delPeriodo(
                $desde,
                $hasta,
                EstadoResguardo::tryFrom((string) ($parametros['estado'] ?? '')),
                isset($parametros['persona']) ? (int) $parametros['persona'] : null,
            ),
        };
    }

    /**
     * Deja solo columnas que existen, en el orden del módulo.
     *
     * @param  list<string>  $columnas
     * @return list<string>
     */
    private function columnasValidas(ModuloReporte $modulo, array $columnas): array
    {
        return array_values(array_filter(array_keys($modulo->columnas()), fn (string $columna) => in_array($columna, $columnas, true)));
    }

    private function valor(ModuloReporte $modulo, Fluent $registro, string $columna): string
    {
        $fecha = fn (?string $valor) => $valor ? Carbon::parse($valor)->format('d/m/Y') : '';

        $valor = match ($modulo) {
            ModuloReporte::Movimientos => match ($columna) {
                'id' => $registro->id_mov,
                'fecha' => $fecha($registro->fech_mov),
                'mueble' => $registro->mueble?->nombre_mueble ?? 'Mueble eliminado',
                'codigo' => $registro->mueble?->codigo_mueble,
                'categoria' => $registro->mueble?->categoria,
                'tipo' => $registro->tipo_mov->label(),
                'origen' => $registro->area_origen?->nombre_area,
                'destino' => $registro->area_destino?->nombre_area ?? 'Baja',
                'estado' => $registro->estado_mov->label(),
                'validacion' => $registro->fechval_mov ? $fecha($registro->fechval_mov) : 'Pendiente',
                'responsable' => $registro->mueble?->usuario?->nombre_completo,
                'observaciones' => $registro->observaciones_mov,
                default => '',
            },
            ModuloReporte::Resguardos => match ($columna) {
                'folio' => $registro->folio_resguardo,
                'fecha' => $fecha($registro->fech_resguardo),
                'mueble' => $registro->mueble?->nombre_mueble,
                'codigo' => $registro->mueble?->codigo_mueble,
                'categoria' => $registro->mueble?->categoria,
                'responsable' => $registro->usuario?->nombre_completo,
                'adscripcion' => $registro->usuario?->area_adscripcion,
                'ubicacion' => $registro->ubicacion?->nombre_area,
                'edificio' => $registro->ubicacion?->edificio
                    ? "{$registro->ubicacion->edificio->nombre_edificio} · Planta {$registro->ubicacion->edificio->planta}"
                    : null,
                'estado' => $registro->estado_resguardo->label(),
                default => '',
            },
        };

        return (string) ($valor ?? '');
    }
}
