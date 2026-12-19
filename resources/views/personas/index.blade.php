@extends('layouts.app')
@use('App\Enums\EstatusCuenta')

@section('eyebrow', 'Gestión de usuarios')
@section('title', 'Personas')

@section('actions')
    <a href="{{ route('personas.create') }}" class="btn btn-primary">+ Nueva persona</a>
@endsection

@section('content')
    @foreach (['rol', 'baja', 'cuenta'] as $campo)
        @error($campo)
            <div class="mb-4 rounded-lg border border-guinda/30 bg-guinda/5 px-4 py-3 text-sm font-semibold text-guinda" role="alert">{{ $message }}</div>
        @enderror
    @endforeach

    @cannot('administrar-roles')
        <p class="mb-4 text-sm text-slate-500">Solo un administrador puede cambiar el rol de una persona, aprobar cuentas nuevas o dar de baja.</p>
    @endcannot

    {{-- Cuentas creadas desde «Crear cuenta» que ya verificaron su correo --}}
    @include('personas._cuentas-por-aprobar')

    <div class="card">
        <div class="overflow-x-auto">
            <table class="min-w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs tracking-wide text-slate-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nombre</th>
                        <th class="px-4 py-3">Correo</th>
                        <th class="px-4 py-3">Área</th>
                        <th class="px-4 py-3">Rol</th>
                        <th class="px-4 py-3">Estatus</th>
                        <th class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($personas as $persona)
                        @php($estatus = $persona->estatusCuenta())
                        @php($rolActual = $persona->rol())
                        <tr @class(['hover:bg-slate-50', 'text-slate-500' => $estatus === EstatusCuenta::Inactivo])>
                            <td class="px-4 py-3 font-semibold">{{ $persona->nombreCompleto() }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $persona->Correo_Usuario }}</td>
                            <td class="px-4 py-3">{{ $persona->Area_adscripcion ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if (auth()->user()->can('administrar-roles') && $estatus === EstatusCuenta::Activo)
                                    <form method="POST" action="{{ route('personas.rol', $persona->Id_Usuario) }}" class="flex items-center gap-2"
                                          data-confirmar="guardar" data-confirmar-titulo="¿Deseas cambiar el rol de {{ $persona->nombreCompleto() }}?" data-confirmar-texto="Sus permisos cambian desde su siguiente acción en el sistema.">
                                        @csrf
                                        @method('PATCH')
                                        <select name="rol" class="form-input w-auto py-1.5 text-sm"
                                                aria-label="Rol de {{ $persona->nombreCompleto() }}">
                                            @foreach ($roles as $rol)
                                                <option value="{{ $rol->value }}" @selected($rolActual === $rol)>{{ $rol->label() }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="btn btn-secondary px-3 py-1.5 text-xs">Guardar</button>
                                    </form>
                                @else
                                    <span class="badge {{ $rolActual->badgeClasses() }}">{{ $rolActual->label() }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if ($estatus)
                                    <span class="badge {{ $estatus->badgeClasses() }}">{{ $estatus->label() }}</span>
                                @else
                                    {{ $persona->Estatus ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <x-boton-accion icono="resguardos" :href="route('resguardos.index', ['persona' => $persona->Id_Usuario])"
                                                    :etiqueta="'Ver los resguardos de '.$persona->nombreCompleto()" />

                                    @can('administrar-roles')
                                        @if ($estatus === EstatusCuenta::Activo && ! $persona->is(auth()->user()))
                                            <form method="POST" action="{{ route('personas.baja', $persona->Id_Usuario) }}"
                                                  data-confirmar="aviso" data-confirmar-boton="Sí, dar de baja"
                                                  data-confirmar-titulo="¿Estás seguro de dar de baja a {{ $persona->nombreCompleto() }}?"
                                                  data-confirmar-texto="Ya no podrá iniciar sesión y se cerrarán las sesiones que tenga abiertas. Sus muebles, resguardos y movimientos se conservan.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-danger px-3 py-1.5 text-xs">Dar de baja</button>
                                            </form>
                                        @elseif ($estatus === EstatusCuenta::Inactivo)
                                            <form method="POST" action="{{ route('personas.reactivar', $persona->Id_Usuario) }}"
                                                  data-confirmar="guardar" data-confirmar-boton="Sí, reactivar"
                                                  data-confirmar-titulo="¿Reactivar a {{ $persona->nombreCompleto() }}?"
                                                  data-confirmar-texto="Podrá volver a iniciar sesión con su correo y contraseña.">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn btn-secondary px-3 py-1.5 text-xs">Reactivar</button>
                                            </form>
                                        @endif
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center text-slate-500">No hay personas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $personas->links() }}
    </div>
@endsection
