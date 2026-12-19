<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protección de la API local contra datos inyectados o manipulados:
 * - Solo acepta peticiones del mismo sitio (bloquea páginas externas que intenten usarla).
 * - Los datos se envían solo como JSON o como formulario con archivos.
 * - Rechaza nombres de campo extraños, estructuras demasiado anidadas y texto
 *   con codificación inválida; quita caracteres de control invisibles.
 * - Las respuestas siempre son JSON y no se guardan en el navegador.
 *
 * Las consultas a la base usan Eloquent con parámetros enlazados (sin SQL armado a mano)
 * y cada endpoint valida sus campos en un Form Request, así que solo llegan al
 * modelo los campos permitidos.
 */
class ProtegerApi
{
    /**
     * Tipos de contenido aceptados al enviar datos.
     */
    private const TIPOS_PERMITIDOS = ['application/json', 'multipart/form-data'];

    /**
     * Niveles de anidación permitidos (por ejemplo, columnas[] o facturas[]).
     */
    private const PROFUNDIDAD_MAXIMA = 3;

    /**
     * Nombres de campo: letras, números, guion y guion bajo.
     */
    private const PATRON_CAMPO = '/^[A-Za-z0-9_\-]{1,64}$/';

    /**
     * Caracteres de control invisibles (se conservan tabulador y saltos de línea).
     */
    private const CARACTERES_DE_CONTROL = '/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u';

    public function handle(Request $request, Closure $next): Response
    {
        // Así los errores (401, 404, 422…) siempre se responden en JSON.
        $request->headers->set('Accept', 'application/json');

        abort_unless($this->esDelMismoSitio($request), 403, 'Solo se aceptan peticiones desde el propio sistema.');

        abort_if(
            $this->enviaDatos($request) && ! $this->tipoDeContenidoPermitido($request),
            415,
            'Envía los datos como JSON (application/json) o como formulario con archivos (multipart/form-data).',
        );

        $request->query->replace($this->limpiar($request->query->all()));
        $request->request->replace($this->limpiar($request->request->all()));

        if ($request->isJson()) {
            $request->json()->replace($this->limpiar($request->json()->all()));
        }

        $response = $next($request);

        // Las demás cabeceras de seguridad las agrega CabecerasDeSeguridad (grupo web).
        $response->headers->set('Cache-Control', 'no-store, private, max-age=0');

        return $response;
    }

    /**
     * El navegador indica de qué página viene la petición; si es de otro sitio, se rechaza.
     */
    private function esDelMismoSitio(Request $request): bool
    {
        if ($request->headers->get('Sec-Fetch-Site') === 'cross-site') {
            return false;
        }

        $origen = $request->headers->get('Origin');

        return $origen === null || $origen === $request->getSchemeAndHttpHost();
    }

    private function enviaDatos(Request $request): bool
    {
        return in_array($request->getMethod(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            && ($request->getContent() !== '' || $request->request->count() > 0 || $request->files->count() > 0);
    }

    private function tipoDeContenidoPermitido(Request $request): bool
    {
        $tipo = strtolower(trim(strtok((string) $request->headers->get('Content-Type'), ';')));

        return in_array($tipo, self::TIPOS_PERMITIDOS, true);
    }

    /**
     * @param  array<array-key, mixed>  $datos
     * @return array<array-key, mixed>
     */
    private function limpiar(array $datos, int $nivel = 1): array
    {
        abort_if($nivel > self::PROFUNDIDAD_MAXIMA, 422, 'Los datos enviados tienen demasiados niveles.');

        $limpios = [];

        foreach ($datos as $campo => $valor) {
            abort_unless(is_int($campo) || preg_match(self::PATRON_CAMPO, $campo) === 1, 422, 'Uno de los campos enviados tiene un nombre no válido.');

            $limpios[$campo] = match (true) {
                is_array($valor) => $this->limpiar($valor, $nivel + 1),
                is_string($valor) => $this->limpiarTexto($valor),
                default => $valor,
            };
        }

        return $limpios;
    }

    private function limpiarTexto(string $texto): string
    {
        $limpio = preg_replace(self::CARACTERES_DE_CONTROL, '', $texto);

        // preg_replace con /u devuelve null si el texto no es UTF-8 válido.
        abort_if($limpio === null, 422, 'El texto enviado tiene caracteres no válidos.');

        return $limpio;
    }
}
