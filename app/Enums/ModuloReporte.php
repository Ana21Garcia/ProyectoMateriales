<?php

namespace App\Enums;

/**
 * Módulos sobre los que se pueden armar reportes, con sus columnas disponibles.
 */
enum ModuloReporte: string
{
    case Movimientos = 'movimientos';
    case Resguardos = 'resguardos';

    public function label(): string
    {
        return match ($this) {
            self::Movimientos => 'Movimientos',
            self::Resguardos => 'Resguardos',
        };
    }

    /**
     * Columnas que se pueden incluir, en el orden en que aparecen en el reporte.
     *
     * @return array<string, string>
     */
    public function columnas(): array
    {
        return match ($this) {
            self::Movimientos => [
                'id' => '#',
                'fecha' => 'Fecha',
                'mueble' => 'Mueble',
                'codigo' => 'Código',
                'categoria' => 'Categoría',
                'tipo' => 'Tipo',
                'origen' => 'Área de origen',
                'destino' => 'Área destino',
                'estado' => 'Estado',
                'validacion' => 'Fecha de validación',
                'responsable' => 'Responsable del mueble',
                'observaciones' => 'Observaciones',
            ],
            self::Resguardos => [
                'folio' => 'Folio',
                'fecha' => 'Fecha',
                'mueble' => 'Mueble',
                'codigo' => 'Código',
                'categoria' => 'Categoría',
                'responsable' => 'Responsable',
                'adscripcion' => 'Área de adscripción',
                'ubicacion' => 'Ubicación',
                'edificio' => 'Edificio y planta',
                'estado' => 'Estado',
            ],
        };
    }

    /**
     * Columnas marcadas al abrir el generador.
     *
     * @return list<string>
     */
    public function columnasPredeterminadas(): array
    {
        return match ($this) {
            self::Movimientos => ['id', 'fecha', 'mueble', 'codigo', 'tipo', 'origen', 'destino', 'estado'],
            self::Resguardos => ['folio', 'fecha', 'mueble', 'codigo', 'responsable', 'ubicacion', 'estado'],
        };
    }

    /**
     * @return list<EstadoMovimiento>|list<EstadoResguardo>
     */
    public function estados(): array
    {
        return match ($this) {
            self::Movimientos => EstadoMovimiento::cases(),
            self::Resguardos => EstadoResguardo::cases(),
        };
    }

    public function estadoDesde(?string $valor): EstadoMovimiento|EstadoResguardo|null
    {
        return match ($this) {
            self::Movimientos => EstadoMovimiento::tryFrom((string) $valor),
            self::Resguardos => EstadoResguardo::tryFrom((string) $valor),
        };
    }
}
