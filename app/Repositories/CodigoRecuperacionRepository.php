<?php

namespace App\Repositories;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Códigos de 6 dígitos para recuperar la contraseña (tabla password_reset_tokens).
 *
 * El código se guarda cifrado como una contraseña, vence a los 15 minutos y
 * admite 5 intentos fallidos; después hay que pedir uno nuevo.
 */
class CodigoRecuperacionRepository
{
    public const MINUTOS_VIGENCIA = 15;

    public const SEGUNDOS_ENTRE_ENVIOS = 60;

    public const INTENTOS_MAXIMOS = 5;

    private const TABLA = 'password_reset_tokens';

    /**
     * Prefijo del contador de intentos fallidos (cada tipo de código lleva su propio contador).
     */
    protected const PREFIJO_INTENTOS = 'codigo-recuperacion';

    /**
     * Crea un código nuevo para el correo (reemplaza al anterior) y lo devuelve sin cifrar para enviarlo.
     */
    public function generar(string $correo): string
    {
        $codigo = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table(self::TABLA)->updateOrInsert(
            ['email' => $correo],
            ['token' => Hash::make($codigo), 'created_at' => now()],
        );

        RateLimiter::clear($this->claveIntentos($correo));

        return $codigo;
    }

    /**
     * Evita reenviar códigos seguidos al mismo correo.
     */
    public function enviadoRecientemente(string $correo): bool
    {
        $creado = DB::table(self::TABLA)->where('email', $correo)->value('created_at');

        return $creado !== null && Carbon::parse($creado)->gt(now()->subSeconds(self::SEGUNDOS_ENTRE_ENVIOS));
    }

    public function esValido(string $correo, string $codigo): bool
    {
        $registro = DB::table(self::TABLA)->where('email', $correo)->first();

        if (! $registro || Carbon::parse($registro->created_at)->lt(now()->subMinutes(self::MINUTOS_VIGENCIA))) {
            return false;
        }

        return Hash::check($codigo, $registro->token);
    }

    public function intentosAgotados(string $correo): bool
    {
        return RateLimiter::tooManyAttempts($this->claveIntentos($correo), self::INTENTOS_MAXIMOS);
    }

    /**
     * Cuenta un intento fallido y devuelve cuántos quedan. Al agotarse, el código se invalida.
     */
    public function registrarIntentoFallido(string $correo): int
    {
        RateLimiter::hit($this->claveIntentos($correo), self::MINUTOS_VIGENCIA * 60);

        $restantes = RateLimiter::remaining($this->claveIntentos($correo), self::INTENTOS_MAXIMOS);

        if ($restantes === 0) {
            $this->eliminar($correo);
        }

        return $restantes;
    }

    /**
     * Borra el código (ya usado o invalidado) y reinicia el contador de intentos.
     */
    public function eliminar(string $correo): void
    {
        DB::table(self::TABLA)->where('email', $correo)->delete();
    }

    public function limpiarIntentos(string $correo): void
    {
        RateLimiter::clear($this->claveIntentos($correo));
    }

    private function claveIntentos(string $correo): string
    {
        return static::PREFIJO_INTENTOS.':'.$correo;
    }
}
