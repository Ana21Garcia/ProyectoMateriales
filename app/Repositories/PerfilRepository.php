<?php

namespace App\Repositories;

use App\Enums\EstadoIngreso;
use App\Enums\EstadoMovimiento;
use App\Enums\EstadoResguardo;
use App\Enums\TamanoLetra;
use App\Models\Ingreso;
use App\Models\Movimiento;
use App\Models\Mueble;
use App\Models\ReporteGuardado;
use App\Models\Resguardo;
use App\Models\Usuario;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Fluent;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Perfil del usuario que tiene la sesión abierta (tabla usuario).
 *
 * La foto de perfil se guarda en el disco privado y su ruta en Foto_Usuario,
 * así se conserva entre sesiones.
 */
class PerfilRepository
{
    /**
     * Disco privado: la foto solo se ve con sesión iniciada (ruta ajustes.foto.ver).
     */
    private const DISCO = 'local';

    private const CARPETA_FOTOS = 'fotos-perfil';

    /**
     * Elementos que se muestran en cada lista del perfil.
     */
    private const LIMITE_LISTAS = 5;

    public function __construct(private CatalogoRepository $catalogo) {}

    public function actual(): Fluent
    {
        $cuenta = $this->cuenta();
        $foto = $cuenta->Foto_Usuario;

        return new Fluent([
            ...$this->catalogo->usuarioFluent($cuenta)->toArray(),
            'foto_url' => $foto ? route('ajustes.foto.ver', ['v' => substr(md5($foto), 0, 8)]) : null,
            'iniciales' => mb_strtoupper(mb_substr($cuenta->Nombre_Usuario, 0, 1).mb_substr($cuenta->APaterno_Usuario, 0, 1)),
        ]);
    }

    /**
     * Información del perfil: roles, resumen, pendientes, comentarios y actividad reciente.
     *
     * @return array<string, mixed>
     */
    public function resumen(): array
    {
        $cuenta = $this->cuenta();

        $movimientosEnCurso = Movimiento::query()->where('Estado_mov', EstadoMovimiento::EnCurso->value);
        $ingresosPendientes = Ingreso::query()->where('Estatus', EstadoIngreso::Pendiente->value);

        return [
            'roles' => $cuenta->roles()->orderBy('Id_Rol')->pluck('Nombre_Rol'),
            'totales' => [
                'muebles' => Mueble::query()->where('Id_Usuario', $cuenta->Id_Usuario)->count(),
                'resguardos_a_cargo' => Resguardo::query()
                    ->where('Id_Usuario', $cuenta->Id_Usuario)
                    ->where('Estado_Resguardo', EstadoResguardo::Activo->value)
                    ->count(),
                'resguardos_registrados' => Resguardo::query()->registradosPor($cuenta->Id_Usuario)->count(),
                'reportes' => ReporteGuardado::query()->where('Id_Usuario', $cuenta->Id_Usuario)->count(),
            ],
            'pendientes' => [
                'movimientos' => (clone $movimientosEnCurso)->with('mueble')->latest('Fech_mov')->limit(self::LIMITE_LISTAS)->get(),
                'total_movimientos' => $movimientosEnCurso->count(),
                'ingresos' => (clone $ingresosPendientes)->with('mueble')->latest('Fecha_Ingreso')->limit(self::LIMITE_LISTAS)->get(),
                'total_ingresos' => $ingresosPendientes->count(),
            ],
            'comentarios' => Movimiento::query()
                ->with('mueble')
                ->whereNotNull('Observaciones_mov')
                ->where('Observaciones_mov', '!=', '')
                ->latest('Fech_mov')
                ->latest('Id_mov')
                ->limit(self::LIMITE_LISTAS)
                ->get(),
            'actividad' => Resguardo::query()
                ->registradosPor($cuenta->Id_Usuario)
                ->with(['mueble', 'usuario'])
                ->latest('Fech_Resguardo')
                ->latest('Folio_Resguardo')
                ->limit(self::LIMITE_LISTAS)
                ->get(),
        ];
    }

    /**
     * Cambia el nombre y el correo con el que se inicia sesión.
     *
     * @param  array{nombre_usuario: string, apaterno_usuario: string, amaterno_responsable?: ?string, correo_usuario: string}  $datos
     */
    public function actualizarDatos(array $datos): void
    {
        $this->cuenta()->update([
            'Nombre_Usuario' => $datos['nombre_usuario'],
            'APaterno_Usuario' => $datos['apaterno_usuario'],
            'AMaterno_Responsable' => $datos['amaterno_responsable'] ?? null,
            'Correo_Usuario' => $datos['correo_usuario'],
        ]);
    }

    public function correoActual(): string
    {
        return $this->cuenta()->Correo_Usuario;
    }

    public function verificarContrasena(string $contrasena): bool
    {
        return Hash::check($contrasena, $this->cuenta()->Contra_Usuario);
    }

    public function cambiarContrasena(string $nueva): void
    {
        $this->cuenta()->update(['Contra_Usuario' => $nueva]);
    }

    public function cambiarTamanoLetra(TamanoLetra $tamano): void
    {
        $this->cuenta()->update(['Tamano_Letra' => $tamano]);
    }

    /**
     * Guarda la nueva foto y borra la anterior.
     */
    public function cambiarFoto(string $ruta): void
    {
        $this->borrarArchivoFoto();
        $this->cuenta()->update(['Foto_Usuario' => $ruta]);
    }

    public function quitarFoto(): void
    {
        $this->borrarArchivoFoto();
        $this->cuenta()->update(['Foto_Usuario' => null]);
    }

    /**
     * Respuesta con la foto de perfil, o null si no hay foto.
     */
    public function respuestaFoto(): ?StreamedResponse
    {
        $foto = $this->cuenta()->Foto_Usuario;

        if (! $foto || ! Storage::disk(self::DISCO)->exists($foto)) {
            return null;
        }

        return Storage::disk(self::DISCO)->response($foto, headers: ['Cache-Control' => 'private, no-store']);
    }

    public function disco(): string
    {
        return self::DISCO;
    }

    public function carpetaFotos(): string
    {
        return self::CARPETA_FOTOS;
    }

    private function borrarArchivoFoto(): void
    {
        $actual = $this->cuenta()->Foto_Usuario;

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
