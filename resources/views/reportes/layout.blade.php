{{--
    Plantilla de los reportes PDF (DomPDF). DomPDF no usa Tailwind, así que
    los colores institucionales se escriben aquí directamente:
    oscuro #1f364a · institucional #386173 · lima #b8d87a · dorado #b38e5d · guinda #9d2449 · vino #621132
--}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo') · Recursos Materiales</title>
    <style>
        @page { margin: 110px 40px 60px 40px; }
        * { font-family: 'DejaVu Sans', sans-serif; }
        body { font-size: 10px; color: #1f364a; }

        header { position: fixed; top: -90px; left: 0; right: 0; height: 70px; border-bottom: 3px solid #b8d87a; }
        header .logo { float: left; width: 42px; height: 29px; padding-top: 13px; background: #1f364a; color: #b8d87a; font-weight: bold; font-size: 16px; text-align: center; line-height: 1; border-radius: 6px; }
        header .institucion { float: left; margin-left: 10px; }
        header .eyebrow { font-size: 8px; letter-spacing: 2px; color: #386173; font-weight: bold; text-transform: uppercase; }
        header .nombre { font-size: 15px; font-weight: bold; }
        header .meta { float: right; text-align: right; font-size: 8px; color: #64748b; line-height: 1.5; }

        footer { position: fixed; bottom: -40px; left: 0; right: 0; height: 24px; border-top: 1px solid #cbd5e1; font-size: 8px; color: #64748b; padding-top: 4px; }
        footer .pagina:after { content: "Página " counter(page); }

        h1 { font-size: 17px; margin: 0 0 2px; }
        .subtitulo { color: #64748b; margin: 0 0 14px; }
        h2 { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #386173; border-bottom: 1px solid #e2e8f0; padding-bottom: 3px; margin: 16px 0 6px; }

        table { width: 100%; border-collapse: collapse; }
        .tabla th { background: #1f364a; color: #fff; text-align: left; padding: 6px; font-size: 8.5px; text-transform: uppercase; letter-spacing: .5px; }
        .tabla td { padding: 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        .tabla tr:nth-child(even) td { background: #f3f6f8; }
        .tabla .secundario { color: #64748b; font-size: 8.5px; }

        .datos td { padding: 4px 6px; vertical-align: top; }
        .datos .etiqueta { width: 32%; color: #64748b; }
        .datos .valor { font-weight: bold; }

        .badge { display: inline-block; padding: 2px 7px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }
        .badge-en_curso { background: #e3ecf0; color: #386173; }
        .badge-completada, .badge-activo { background: #e9f3d6; color: #1f364a; }
        .badge-rechazada, .badge-cancelado { background: #f5dfe6; color: #9d2449; }
        .badge-baja { background: #ecdde3; color: #621132; }
        .badge-liberado { background: #f3ebe1; color: #8a6a40; }

        .folio { font-size: 20px; font-weight: bold; color: #386173; }
        .codigo { color: #b38e5d; font-weight: bold; }
        .resumen { margin-bottom: 12px; color: #64748b; }
        .resumen strong { color: #1f364a; }
        .caja { border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px; }

        .firmas { margin-top: 60px; }
        .firmas td { width: 33%; text-align: center; padding: 0 14px; vertical-align: top; }
        .firmas .linea { border-top: 1px solid #1f364a; padding-top: 4px; font-weight: bold; }
        .firmas .cargo { color: #64748b; font-size: 8.5px; }
    </style>
</head>
<body>
    <header>
        <div class="logo">RM</div>
        <div class="institucion">
            <div class="eyebrow">Inventario</div>
            <div class="nombre">Recursos Materiales</div>
            <div class="eyebrow" style="letter-spacing: 1px;">Departamento de Recursos y Materiales</div>
        </div>
        <div class="meta">
            Generado el {{ now()->format('d/m/Y \a \l\a\s H:i') }}<br>
            Por {{ $generadoPor?->nombreCompleto() }}
        </div>
    </header>

    <footer>
        <span>@yield('titulo') · Documento generado por el sistema de inventario</span>
        <span class="pagina" style="float: right;"></span>
    </footer>

    <main>
        @yield('contenido')
    </main>
</body>
</html>
