<?php

namespace App\Http\Resources;

use App\Repositories\CatalogoRepository;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Fluent;

/**
 * Base de los recursos de la API. Los repositorios entregan modelos de Eloquent
 * u objetos con las columnas en minúsculas; aquí ambos se leen igual y cada
 * recurso decide qué campos publica (nunca se envían contraseñas ni rutas internas).
 */
abstract class RecursoApi extends JsonResource
{
    /**
     * Columnas del registro en minúsculas, venga de un modelo o de un repositorio.
     */
    protected function datos(): Fluent
    {
        return $this->resource instanceof Model
            ? CatalogoRepository::aFluent($this->resource)
            : $this->resource;
    }

    /**
     * Relación ya cargada (en modelos) o anidada (en objetos); nunca dispara consultas nuevas.
     */
    protected function relacion(string $modelo, ?string $objeto = null): mixed
    {
        if ($this->resource instanceof Model) {
            return $this->resource->relationLoaded($modelo) ? $this->resource->getRelation($modelo) : null;
        }

        return $this->resource->get($objeto ?? $modelo);
    }

    /**
     * @return array{valor: string, etiqueta: string}|null
     */
    protected function enumeracion(mixed $valor, ?string $enum = null): ?array
    {
        if (is_string($valor) && $enum !== null) {
            $valor = $enum::tryFrom($valor) ?? $valor;
        }

        if ($valor instanceof BackedEnum) {
            return [
                'valor' => $valor->value,
                'etiqueta' => method_exists($valor, 'label') ? $valor->label() : (string) $valor->value,
            ];
        }

        return $valor === null ? null : ['valor' => (string) $valor, 'etiqueta' => (string) $valor];
    }

    protected function fecha(mixed $valor): ?string
    {
        return $valor ? substr((string) $valor, 0, 10) : null;
    }
}
