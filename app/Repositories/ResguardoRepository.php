<?php

namespace App\Repositories;

use App\Enums\EstadoResguardo;
use App\Models\Resguardo;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Resguardos de muebles a cargo de un usuario (tabla resguardo).
 *
 * La llave primaria de la tabla es Folio_Resguardo (número); en pantalla se
 * usa como id_resguardo y se muestra el folio con formato RES-AAAA-0001.
 * Foto_Resguardo guarda la ruta de la foto del mueble.
 *
 * Cada usuario solo ve y modifica los resguardos que él capturó
 * (Id_Usuario_Registro); los de otra persona responden como inexistentes.
 */
class ResguardoRepository
{
    /**
     * Disco privado: las fotos no tienen dirección pública y solo se ven
     * con sesión iniciada (ruta resguardos.foto).
     */
    private const DISCO = 'local';

    private const CARPETA_FOTOS = 'fotos-resguardos';

    private const RELACIONES = ['mueble.area.edificio', 'mueble.usuario', 'usuario', 'ubicacion.edificio'];

    public function __construct(private CatalogoRepository $catalogo) {}

    /**
     * Resguardos de la página actual; la búsqueda y los filtros (estado y persona
     * responsable) se resuelven en la base.
     *
     * @return LengthAwarePaginator<int, Fluent>
     */
    public function all(?EstadoResguardo $estado = null, ?string $buscar = null, ?int $idPersona = null): LengthAwarePaginator
    {
        $consulta = $this->propios()
            ->with(self::RELACIONES)
            ->when($estado, fn ($consulta) => $consulta->where('Estado_Resguardo', $estado->value))
            ->when($idPersona, fn ($consulta) => $consulta->where('Id_Usuario', $idPersona));

        CatalogoRepository::buscarPorPalabras($consulta, $buscar, function (Builder $condicion, string $patron) {
            // «RES-2026-0003» o «0003» buscan el resguardo número 3.
            $numeroDeFolio = preg_match('/(\d+)%$/', $patron, $coincidencia) ? (int) $coincidencia[1] : null;

            $condicion->whereHas('mueble', fn (Builder $mueble) => $mueble
                ->where('Nombre_Mueble', 'like', $patron)
                ->orWhere('Codigo_Mueble', 'like', $patron))
                ->orWhereHas('usuario', fn (Builder $usuario) => $usuario
                    ->where('Nombre_Usuario', 'like', $patron)
                    ->orWhere('APaterno_Usuario', 'like', $patron)
                    ->orWhere('AMaterno_Responsable', 'like', $patron))
                ->when($numeroDeFolio, fn (Builder $folio) => $folio->orWhere('Folio_Resguardo', $numeroDeFolio));
        });

        return $consulta
            ->orderByDesc('Fech_Resguardo')
            ->orderByDesc('Folio_Resguardo')
            ->paginate(config('app.por_pagina'))
            ->withQueryString()
            ->through(fn (Resguardo $resguardo) => $this->hydrate($resguardo));
    }

    public function findOrFail(int $id): Fluent
    {
        return $this->hydrate($this->propios()->with(self::RELACIONES)->findOrFail($id));
    }

    /**
     * Un mueble solo puede tener un resguardo activo a la vez.
     */
    public function muebleTieneResguardoActivo(int $idMueble, ?int $exceptoId = null): bool
    {
        return Resguardo::query()
            ->where('Id_Mueble', $idMueble)
            ->where('Estado_Resguardo', EstadoResguardo::Activo->value)
            ->when($exceptoId, fn ($consulta) => $consulta->whereKeyNot($exceptoId))
            ->exists();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?UploadedFile $foto = null): Fluent
    {
        $resguardo = Resguardo::query()->create([
            ...$this->normalizar($data),
            'Id_Usuario_Registro' => Auth::id(),
            'Foto_Resguardo' => $foto?->store(self::CARPETA_FOTOS, self::DISCO),
        ]);

        return $this->findOrFail($resguardo->Folio_Resguardo);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $id, array $data): Fluent
    {
        $this->propios()->findOrFail($id)->update($this->normalizar($data));

        return $this->findOrFail($id);
    }

    /**
     * Reemplaza la foto del mueble (o la quita si $foto es null) y borra el archivo anterior.
     */
    public function cambiarFoto(int $id, ?UploadedFile $foto): void
    {
        $resguardo = $this->propios()->findOrFail($id);
        $this->borrarArchivoFoto($resguardo);

        $resguardo->update(['Foto_Resguardo' => $foto?->store(self::CARPETA_FOTOS, self::DISCO)]);
    }

    public function delete(int $id): void
    {
        $resguardo = $this->propios()->findOrFail($id);
        $this->borrarArchivoFoto($resguardo);
        $resguardo->delete();
    }

    /**
     * Folio que recibirá el siguiente resguardo (RES-AAAA-0001).
     */
    public function siguienteFolio(): string
    {
        $siguiente = ((int) Resguardo::query()->max('Folio_Resguardo')) + 1;

        return Resguardo::formatearFolio($siguiente, now()->toDateString());
    }

    /**
     * Respuesta con la imagen guardada, o null si el resguardo no tiene foto.
     */
    public function respuestaFoto(int $id): ?StreamedResponse
    {
        $ruta = $this->propios()->findOrFail($id)->Foto_Resguardo;

        if (! $ruta || ! Storage::disk(self::DISCO)->exists($ruta)) {
            return null;
        }

        return Storage::disk(self::DISCO)->response($ruta, headers: ['Cache-Control' => 'private, no-store']);
    }

    /**
     * Resguardos elegidos para un reporte, en el orden del listado. Solo incluye
     * los del usuario actual; los ids ajenos o inexistentes se ignoran.
     *
     * @param  list<int>  $ids
     * @return Collection<int, Fluent>
     */
    public function porIds(array $ids): Collection
    {
        return $this->propios()
            ->with(self::RELACIONES)
            ->whereKey($ids)
            ->orderByDesc('Fech_Resguardo')
            ->orderByDesc('Folio_Resguardo')
            ->get()
            ->map(fn (Resguardo $resguardo) => $this->hydrate($resguardo));
    }

    /**
     * Resguardos propios de un periodo (por fecha del resguardo) para el generador de reportes.
     *
     * @return Collection<int, Fluent>
     */
    public function delPeriodo(?string $desde, ?string $hasta, ?EstadoResguardo $estado = null, ?int $idPersona = null): Collection
    {
        return $this->propios()
            ->with(self::RELACIONES)
            ->when($idPersona, fn ($consulta) => $consulta->where('Id_Usuario', $idPersona))
            ->when($desde, fn ($consulta) => $consulta->whereDate('Fech_Resguardo', '>=', $desde))
            ->when($hasta, fn ($consulta) => $consulta->whereDate('Fech_Resguardo', '<=', $hasta))
            ->when($estado, fn ($consulta) => $consulta->where('Estado_Resguardo', $estado->value))
            ->orderBy('Fech_Resguardo')
            ->orderBy('Folio_Resguardo')
            ->get()
            ->map(fn (Resguardo $resguardo) => $this->hydrate($resguardo));
    }

    /**
     * Foto del mueble como data URI para incrustarla en el PDF, o null si no tiene.
     */
    public function fotoComoDataUri(int $id): ?string
    {
        $ruta = $this->propios()->findOrFail($id)->Foto_Resguardo;

        if (! $ruta || ! Storage::disk(self::DISCO)->exists($ruta)) {
            return null;
        }

        $disco = Storage::disk(self::DISCO);

        return 'data:'.$disco->mimeType($ruta).';base64,'.base64_encode($disco->get($ruta));
    }

    /**
     * Consulta limitada a los resguardos que capturó el usuario con sesión.
     *
     * @return Builder<Resguardo>
     */
    private function propios(): Builder
    {
        return Resguardo::query()->registradosPor((int) Auth::id());
    }

    private function borrarArchivoFoto(Resguardo $resguardo): void
    {
        if ($resguardo->Foto_Resguardo) {
            Storage::disk(self::DISCO)->delete($resguardo->Foto_Resguardo);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizar(array $data): array
    {
        return [
            'Fech_Resguardo' => $data['fech_resguardo'],
            'Estado_Resguardo' => $data['estado_resguardo'],
            'Id_Mueble' => (int) $data['id_mueble'],
            'Id_Usuario' => (int) $data['id_usuario'],
            'Id_Ubi' => (int) $data['id_ubi'],
        ];
    }

    private function hydrate(Resguardo $resguardo): Fluent
    {
        $fecha = substr((string) $resguardo->Fech_Resguardo, 0, 10);

        return CatalogoRepository::aFluent($resguardo, [
            'id_resguardo' => $resguardo->Folio_Resguardo,
            'folio_resguardo' => Resguardo::formatearFolio($resguardo->Folio_Resguardo, $fecha),
            'fech_resguardo' => $fecha,
            'estado_resguardo' => $resguardo->Estado_Resguardo,
            'foto_url' => $resguardo->Foto_Resguardo
                ? route('resguardos.foto', ['resguardo' => $resguardo->Folio_Resguardo, 'v' => substr(md5($resguardo->Foto_Resguardo), 0, 8)])
                : null,
            'mueble' => $resguardo->mueble ? $this->catalogo->muebleFluent($resguardo->mueble) : null,
            'usuario' => $resguardo->usuario ? $this->catalogo->usuarioFluent($resguardo->usuario) : null,
            'ubicacion' => $resguardo->ubicacion ? $this->catalogo->areaFluent($resguardo->ubicacion) : null,
        ]);
    }
}
