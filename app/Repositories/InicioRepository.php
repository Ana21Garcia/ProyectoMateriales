<?php

namespace App\Repositories;

use App\Enums\EstadoIngreso;
use App\Enums\EstadoMovimiento;
use App\Enums\EstadoMueble;
use App\Enums\EstadoResguardo;
use App\Models\Ingreso;
use App\Models\Movimiento;
use App\Models\Mueble;
use App\Models\Resguardo;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Resumen de actividades para la pantalla de Inicio.
 */
class InicioRepository
{
    private const LIMITE_ACTIVIDAD = 8;

    /**
     * @return array{muebles: int, muebles_baja: int, movimientos_en_curso: int, ingresos_pendientes: int, resguardos_activos: int}
     */
    public function totales(Usuario $usuario): array
    {
        return [
            'muebles' => Mueble::query()->where(fn ($consulta) => $consulta
                ->whereNull('Estado_Mueble')
                ->orWhere('Estado_Mueble', '!=', EstadoMueble::Baja->value))
                ->count(),
            'muebles_baja' => Mueble::query()->where('Estado_Mueble', EstadoMueble::Baja->value)->count(),
            'movimientos_en_curso' => Movimiento::query()->where('Estado_mov', EstadoMovimiento::EnCurso->value)->count(),
            'ingresos_pendientes' => Ingreso::query()->where('Estatus', EstadoIngreso::Pendiente->value)->count(),
            'resguardos_activos' => Resguardo::query()
                ->registradosPor($usuario->Id_Usuario)
                ->where('Estado_Resguardo', EstadoResguardo::Activo->value)
                ->count(),
        ];
    }

    /**
     * Últimos movimientos, ingresos y resguardos (los que capturó la persona), del más reciente al más antiguo.
     *
     * @return Collection<int, array{modulo: string, descripcion: string, detalle: string, fecha: ?Carbon, estado: EstadoMovimiento|EstadoIngreso|EstadoResguardo|null, url: string}>
     */
    public function actividadReciente(Usuario $usuario): Collection
    {
        $movimientos = Movimiento::query()
            ->with('mueble')
            ->latest('Fech_mov')
            ->latest('Id_mov')
            ->limit(self::LIMITE_ACTIVIDAD)
            ->get()
            ->map(fn (Movimiento $movimiento) => [
                'modulo' => 'Movimiento',
                'descripcion' => $movimiento->mueble?->Nombre_Mueble ?? 'Mueble sin nombre',
                'detalle' => $movimiento->Tipo_mov->label(),
                'fecha' => $this->fecha($movimiento->Fech_mov),
                'estado' => $movimiento->Estado_mov,
                'url' => route('movimientos.show', $movimiento->Id_mov),
            ]);

        $ingresos = Ingreso::query()
            ->with('mueble')
            ->latest('Fecha_Ingreso')
            ->latest('Id_Ingreso')
            ->limit(self::LIMITE_ACTIVIDAD)
            ->get()
            ->map(fn (Ingreso $ingreso) => [
                'modulo' => 'Ingreso',
                'descripcion' => $ingreso->mueble?->Nombre_Mueble ?? 'Mueble sin nombre',
                'detalle' => $ingreso->Cantidad_Ingreso.' '.($ingreso->Cantidad_Ingreso === 1 ? 'pieza' : 'piezas'),
                'fecha' => $ingreso->Fecha_Ingreso,
                'estado' => $ingreso->Estatus,
                'url' => route('ingresos.show', $ingreso->Id_Ingreso),
            ]);

        $resguardos = Resguardo::query()
            ->registradosPor($usuario->Id_Usuario)
            ->with(['mueble', 'usuario'])
            ->latest('Fech_Resguardo')
            ->latest('Folio_Resguardo')
            ->limit(self::LIMITE_ACTIVIDAD)
            ->get()
            ->map(fn (Resguardo $resguardo) => [
                'modulo' => 'Resguardo',
                'descripcion' => $resguardo->mueble?->Nombre_Mueble ?? 'Mueble sin nombre',
                'detalle' => Resguardo::formatearFolio($resguardo->Folio_Resguardo, substr((string) $resguardo->Fech_Resguardo, 0, 10))
                    .($resguardo->usuario ? ' · '.$resguardo->usuario->nombreCompleto() : ''),
                'fecha' => $this->fecha($resguardo->Fech_Resguardo),
                'estado' => $resguardo->Estado_Resguardo,
                'url' => route('resguardos.show', $resguardo->Folio_Resguardo),
            ]);

        return $movimientos->concat($ingresos)->concat($resguardos)
            ->sortByDesc(fn (array $actividad) => $actividad['fecha']?->timestamp ?? 0)
            ->take(self::LIMITE_ACTIVIDAD)
            ->values();
    }

    private function fecha(?string $valor): ?Carbon
    {
        return $valor ? Carbon::parse($valor) : null;
    }
}
