<?php

namespace App\Http\Requests;

use App\Models\Usuario;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class IniciarSesionRequest extends FormRequest
{
    /**
     * Intentos fallidos permitidos antes de bloquear temporalmente el acceso.
     */
    private const MAX_INTENTOS = 5;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Solo se aceptan correos con formato válido y textos de largo razonable. Las
            // credenciales se comparan con consultas preparadas de Eloquent, así que un texto
            // como «' OR '1'='1» se busca tal cual y nunca se ejecuta como instrucción SQL.
            'correo' => ['required', 'string', 'email', 'max:120'],
            'contrasena' => ['required', 'string', 'max:72'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'correo.required' => 'Escribe tu correo electrónico.',
            'correo.email' => 'Escribe un correo electrónico válido.',
            'correo.max' => 'El correo no debe pasar de 120 caracteres.',
            'contrasena.required' => 'Escribe tu contraseña.',
            'contrasena.max' => 'La contraseña no debe pasar de 72 caracteres.',
        ];
    }

    /**
     * Valida las credenciales y abre la sesión, con límite de intentos por correo e IP.
     *
     * @throws ValidationException
     */
    public function autenticar(): void
    {
        $this->asegurarQueNoEsteBloqueado();

        $credenciales = [
            'Correo_Usuario' => $this->string('correo')->lower()->toString(),
            'password' => $this->string('contrasena')->toString(),
            'Estatus' => Usuario::ACTIVO,
        ];

        if (! Auth::attempt($credenciales)) {
            RateLimiter::hit($this->claveDeIntentos());

            throw ValidationException::withMessages([
                'correo' => $this->motivoSinAcceso($credenciales['Correo_Usuario'], $credenciales['password'])
                    ?? 'El correo o la contraseña no son correctos.',
            ]);
        }

        RateLimiter::clear($this->claveDeIntentos());
    }

    /**
     * Si la contraseña es correcta pero la cuenta no está activa (falta verificar el correo,
     * espera aprobación o fue dada de baja), se explica el motivo. Con una contraseña
     * incorrecta nunca se revela si el correo existe.
     */
    private function motivoSinAcceso(string $correo, string $contrasena): ?string
    {
        $usuario = Usuario::query()->where('Correo_Usuario', $correo)->first();

        if (! $usuario || ! Hash::check($contrasena, $usuario->getAuthPassword())) {
            return null;
        }

        return $usuario->estatusCuenta()?->motivoSinAcceso();
    }

    /**
     * @throws ValidationException
     */
    private function asegurarQueNoEsteBloqueado(): void
    {
        if (! RateLimiter::tooManyAttempts($this->claveDeIntentos(), self::MAX_INTENTOS)) {
            return;
        }

        event(new Lockout($this));

        $segundos = RateLimiter::availableIn($this->claveDeIntentos());

        throw ValidationException::withMessages([
            'correo' => 'Demasiados intentos. Vuelve a intentarlo en '.ceil($segundos / 60).' minuto(s).',
        ]);
    }

    private function claveDeIntentos(): string
    {
        return Str::transliterate(Str::lower($this->string('correo')).'|'.$this->ip());
    }
}
