{{--
    Hoja de etiquetas QR lista para imprimir (carta, 3 columnas de 6.5 × 4 cm).
    Siempre se muestra en modo claro: la etiqueta se imprime en negro sobre blanco
    para que el QR se lea bien.
--}}
<!DOCTYPE html>
<html lang="es" data-tema="claro">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiquetas QR · Recursos Materiales</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-itssmt.png') }}">
    @fonts
    @vite(['resources/css/app.css'])
    <style>
        @page { size: letter; margin: 1cm; }

        .etiqueta { width: 6.5cm; height: 4cm; break-inside: avoid; }
        .etiqueta svg { width: 2.9cm; height: 2.9cm; }
    </style>
</head>
<body class="bg-fondo font-sans text-oscuro antialiased print:bg-white">
    <div class="sticky top-0 z-10 border-b border-slate-200 bg-white shadow-sm print:hidden">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-3 px-4 py-3">
            <div>
                <p class="text-xs font-bold tracking-widest text-institucional uppercase">Muebles</p>
                <h1 class="text-xl font-bold">Etiquetas QR ({{ $etiquetas->count() }})</h1>
                <p class="text-sm text-slate-500">Al escanear el código se abre la ficha del mueble en el sistema.</p>
            </div>
            <div class="flex gap-2">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('muebles.index') }}" class="btn btn-secondary">← Volver</a>
                <a href="{{ route('muebles.etiquetas.pdf', ['ids' => $etiquetas->pluck('mueble.Id_Mueble')->all()]) }}" target="_blank" rel="noopener" class="btn btn-secondary">Abrir PDF</a>
                <button type="button" data-imprimir class="btn btn-primary">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    Imprimir
                </button>
            </div>
        </div>
    </div>

    <main class="mx-auto max-w-5xl px-4 py-6 print:p-0">
        <div class="flex flex-wrap gap-3 print:gap-2">
            @foreach ($etiquetas as $etiqueta)
                @php($mueble = $etiqueta['mueble'])
                <article class="etiqueta flex items-center gap-2 overflow-hidden rounded-md border border-dashed border-slate-400 bg-white p-2 text-black">
                    {{-- SVG generado en el servidor por CodigoQrRepository (solo trazos, sin datos del usuario). --}}
                    <div class="shrink-0" role="img" aria-label="Código QR del mueble {{ $mueble->Codigo_Mueble }}">{!! $etiqueta['svg'] !!}</div>
                    <div class="min-w-0 text-[9pt] leading-tight">
                        <p class="text-[6.5pt] font-bold tracking-widest uppercase">Recursos Materiales</p>
                        <p class="mt-1 text-[11pt] font-bold break-all">{{ $mueble->Codigo_Mueble ?? 'Sin código' }}</p>
                        <p class="mt-1 line-clamp-2 font-semibold">{{ $mueble->Nombre_Mueble }}</p>
                        <p class="mt-1 line-clamp-2 text-[7.5pt]">
                            {{ $mueble->area?->Nombre_Area ?? 'Sin área' }}{{ $mueble->area?->edificio ? ' · '.$mueble->area->edificio->Nombre_Edificio : '' }}
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    </main>

    <script>
        document.querySelector('[data-imprimir]').addEventListener('click', () => window.print());
    </script>
</body>
</html>
