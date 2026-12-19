{{--
    Diseño común de los correos del sistema (código de verificación, recuperación de
    contraseña, cuenta por aprobar y cuenta aprobada).

    Variables:
      $escudo    bool muestra el escudo del instituto en el encabezado.
      $titulo    Encabezado del correo.
      $saludo    «Hola, Nombre Apellido».
      $parrafos  list<string> texto antes del código o de los detalles.
      $codigo    ?string código de 6 dígitos.
      $vigencia  ?string aviso de vencimiento del código.
      $detalles  array<string, string> datos en recuadro (Correo, Rol…).
      $boton     ?array{texto: string, url: string}
      $cierre    list<string> texto final.
      $nota      ?string aviso de seguridad en gris.

    Los correos no admiten hojas de estilo ni clases de Tailwind: los estilos van en línea
    con los colores institucionales. El escudo va incrustado en el correo (no se descarga
    del servidor local, que no se alcanza desde fuera de la red).
--}}
@php
    $logo = ! $escudo ? null : (isset($message) ? $message->embed(public_path('images/logo-itssmt.png')) : asset('images/logo-itssmt.png'));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title>{{ $titulo }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #eef1f5; font-family: 'Segoe UI', Arial, Helvetica, sans-serif; color: #1f364a;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color: #eef1f5;">
        <tr>
            <td align="center" style="padding: 32px 16px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 600px; background-color: #ffffff; border-radius: 14px; overflow: hidden;">
                    {{-- Encabezado --}}
                    <tr>
                        <td style="background-color: #1f364a; padding: 28px 32px;">
                            <table role="presentation" cellpadding="0" cellspacing="0">
                                <tr>
                                    @if ($logo)
                                        <td style="padding-right: 16px; vertical-align: middle;">
                                            <img src="{{ $logo }}" width="56" height="56" alt="ITSSMT"
                                                 style="display: block; width: 56px; height: 56px; border-radius: 50%; background-color: #ffffff; padding: 2px;">
                                        </td>
                                    @endif
                                    <td style="vertical-align: middle;">
                                        <p style="margin: 0; font-size: 12px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase; color: #b8d87a;">
                                            Sistema de inventario · Recursos Materiales
                                        </p>
                                        <h1 style="margin: 6px 0 0; font-size: 24px; line-height: 1.25; font-weight: bold; color: #ffffff;">{{ $titulo }}</h1>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr><td style="height: 4px; background-color: #b8d87a; line-height: 4px; font-size: 0;">&nbsp;</td></tr>

                    {{-- Cuerpo --}}
                    <tr>
                        <td style="padding: 32px; font-size: 15px; line-height: 1.6;">
                            <p style="margin: 0 0 16px; font-size: 17px; font-weight: bold;">{{ $saludo }}</p>

                            @foreach ($parrafos as $parrafo)
                                <p style="margin: 0 0 14px; color: #334155;">{{ $parrafo }}</p>
                            @endforeach

                            @if (! empty($codigo))
                                <p style="margin: 24px 0 8px; text-align: center;">
                                    <span style="display: inline-block; padding: 14px 28px; border: 2px dashed #386173; border-radius: 12px; background-color: #f1f6f8; font-family: Consolas, 'Courier New', monospace; font-size: 34px; font-weight: bold; letter-spacing: 10px; color: #1f364a;">{{ $codigo }}</span>
                                </p>
                                @if (! empty($vigencia))
                                    <p style="margin: 0 0 20px; text-align: center; font-size: 13px; color: #64748b;">{{ $vigencia }}</p>
                                @endif
                            @endif

                            @if (! empty($detalles))
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin: 8px 0 20px; border-left: 4px solid #b38e5d; background-color: #f8f5f0; border-radius: 6px;">
                                    @foreach ($detalles as $etiqueta => $valor)
                                        <tr>
                                            <td style="padding: {{ $loop->first ? '14px' : '4px' }} 16px {{ $loop->last ? '14px' : '4px' }}; font-size: 14px; color: #1f364a;">
                                                <span style="color: #64748b;">{{ $etiqueta }}:</span> <strong>{{ $valor }}</strong>
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            @if (! empty($boton))
                                <p style="margin: 24px 0; text-align: center;">
                                    <a href="{{ $boton['url'] }}" style="display: inline-block; padding: 12px 28px; border-radius: 8px; background-color: #386173; color: #ffffff; font-weight: bold; text-decoration: none;">{{ $boton['texto'] }}</a>
                                </p>
                            @endif

                            @foreach ($cierre as $linea)
                                <p style="margin: 0 0 12px; color: #334155;">{{ $linea }}</p>
                            @endforeach

                            @if (! empty($nota))
                                <p style="margin: 20px 0 0; font-size: 13px; color: #64748b;">{{ $nota }}</p>
                            @endif
                        </td>
                    </tr>

                    {{-- Pie --}}
                    <tr>
                        <td style="padding: 18px 32px; border-top: 1px solid #e2e8f0; background-color: #f8fafc; font-size: 12px; line-height: 1.5; color: #64748b;">
                            Departamento de Recursos y Materiales<br>
                            Instituto Tecnológico Superior de San Martín Texmelucan<br>
                            Este correo se envió automáticamente; no es necesario responderlo.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
