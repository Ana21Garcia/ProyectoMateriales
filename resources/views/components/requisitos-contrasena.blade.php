{{--
    Lista de requisitos de la contraseña que se marca mientras se escribe.
    Uso: <x-requisitos-contrasena campo="contrasena" />
    La validación real está en App\Rules\ContrasenaSegura.
--}}
@props(['campo'])

<ul data-requisitos-de="{{ $campo }}" class="mt-2 grid gap-1 text-xs sm:grid-cols-2" aria-live="polite">
    @foreach ([
        'longitud' => 'Mínimo 8 caracteres',
        'mayuscula' => 'Una letra mayúscula',
        'numero' => 'Un número',
        'especial' => 'Un carácter especial ($ # @ ! %)',
    ] as $requisito => $texto)
        <li data-requisito="{{ $requisito }}" class="flex items-center gap-1.5 text-slate-500 transition-colors duration-150 motion-reduce:transition-none data-[cumple=true]:text-oscuro">
            <span class="flex size-4 items-center justify-center rounded-full border border-slate-300 text-[10px] leading-none transition-colors duration-150 motion-reduce:transition-none in-data-[cumple=true]:border-lima in-data-[cumple=true]:bg-lima" aria-hidden="true">
                <span class="hidden in-data-[cumple=true]:inline">✓</span>
            </span>
            <span>{{ $texto }}</span>
            <span class="sr-only" data-estado>: pendiente</span>
        </li>
    @endforeach
</ul>
