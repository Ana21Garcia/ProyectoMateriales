<?php

namespace App\Repositories;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;

/**
 * Perfil del usuario que tiene la sesión abierta.
 *
 * El correo y la contraseña vienen de la cuenta autenticada (tabla users).
 * Los datos personales se toman del catálogo de usuarios por correo y la
 * foto se guarda en sesión hasta conectar el modelo Usuario (foto_usuario).
 */
class PerfilRepository
{
    private const KEY = 'perfil.foto';

    private const DISCO = 'public';

    public function __construct(private CatalogoRepository $catalogo) {}

    public function actual(): Fluent
    {
        $cuenta = $this->cuenta();
        $usuario = $this->catalogo->usuarioPorCorreo($cuenta->email);

        $nombre = $usuario?->nombre_usuario ?? $cuenta->name;
        $apellido = $usuario?->apaterno_usuario ?? '';
        $foto = session(self::KEY);

        return new Fluent([
            ...($usuario?->toArray() ?? []),
            'nombre_completo' => $usuario?->nombre_completo ?? $cuenta->name,
            'correo_usuario' => $cuenta->email,
            'foto_url' => $foto ? Storage::disk(self::DISCO)->url($foto) : null,
            'iniciales' => mb_strtoupper(mb_substr($nombre, 0, 1).mb_substr($apellido, 0, 1)),
        ]);
    }

    public function verificarContrasena(string $contrasena): bool
    {
        return Hash::check($contrasena, $this->cuenta()->password);
    }

    public function cambiarContrasena(string $nueva): void
    {
        $this->cuenta()->update(['password' => $nueva]);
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

    private function cuenta(): User
    {
        /** @var User $cuenta */
        $cuenta = Auth::user();

        return $cuenta;
    }
}
