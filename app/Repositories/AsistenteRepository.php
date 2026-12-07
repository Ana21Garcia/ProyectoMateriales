<?php

namespace App\Repositories;

use App\Enums\EstadoResguardo;
use App\Enums\TemaAyuda;
use App\Models\Resguardo;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Asistente de ayuda por reglas: reconoce el tema de la pregunta por palabras clave
 * y, si preguntan por los resguardos de una persona, los cuenta en la base.
 *
 * No usa servicios externos: funciona sin internet y no envía datos fuera del sistema.
 */
class AsistenteRepository
{
    /**
     * Palabras que indican que la persona pregunta por sí misma.
     */
    private const PALABRAS_PROPIAS = ['mis', 'tengo', 'yo', 'mi cargo', 'mios', 'mi nombre'];

    /**
     * @return array{mensaje: string, enlaces: list<array{texto: string, url: string}>, sugerencias: list<string>}
     */
    public function responder(string $pregunta): array
    {
        $texto = $this->normalizar($pregunta);
        $tema = $this->tema($texto);

        if ($tema === TemaAyuda::Resguardos || str_contains($texto, 'resguard')) {
            $respuesta = $this->resguardosDePersona($texto);

            if ($respuesta) {
                return $respuesta;
            }
        }

        if (! $tema) {
            return $this->armar(
                "No entendí bien tu pregunta. Puedo ayudarte con cosas básicas como las de abajo.\n"
                .'Para temas más completos, consulta el manual de usuario.',
            );
        }

        return $this->armar($tema->respuesta(), $this->urls($tema->enlaces()));
    }

    /**
     * Tema con más coincidencias de palabras clave, o null si no hay ninguna.
     */
    private function tema(string $texto): ?TemaAyuda
    {
        $mejor = null;
        $mejorPuntaje = 0;

        foreach (TemaAyuda::cases() as $tema) {
            $puntaje = 0;

            foreach ($tema->palabrasClave() as $palabra => $peso) {
                if ($this->contiene($texto, $palabra)) {
                    $puntaje += $peso;
                }
            }

            if ($puntaje > $mejorPuntaje) {
                $mejor = $tema;
                $mejorPuntaje = $puntaje;
            }
        }

        return $mejor;
    }

    /**
     * Cuenta los resguardos de la persona mencionada (o del propio usuario).
     * Respeta la regla del módulo: solo cuenta los resguardos que registró quien pregunta.
     *
     * @return array{mensaje: string, enlaces: list<array{texto: string, url: string}>, sugerencias: list<string>}|null
     */
    private function resguardosDePersona(string $texto): ?array
    {
        $candidatos = $this->personasMencionadas($texto);

        if ($candidatos->count() > 1) {
            return $this->armar(
                "Encontré a varias personas con ese nombre. ¿A cuál te refieres?\n"
                .$candidatos->take(5)->map(fn (Usuario $persona) => '• '.$persona->nombreCompleto())->implode("\n"),
                sugerencias: $candidatos->take(3)->map(fn (Usuario $persona) => "¿Cuántos resguardos tiene {$persona->nombreCompleto()}?")->all(),
            );
        }

        $persona = $candidatos->first();
        $esPropia = false;

        if (! $persona && collect(self::PALABRAS_PROPIAS)->contains(fn (string $palabra) => $this->contiene($texto, $palabra))) {
            $persona = Auth::user();
            $esPropia = true;
        }

        if (! $persona instanceof Usuario) {
            return null;
        }

        $resguardos = Resguardo::query()
            ->registradosPor((int) Auth::id())
            ->where('Id_Usuario', $persona->Id_Usuario);
        $total = (clone $resguardos)->count();
        $activos = $resguardos->where('Estado_Resguardo', EstadoResguardo::Activo->value)->count();

        $sujeto = $esPropia ? 'Tienes' : "{$persona->nombreCompleto()} tiene";
        $mensaje = $total === 0
            ? ($esPropia ? 'No tienes' : "{$persona->nombreCompleto()} no tiene").' resguardos entre los que tú registraste.'
            : "{$sujeto} {$activos} ".($activos === 1 ? 'resguardo activo' : 'resguardos activos')
                ." ({$total} en total) entre los que tú registraste.";

        return $this->armar(
            $mensaje."\n\nDesde su lista de resguardos puedes generar su reporte en PDF o Excel.",
            [
                ['texto' => $esPropia ? 'Ver mis resguardos' : 'Ver sus resguardos', 'url' => route('resguardos.index', ['persona' => $persona->Id_Usuario])],
                ['texto' => 'Generar su reporte', 'url' => route('reportes.index', ['modulo' => 'resguardos', 'persona' => $persona->Id_Usuario])],
            ],
        );
    }

    /**
     * Personas cuyo nombre o apellidos aparecen en la pregunta; si hay empate se devuelven todas.
     *
     * @return Collection<int, Usuario>
     */
    private function personasMencionadas(string $texto): Collection
    {
        $palabras = array_flip(explode(' ', $texto));

        $puntajes = Usuario::query()
            ->get(['Id_Usuario', 'Nombre_Usuario', 'APaterno_Usuario', 'AMaterno_Responsable'])
            ->map(function (Usuario $persona) use ($palabras) {
                $partes = array_filter(
                    explode(' ', $this->normalizar("{$persona->Nombre_Usuario} {$persona->APaterno_Usuario} {$persona->AMaterno_Responsable}")),
                    fn (string $parte) => mb_strlen($parte) >= 3,
                );

                return ['persona' => $persona, 'puntaje' => count(array_filter($partes, fn (string $parte) => isset($palabras[$parte])))];
            })
            ->filter(fn (array $dato) => $dato['puntaje'] > 0);

        $maximo = $puntajes->max('puntaje');

        return $puntajes->where('puntaje', $maximo)->pluck('persona')->values();
    }

    /**
     * Minúsculas, sin acentos ni signos, con un solo espacio entre palabras.
     */
    private function normalizar(string $texto): string
    {
        $limpio = preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii($texto)));

        return trim((string) $limpio);
    }

    /**
     * La palabra clave aparece al inicio de alguna palabra del texto («resguardo» en «resguardos»).
     */
    private function contiene(string $texto, string $palabra): bool
    {
        return (bool) preg_match('/\b'.preg_quote($palabra, '/').'/', $texto);
    }

    /**
     * @param  list<array{texto: string, ruta: string, parametros?: array<string, mixed>}>  $enlaces
     * @return list<array{texto: string, url: string}>
     */
    private function urls(array $enlaces): array
    {
        return array_map(fn (array $enlace) => [
            'texto' => $enlace['texto'],
            'url' => route($enlace['ruta'], $enlace['parametros'] ?? []),
        ], $enlaces);
    }

    /**
     * @param  list<array{texto: string, url: string}>  $enlaces
     * @param  list<string>|null  $sugerencias
     * @return array{mensaje: string, enlaces: list<array{texto: string, url: string}>, sugerencias: list<string>}
     */
    private function armar(string $mensaje, array $enlaces = [], ?array $sugerencias = null): array
    {
        return [
            'mensaje' => $mensaje,
            'enlaces' => $enlaces,
            'sugerencias' => $sugerencias ?? TemaAyuda::sugerencias(),
        ];
    }
}
