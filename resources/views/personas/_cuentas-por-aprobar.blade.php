{{--
    Solicitudes de cuenta que ya verificaron su correo y esperan al administrador.
    Se usa en Personas y en Inicio.

    Variables:
      $porAprobar  Collection<int, Usuario>
      $roles       list<RolUsuario>
      $desdeInicio ?bool al aprobar o rechazar vuelve a Inicio en lugar de Personas.
--}}
@use('App\Enums\RolUsuario')
@if ($porAprobar->isNotEmpty())
    <section class="card mb-6 overflow-hidden border-l-4 border-dorado" aria-labelledby="titulo-por-aprobar">
        <div class="px-5 py-4">
            <h2 id="titulo-por-aprobar" class="text-lg font-bold">Cuentas por aprobar ({{ $porAprobar->count() }})</h2>
            <p class="text-sm text-slate-500">Estas personas verificaron su correo. Elige su rol y aprueba su cuenta para que puedan iniciar sesión; les avisaremos por correo.</p>
        </div>
        <ul class="divide-y divide-slate-100 border-t border-slate-100">
            @foreach ($porAprobar as $solicitud)
                <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $solicitud->nombreCompleto() }}</p>
                        <p class="text-sm text-slate-600">{{ $solicitud->Correo_Usuario }}{{ $solicitud->Area_adscripcion ? ' · '.$solicitud->Area_adscripcion : '' }}</p>
                    </div>
                    <form method="POST" action="{{ route('personas.aprobar', $solicitud->Id_Usuario) }}" class="flex items-center gap-2"
                          data-confirmar="guardar" data-confirmar-boton="Sí, aprobar" data-confirmar-titulo="¿Aprobar la cuenta de {{ $solicitud->nombreCompleto() }}?" data-confirmar-texto="Podrá iniciar sesión con el rol que elegiste y le avisaremos por correo.">
                        @csrf
                        @method('PATCH')
                        @if ($desdeInicio ?? false)
                            <input type="hidden" name="volver" value="inicio">
                        @endif
                        <select name="rol" class="form-input w-auto py-1.5 text-sm" aria-label="Rol para {{ $solicitud->nombreCompleto() }}">
                            @foreach ($roles as $rol)
                                <option value="{{ $rol->value }}" @selected($rol === RolUsuario::Resguardante)>{{ $rol->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn bg-lima px-3 py-1.5 text-sm text-oscuro hover:bg-lima/80 focus-visible:ring-lima">Aprobar</button>
                    </form>
                    <form method="POST" action="{{ route('personas.rechazar', $solicitud->Id_Usuario) }}"
                          data-confirmar="aviso" data-confirmar-boton="Sí, rechazar"
                          data-confirmar-titulo="¿Rechazar la solicitud de {{ $solicitud->nombreCompleto() }}?"
                          data-confirmar-texto="La solicitud se borrará y no podrá iniciar sesión. Le avisaremos por correo; si fue un error, podrá volver a crear su cuenta.">
                        @csrf
                        @method('DELETE')
                        @if ($desdeInicio ?? false)
                            <input type="hidden" name="volver" value="inicio">
                        @endif
                        <button type="submit" class="btn btn-danger px-3 py-1.5 text-sm">Rechazar</button>
                    </form>
                </li>
            @endforeach
        </ul>
    </section>
@endif
