<?php

namespace App\Repositories;

use App\Enums\Estatus;
use App\Models\Area;
use App\Models\Edificio;
use App\Models\Mueble;
use App\Models\Usuario;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Fluent;

/**
 * Catálogos de apoyo leídos de la base: edificios, áreas, usuarios y muebles.
 *
 * Devuelve objetos con las columnas en minúsculas (nombre_area, id_mueble…)
 * para que las vistas no dependan de las mayúsculas de la base.
 */
class CatalogoRepository
{
    /**
     * Pasa un modelo a un objeto con las columnas en minúsculas.
     *
     * @param  array<string, mixed>  $extra
     */
    public static function aFluent(Model $modelo, array $extra = []): Fluent
    {
        return new Fluent([...array_change_key_case($modelo->attributesToArray()), ...$extra]);
    }

    /**
     * Filtra en la base por cada palabra buscada: todas deben aparecer en alguna
     * de las columnas que revise $porPalabra (así «María López» encuentra a la persona
     * aunque nombre y apellido estén en columnas distintas).
     *
     * @param  Builder<covariant Model>  $consulta
     * @param  Closure(Builder<covariant Model>, string): void  $porPalabra
     */
    public static function buscarPorPalabras(Builder $consulta, ?string $buscar, Closure $porPalabra): void
    {
        $palabras = preg_split('/\s+/u', trim((string) $buscar), -1, PREG_SPLIT_NO_EMPTY);

        foreach ($palabras as $palabra) {
            $consulta->where(fn (Builder $condicion) => $porPalabra($condicion, "%{$palabra}%"));
        }
    }

    /**
     * Áreas activas, que son las que se pueden elegir en movimientos y resguardos.
     *
     * @return Collection<int, Fluent>
     */
    public function areas(): Collection
    {
        return Area::query()
            ->with('edificio')
            ->where('Estatus', Estatus::Activo->value)
            ->orderBy('Nombre_Area')
            ->get()
            ->mapWithKeys(fn (Area $area) => [$area->Id_Area => $this->areaFluent($area)]);
    }

    public function area(?int $id): ?Fluent
    {
        $area = $id ? Area::query()->with('edificio')->find($id) : null;

        return $area ? $this->areaFluent($area) : null;
    }

    /**
     * @return Collection<int, Fluent>
     */
    public function usuarios(bool $incluirInactivos = false): Collection
    {
        return Usuario::query()
            ->unless($incluirInactivos, fn ($consulta) => $consulta->where('Estatus', Usuario::ACTIVO))
            ->orderBy('Nombre_Usuario')
            ->get()
            ->mapWithKeys(fn (Usuario $usuario) => [$usuario->Id_Usuario => $this->usuarioFluent($usuario)]);
    }

    public function usuario(?int $id): ?Fluent
    {
        $usuario = $id ? Usuario::query()->find($id) : null;

        return $usuario ? $this->usuarioFluent($usuario) : null;
    }

    /**
     * @return Collection<int, Fluent>
     */
    public function muebles(): Collection
    {
        return Mueble::query()
            ->with(['area.edificio', 'usuario'])
            ->orderBy('Nombre_Mueble')
            ->get()
            ->mapWithKeys(fn (Mueble $mueble) => [$mueble->Id_Mueble => $this->muebleFluent($mueble)]);
    }

    public function mueble(?int $id): ?Fluent
    {
        $mueble = $id ? Mueble::query()->with(['area.edificio', 'usuario'])->find($id) : null;

        return $mueble ? $this->muebleFluent($mueble) : null;
    }

    /**
     * Cambia el área donde se encuentra un mueble (al completar un traslado).
     */
    public function moverMueble(int $idMueble, int $idArea): void
    {
        Mueble::query()->find($idMueble)?->update(['Id_Area' => $idArea]);
    }

    /**
     * Se actualiza a través del modelo para que el inventario se sincronice (MuebleObserver).
     */
    public function cambiarEstadoMueble(int $idMueble, string $estado): void
    {
        Mueble::query()->find($idMueble)?->update(['Estado_Mueble' => $estado]);
    }

    public function areaFluent(Area $area): Fluent
    {
        return self::aFluent($area, [
            'edificio' => $area->edificio ? self::aFluent($area->edificio) : null,
        ]);
    }

    public function usuarioFluent(Usuario $usuario): Fluent
    {
        return self::aFluent($usuario, [
            'nombre_completo' => $usuario->nombreCompleto(),
        ]);
    }

    public function muebleFluent(Mueble $mueble): Fluent
    {
        return self::aFluent($mueble, [
            'area' => $mueble->area ? $this->areaFluent($mueble->area) : null,
            'usuario' => $mueble->usuario ? $this->usuarioFluent($mueble->usuario) : null,
        ]);
    }

    /**
     * @return Collection<int, Fluent>
     */
    public function edificios(): Collection
    {
        return Edificio::query()
            ->orderBy('Nombre_Edificio')
            ->orderByDesc('Planta') // Planta Baja antes que Planta Alta.
            ->get()
            ->mapWithKeys(fn (Edificio $edificio) => [$edificio->Id_Edificio => self::aFluent($edificio)]);
    }
}
