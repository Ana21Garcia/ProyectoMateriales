<?php

namespace App\Repositories;

use App\Models\Mueble;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/**
 * Códigos QR de los muebles para imprimir y pegar en cada bien.
 *
 * El QR lleva la dirección de la ficha del mueble: al escanearlo desde un equipo
 * de la red se abre su detalle (pide iniciar sesión). Debajo de cada QR la etiqueta
 * muestra el código de inventario para leerlo aunque no se escanee.
 */
class CodigoQrRepository
{
    /**
     * Corrección de errores media (~15 %): el QR se sigue leyendo aunque la etiqueta se raye un poco.
     */
    public function svg(string $contenido, int $tamano = 240): string
    {
        $escritor = new Writer(new ImageRenderer(new RendererStyle($tamano, 1), new SvgImageBackEnd));

        $svg = $escritor->writeString($contenido, 'UTF-8', ErrorCorrectionLevel::M());

        // Sin la declaración XML, para poder incrustarlo dentro de la página.
        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }

    public function contenidoDe(Mueble $mueble): string
    {
        return route('muebles.show', $mueble->Id_Mueble);
    }

    public function svgDe(Mueble $mueble, int $tamano = 240): string
    {
        return $this->svg($this->contenidoDe($mueble), $tamano);
    }

    public function nombreArchivo(Mueble $mueble): string
    {
        $codigo = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $mueble->Codigo_Mueble) ?: 'mueble-'.$mueble->Id_Mueble;

        return "qr-{$codigo}.svg";
    }
}
