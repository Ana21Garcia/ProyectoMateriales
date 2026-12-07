<?php

namespace App\Enums;

use App\Models\FacturaMueble;

/**
 * Temas que responde el asistente de ayuda (preguntas básicas; lo demás está en el manual de usuario).
 *
 * Cada tema tiene palabras clave (sin acentos, en minúsculas) con un peso, una
 * respuesta y enlaces a las pantallas relacionadas.
 */
enum TemaAyuda: string
{
    case Resguardos = 'resguardos';
    case Reportes = 'reportes';
    case Archivos = 'archivos';
    case NoEditable = 'no_editable';
    case Inventario = 'inventario';
    case Ingresos = 'ingresos';
    case Perfil = 'perfil';
    case Saludo = 'saludo';

    /**
     * @return array<string, int>
     */
    public function palabrasClave(): array
    {
        return match ($this) {
            self::Resguardos => ['resguardo' => 3, 'resguarda' => 2, 'cuantos' => 1, 'a su cargo' => 2, 'a mi cargo' => 2, 'tiene' => 1, 'tengo' => 1],
            self::Reportes => ['reporte' => 3, 'generar' => 2, 'generador' => 3, 'descargar' => 1, 'excel' => 2, 'imprimir' => 2],
            self::Archivos => ['subir' => 3, 'archivo' => 2, 'foto' => 2, 'imagen' => 2, 'pdf' => 1, 'factura' => 2, 'recibo' => 2, 'formato' => 2, 'peso' => 2, 'tamano' => 2, 'mb' => 1, 'acepta' => 2, 'adjuntar' => 3],
            self::NoEditable => ['no puedo' => 3, 'no se puede' => 3, 'no me deja' => 3, 'editar' => 2, 'modificar' => 2, 'eliminar' => 2, 'borrar' => 2, 'bloquead' => 3, 'por que' => 1, 'desactivad' => 2],
            self::Inventario => ['inventario' => 3, 'existencia' => 3, 'pieza' => 2, 'agotado' => 3, 'stock' => 3],
            self::Ingresos => ['ingreso' => 3, 'aprobar' => 2, 'rechazar' => 2, 'alta' => 1, 'nuevo mueble' => 2],
            self::Perfil => ['contrasena' => 3, 'perfil' => 3, 'correo' => 2, 'iniciar sesion' => 2, 'usuario' => 1, 'mi nombre' => 2],
            self::Saludo => ['hola' => 2, 'buenos dias' => 2, 'buenas' => 2, 'ayuda' => 1, 'que puedes' => 2, 'gracias' => 2],
        };
    }

    public function respuesta(): string
    {
        $maximo = FacturaMueble::MAXIMO_POR_MUEBLE;
        $pesoMb = FacturaMueble::PESO_MAXIMO_KB / 1024;

        return match ($this) {
            self::Resguardos => "Para ver los resguardos de una persona:\n"
                ."1. Entra a Personas.\n"
                ."2. En su fila presiona el botón verde «Ver resguardos».\n"
                ."Ahí ves cuántos tiene y puedes generar su reporte.\n\n"
                .'También puedes preguntarme directamente, por ejemplo: «¿Cuántos resguardos tiene María López?».',
            self::Reportes => "Hay tres formas de generar reportes:\n"
                ."• Generador de reportes (menú Reportes): eliges Movimientos o Resguardos, el periodo, el estado, la persona y las columnas. Luego ves la vista previa o descargas en PDF o Excel. También puedes guardarlo con un nombre para volver a generarlo.\n"
                ."• Reporte general: en Movimientos o Resguardos marca las casillas de la tabla y usa «Reporte general» (PDF o Excel).\n"
                ."• Reporte individual: el botón de documento en cada fila descarga el PDF de ese registro.\n\n"
                .'Para el reporte de una persona: Personas › «Ver resguardos» › «Generar reporte de esta persona».',
            self::Archivos => "Archivos que acepta el sistema:\n"
                ."• Facturas de compra (Muebles e Ingresos): PDF o imagen (JPG, PNG, WEBP, GIF, BMP, TIFF, HEIC o AVIF). Máximo {$maximo} por mueble y {$pesoMb} MB cada una. Puedes arrastrarlas a la zona punteada o hacer clic para elegirlas.\n"
                ."• Foto del mueble en un resguardo: JPG, PNG o WEBP de hasta 4 MB.\n"
                ."• Foto de perfil: JPG, PNG o WEBP de hasta 2 MB (Ajustes de cuenta › Editar perfil).\n\n"
                .'No se aceptan SVG, Word ni otros formatos. Si un archivo pesa de más o ya no quedan lugares, el formulario te avisa antes de enviarlo.',
            self::NoEditable => "Algunos datos no se pueden cambiar para conservar el historial:\n"
                ."• Movimientos completados, rechazados o de baja: ya son historial; no se editan ni se eliminan.\n"
                ."• Ingresos aprobados o rechazados: ya fueron revisados.\n"
                ."• Estado de un mueble dado de baja o en revisión: lo asigna un movimiento de baja o la revisión de su ingreso.\n"
                ."• Inventario: es solo de consulta; cambia cuando modificas un mueble o un resguardo.\n"
                ."• Muebles o áreas con resguardos, movimientos o ingresos: no se eliminan. Al mueble regístrale un movimiento de baja; el área márcala como Inactiva.\n"
                ."• Resguardos de otra persona: solo ves y editas los que tú registraste.\n"
                .'• Tu correo: para cambiarlo se pide tu contraseña actual.',
            self::Inventario => "El inventario es solo de consulta: muestra cada mueble con su área, sus piezas y su resguardo activo.\n"
                ."Se actualiza solo cuando registras o modificas un mueble o un resguardo, y cuando se aprueba un ingreso o se completa una baja.\n\n"
                ."Estados:\n"
                ."• Disponible: tiene piezas y no tiene resguardo activo.\n"
                ."• En resguardo: tiene un resguardo activo.\n"
                ."• Agotado: tiene 0 piezas.\n"
                ."• Baja: el mueble se dio de baja.\n\n"
                .'Las piezas se cambian al editar el mueble.',
            self::Ingresos => "Para dar de alta un mueble nuevo usa Ingresos › «Nuevo ingreso». Ahí capturas los datos del mueble, los de la compra y puedes subir la factura o el recibo.\n"
                ."El ingreso queda «Pendiente de aprobación». Al abrirlo puedes:\n"
                ."• Aprobarlo: el mueble pasa a «Bueno» y entra al inventario.\n"
                ."• Rechazarlo: el mueble se marca como baja.\n\n"
                .'Una vez revisado, el ingreso ya no cambia.',
            self::Perfil => "En Ajustes de cuenta (el engrane del menú) ves tu perfil y tus pendientes.\n"
                ."Con «Editar perfil» puedes cambiar:\n"
                ."• Tu foto.\n"
                ."• Tu nombre.\n"
                ."• El correo con el que inicias sesión (pide tu contraseña actual).\n"
                ."• Tu contraseña: mínimo 8 caracteres, con mayúscula, número y carácter especial.\n\n"
                .'Si olvidaste la contraseña, usa «¿Olvidaste tu contraseña?» en la pantalla de inicio de sesión.',
            self::Saludo => "¡Hola! Soy el asistente de ayuda. Puedo orientarte con cosas básicas:\n"
                ."• Cuántos resguardos tiene una persona.\n"
                ."• Cómo generar reportes.\n"
                ."• Qué archivos puedes subir.\n"
                ."• Por qué no se pueden editar algunos datos.\n\n"
                .'Para lo demás, consulta el manual de usuario.',
        };
    }

    /**
     * @return list<array{texto: string, ruta: string, parametros?: array<string, mixed>}>
     */
    public function enlaces(): array
    {
        return match ($this) {
            self::Resguardos => [['texto' => 'Ir a Personas', 'ruta' => 'personas.index'], ['texto' => 'Ir a Resguardos', 'ruta' => 'resguardos.index']],
            self::Reportes => [['texto' => 'Abrir el generador de reportes', 'ruta' => 'reportes.index']],
            self::Archivos => [['texto' => 'Ir a Muebles', 'ruta' => 'muebles.index'], ['texto' => 'Nuevo ingreso', 'ruta' => 'ingresos.create']],
            self::NoEditable => [],
            self::Inventario => [['texto' => 'Ver el inventario', 'ruta' => 'inventario.index']],
            self::Ingresos => [['texto' => 'Nuevo ingreso', 'ruta' => 'ingresos.create'], ['texto' => 'Ingresos pendientes', 'ruta' => 'ingresos.index', 'parametros' => ['estado' => 'Pendiente']]],
            self::Perfil => [['texto' => 'Editar mi perfil', 'ruta' => 'ajustes.editar']],
            self::Saludo => [],
        };
    }

    /**
     * Preguntas de ejemplo que se ofrecen como botones.
     *
     * @return list<string>
     */
    public static function sugerencias(): array
    {
        return [
            '¿Cuántos resguardos tengo?',
            '¿Cómo genero un reporte?',
            '¿Qué archivos puedo subir?',
            '¿Por qué no puedo editar un registro?',
        ];
    }
}
