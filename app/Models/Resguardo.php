<?php

namespace App\Models;

use App\Enums\EstadoResguardo;
use App\Observers\ResguardoObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * La llave primaria es Folio_Resguardo (número consecutivo); en pantalla se
 * muestra como RES-AAAA-0001.
 *
 * @property int $Folio_Resguardo
 * @property string $Fech_Resguardo
 * @property EstadoResguardo $Estado_Resguardo
 * @property ?int $Id_Mueble
 * @property ?int $Id_Usuario
 * @property ?int $Id_Ubi
 * @property ?string $Foto_Resguardo
 * @property ?int $Id_Usuario_Registro Usuario que capturó el resguardo.
 */
#[ObservedBy(ResguardoObserver::class)]
#[Fillable(['Fech_Resguardo', 'Estado_Resguardo', 'Id_Mueble', 'Id_Usuario', 'Id_Ubi', 'Foto_Resguardo', 'Id_Usuario_Registro'])]
class Resguardo extends Model
{
    protected $table = 'resguardo';

    protected $primaryKey = 'Folio_Resguardo';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Estado_Resguardo' => EstadoResguardo::class,
        ];
    }

    /**
     * Folio con formato RES-AAAA-0001 (año de la fecha del resguardo).
     */
    public static function formatearFolio(int $numero, string $fecha): string
    {
        return sprintf('RES-%s-%04d', substr($fecha, 0, 4), $numero);
    }

    /**
     * Solo los resguardos que capturó el usuario indicado.
     *
     * @param  Builder<Resguardo>  $consulta
     */
    #[Scope]
    protected function registradosPor(Builder $consulta, int $idUsuario): void
    {
        $consulta->where('Id_Usuario_Registro', $idUsuario);
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario_Registro', 'Id_Usuario');
    }

    /**
     * @return BelongsTo<Mueble, $this>
     */
    public function mueble(): BelongsTo
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'Id_Usuario', 'Id_Usuario');
    }

    /**
     * @return BelongsTo<Area, $this>
     */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'Id_Ubi', 'Id_Area');
    }
}
