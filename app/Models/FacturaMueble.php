<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Factura de compra de un mueble (tabla factura_mueble). El archivo vive en el disco privado.
 *
 * @property int $Id_Factura
 * @property int $Id_Mueble
 * @property string $Nombre_Original
 * @property string $Ruta_Factura
 * @property string $Tipo_Mime
 * @property int $Tamano_Bytes
 * @property Carbon $Fecha_Subida
 */
#[Fillable(['Id_Mueble', 'Nombre_Original', 'Ruta_Factura', 'Tipo_Mime', 'Tamano_Bytes', 'Fecha_Subida'])]
class FacturaMueble extends Model
{
    /**
     * Máximo de facturas por mueble.
     */
    public const MAXIMO_POR_MUEBLE = 2;

    /**
     * Peso máximo de cada archivo, en kilobytes (5 MB).
     */
    public const PESO_MAXIMO_KB = 5120;

    /**
     * Formatos aceptados: PDF o imagen. SVG no se acepta porque puede contener código.
     */
    public const EXTENSIONES = ['pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'tif', 'tiff', 'heic', 'heif', 'avif'];

    public const DISCO = 'local';

    public const CARPETA = 'facturas-muebles';

    protected $table = 'factura_mueble';

    protected $primaryKey = 'Id_Factura';

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'Tamano_Bytes' => 'integer',
            'Fecha_Subida' => 'datetime',
        ];
    }

    public function esPdf(): bool
    {
        return $this->Tipo_Mime === 'application/pdf';
    }

    public function pesoLegible(): string
    {
        return $this->Tamano_Bytes >= 1048576
            ? number_format($this->Tamano_Bytes / 1048576, 1).' MB'
            : max(1, (int) round($this->Tamano_Bytes / 1024)).' KB';
    }

    /**
     * @return BelongsTo<Mueble, $this>
     */
    public function mueble(): BelongsTo
    {
        return $this->belongsTo(Mueble::class, 'Id_Mueble', 'Id_Mueble');
    }
}
