<!DOCTYPE html>
{{-- Tamaño de letra elegido en Ajustes de cuenta: todo el diseño usa rem, así que escala completo. --}}
<html lang="es" style="font-size: {{ auth()->user()?->tamanoLetra()->porcentaje() ?? 100 }}%">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Inventario') · Recursos Materiales</title>
    <link rel="icon" type="image/png" href="{{ asset('images/logo-itssmt.png') }}">
    @include('partials.tema-inicial')
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-fondo font-sans text-oscuro antialiased">
    @php
        $menu = [
            ['ruta' => 'inicio', 'patron' => 'inicio', 'texto' => 'Inicio'],
            ['ruta' => 'muebles.index', 'patron' => 'muebles.*', 'texto' => 'Muebles'],
            ['ruta' => 'movimientos.index', 'patron' => 'movimientos.*', 'texto' => 'Movimientos'],
            ['ruta' => 'resguardos.index', 'patron' => 'resguardos.*', 'texto' => 'Resguardos'],
            ['ruta' => 'ingresos.index', 'patron' => 'ingresos.*', 'texto' => 'Ingresos'],
            ['ruta' => 'areas.index', 'patron' => 'areas.*', 'texto' => 'Áreas'],
            ['ruta' => 'personas.index', 'patron' => 'personas.*', 'texto' => 'Personas'],
            ['ruta' => 'reportes.index', 'patron' => 'reportes.*', 'texto' => 'Reportes'],
            ['ruta' => 'inventario.index', 'patron' => 'inventario.*', 'texto' => 'Inventario'],
        ];
    @endphp

    <header class="bg-oscuro text-white">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-6">
            <div class="flex items-center gap-3">
                {{-- Menú de ajustes --}}
                <details id="menu-ajustes" class="group relative">
                    <summary class="flex size-10 cursor-pointer list-none items-center justify-center rounded-lg text-white/80 transition duration-150 ease-in-out hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none group-open:bg-white/15 group-open:text-white motion-reduce:transition-none [&::-webkit-details-marker]:hidden"
                             title="Ajustes" aria-label="Ajustes">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round" class="size-5 transition-transform duration-300 group-open:rotate-90 motion-reduce:transition-none" aria-hidden="true">
                            <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    </summary>
                    <div class="absolute top-full left-0 z-20 mt-2 w-64 overflow-hidden rounded-xl border border-slate-200 bg-white text-oscuro shadow-lg">
                        <div class="flex items-center gap-3 border-b border-slate-100 px-4 py-3">
                            <x-avatar :perfil="$perfilActual" class="size-10 text-sm" />
                            <div class="min-w-0 text-sm">
                                <p class="truncate font-semibold">{{ $perfilActual->nombre_completo }}</p>
                                <p class="truncate text-xs text-slate-500">{{ $perfilActual->correo_usuario }}</p>
                                @php($rolActual = auth()->user()->rol())
                                <span class="badge mt-1 {{ $rolActual->badgeClasses() }}">{{ $rolActual->label() }}</span>
                            </div>
                        </div>
                        <a href="{{ route('ajustes.index') }}" class="flex items-center gap-3 px-4 py-2.5 text-sm font-medium transition hover:bg-slate-50">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 text-institucional" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg>
                            Ajustes de cuenta
                        </a>
                        {{-- En modo claro ofrece «Modo oscuro» y en modo oscuro «Modo claro» --}}
                        <button type="button" data-cambiar-tema="menu"
                                class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium transition hover:bg-slate-50">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4 text-institucional dark:hidden" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden size-4 text-institucional dark:block" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2m-7.07-2.93 1.41-1.41m11.32-11.32 1.41-1.41M2 12h2m16 0h2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41"/></svg>
                            <span class="dark:hidden">Modo oscuro</span>
                            <span class="hidden dark:inline">Modo claro</span>
                        </button>
                        <form method="POST" action="{{ route('cerrar-sesion') }}" class="border-t border-slate-100">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-3 px-4 py-2.5 text-left text-sm font-medium text-guinda transition hover:bg-guinda/5">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                                Cerrar sesión
                            </button>
                        </form>
                    </div>
                </details>

                <a href="{{ route('inicio') }}" class="flex items-center gap-3">
                    {{-- Versión del escudo con el centro transparente, para que tome el color de la barra. --}}
                    <img src="{{ asset('images/logo-itssmt-barra.png') }}" alt="Instituto Tecnológico Superior de San Martín Texmelucan"
                         width="44" height="44" class="size-11 shrink-0">
                    <span>
                        <span class="block text-xs font-semibold tracking-widest text-lima uppercase">Inventario</span>
                        <span class="block text-lg leading-tight font-bold">Recursos Materiales</span>
                    </span>
                </a>
            </div>

            {{-- En teléfonos el menú se abre con este botón; en pantallas grandes siempre se ve. --}}
            <button type="button" data-boton-menu aria-controls="menu-principal" aria-expanded="false"
                    class="relative flex size-10 items-center justify-center rounded-lg text-white/80 transition duration-150 ease-in-out hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none aria-expanded:bg-white/15 aria-expanded:text-white motion-reduce:transition-none lg:hidden">
                <span class="sr-only">Abrir el menú</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-6" data-icono-abrir aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden size-6" data-icono-cerrar aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>
                @if ($cuentasPorAprobar > 0)
                    <span class="absolute -top-1 -right-1 inline-flex min-w-5 items-center justify-center rounded-full bg-dorado px-1 text-xs font-bold text-white" aria-hidden="true">{{ $cuentasPorAprobar }}</span>
                @endif
            </button>

            <nav id="menu-principal" data-menu-principal class="hidden w-full flex-col gap-1 border-t border-white/10 pt-3 lg:flex lg:w-auto lg:flex-row lg:flex-wrap lg:items-center lg:border-0 lg:pt-0" aria-label="Menú principal">
                @foreach ($menu as $item)
                    <a href="{{ route($item['ruta']) }}"
                       @class([
                           'rounded-lg px-4 py-2.5 text-base font-semibold transition lg:py-2 lg:text-sm duration-150 ease-in-out focus-visible:ring-2 focus-visible:ring-lima focus-visible:outline-none motion-reduce:transition-none',
                           'bg-white/15 text-white' => request()->routeIs($item['patron']),
                           'text-white/70 hover:bg-white/10 hover:text-white' => ! request()->routeIs($item['patron']),
                       ])
                       @if (request()->routeIs($item['patron'])) aria-current="page" @endif>
                        {{ $item['texto'] }}
                        @if ($item['ruta'] === 'personas.index' && $cuentasPorAprobar > 0)
                            <span class="ml-1 inline-flex min-w-5 items-center justify-center rounded-full bg-dorado px-1.5 text-xs font-bold text-white"
                                  title="Cuentas por aprobar">{{ $cuentasPorAprobar }}<span class="sr-only"> cuentas por aprobar</span></span>
                        @endif
                    </a>
                @endforeach
            </nav>
        </div>
        <div class="h-1 bg-lima"></div>
    </header>

    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6">
        <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold tracking-widest text-institucional uppercase">@yield('eyebrow')</p>
                <h1 class="mt-1 text-3xl font-bold text-oscuro">@yield('title')</h1>
                <div class="mt-2 h-1 w-16 rounded bg-lima"></div>
            </div>
            <div class="flex flex-wrap gap-2">
                @yield('actions')
            </div>
        </div>

        {{-- Aviso de éxito: se muestra como SweetAlert (resources/js/app.js); el texto queda para lectores de pantalla. --}}
        @if (session('status'))
            <div class="sr-only" role="status" data-alerta-exito>{{ session('status') }}</div>
        @endif

        @if (session('error'))
            <div class="mb-6 rounded-lg border-l-4 border-guinda bg-guinda/10 px-4 py-3 text-sm font-medium text-guinda" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="bg-oscuro text-white">
        <div class="h-1 bg-lima"></div>
        <div class="mx-auto max-w-7xl space-y-2 px-4 py-3 text-center text-sm sm:px-6">
            @include('partials.pie-legal')
            <p>© 2026 · Departamento de Recursos y Materiales</p>
        </div>
    </footer>

    @include('partials.banner-cookies')

    <script>
        (() => {
            const menus = document.querySelectorAll('details');
            document.addEventListener('click', (e) => { 
                menus.forEach(menu => {
                    if (!menu.contains(e.target)) menu.open = false; 
                });
            });
            document.addEventListener('keydown', (e) => { 
                if (e.key === 'Escape') {
                    menus.forEach(menu => menu.open = false);
                }
            });
        })();
    </script>
    @include('partials.asistente')

    @stack('scripts')
</body>
</html>