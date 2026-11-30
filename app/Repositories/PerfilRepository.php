<?php

namespace App\Repositories;

use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Perfil del usuario que tiene la sesión abierta (tabla usuario).
 *
 * La tabla no tiene columna para la foto de perfil, así que la foto se
 * guarda en la sesión.
 */
class PerfilRepository
{
    private const KEY = 'perfil.foto';

    /**
     * Disco privado: la foto solo se ve con sesión iniciada (ruta ajustes.foto.ver).
     */
    private const DISCO = 'local';

    public function __construct(private CatalogoRepository $catalogo) {}

    public function actual(): Fluent
    {
        $cuenta = $this->cuenta();
        $foto = session(self::KEY);

        return new Fluent([
            ...$this->catalogo->usuarioFluent($cuenta)->toArray(),
            'foto_url' => $foto ? route('ajustes.foto.ver', ['v' => substr(md5($foto), 0, 8)]) : null,
            'iniciales' => mb_strtoupper(mb_substr($cuenta->Nombre_Usuario, 0, 1).mb_substr($cuenta->APaterno_Usuario, 0, 1)),
        ]);
    }

    public function verificarContrasena(string $contrasena): bool
    {
        return Hash::check($contrasena, $this->cuenta()->Contra_Usuario);
    }

    public function cambiarContrasena(string $nueva): void
    {
        $this->cuenta()->update(['Contra_Usuario' => $nueva]);
    }

    /**
     * Guarda la nueva foto y borra la anterior.
     */
    public function cambiarFoto(string $ruta): void
    {
        $this->borrarArchivoFoto();
        session()->put(self::KEY, $ruta);
    }

    public function quitarFoto(): void
    {
        $this->borrarArchivoFoto();
        session()->forget(self::KEY);
    }

    /**
     * Respuesta con la foto de perfil, o null si no hay foto.
     */
    public function respuestaFoto(): ?StreamedResponse
    {
        $foto = session(self::KEY);

        if (! $foto || ! Storage::disk(self::DISCO)->exists($foto)) {
            return null;
        }

        return Storage::disk(self::DISCO)->response($foto, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function disco(): string
    {
        return self::DISCO;
    }

    private function borrarArchivoFoto(): void
    {
        $actual = session(self::KEY);

        if ($actual) {
            Storage::disk(self::DISCO)->delete($actual);
        }
    }

    private function cuenta(): Usuario
    {
        /** @var Usuario $cuenta */
        $cuenta = Auth::user();

        return $cuenta;
    }
}
