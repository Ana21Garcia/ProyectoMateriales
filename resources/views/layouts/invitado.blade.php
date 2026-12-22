<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · Recursos Materiales</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-itssmt.png') }}">
    @include('partials.tema-inicial')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-fondo font-sans text-oscuro antialiased">
    <div class="h-1 bg-lima"></div>

    <main class="flex flex-1 items-center justify-center px-4 py-10">
        <div class="w-full @yield('ancho', 'max-w-md')">
            <div class="mb-6 flex flex-col items-center gap-3 text-center">
                {{-- Fondo blanco para que el escudo se vea igual en modo claro y oscuro. --}}
                <img src="{{ asset('images/logo-itssmt.png') }}" alt="Instituto Tecnológico Superior de San Martín Texmelucan"
                     width="112" height="112" class="size-28 rounded-full bg-papel p-1 shadow-sm">
                <span>
                    <span class="block text-xs font-semibold tracking-widest text-institucional uppercase">Inventario</span>
                    <span class="block text-xl leading-tight font-bold">Recursos Materiales</span>
                </span>
            </div>

            <div class="card overflow-hidden">
                <div class="h-1 bg-institucional"></div>
                <div class="p-8">
                    <h1 class="text-2xl font-bold">@yield('title')</h1>
                    <p class="mt-1 text-sm text-slate-500">@yield('subtitle')</p>

                    @if (session('status'))
                        <div class="mt-5 rounded-lg border-l-4 border-lima bg-lima/20 px-4 py-3 text-sm font-medium text-oscuro" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    <div class="mt-6">
                        @yield('content')
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="bg-oscuro text-white">
        <div class="h-1 bg-lima"></div>
        <div class="space-y-2 px-4 py-3 text-center text-sm">
            @include('partials.pie-legal')
            <p>© 2026 · Departamento de Recursos y Materiales</p>
        </div>
    </footer>
    @include('partials.banner-cookies')
    @stack('scripts')
</body>
</html>
