@extends('layouts.invitado')

@section('title', 'Términos y condiciones de uso')
@section('subtitle', 'Reglas para usar el sistema de inventario del Departamento de Recursos Materiales del ITSSMT.')
@section('ancho', 'max-w-3xl')

@section('content')
    <div class="space-y-8 text-sm leading-relaxed text-slate-700">
        <section>
            <h2 class="text-lg font-bold text-oscuro">1. Qué es este sistema</h2>
            <p class="mt-2">
                Es una herramienta interna del Instituto Tecnológico Superior de San Martín Texmelucan para controlar el inventario de
                bienes muebles: altas, resguardos, movimientos entre áreas, ingresos, bajas, facturas y reportes. Su uso es exclusivo
                para el personal autorizado y con fines institucionales.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">2. Información a la que accedes</h2>
            <p class="mt-2">Según tu rol, dentro del sistema puedes consultar o registrar:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>El catálogo de muebles del Instituto, su ubicación, estado, código, fotos y facturas.</li>
                <li>Los resguardos: qué bienes tiene a su cargo cada persona.</li>
                <li>Los movimientos y bajas de bienes entre áreas y edificios, y los ingresos de productos.</li>
                <li>Los datos básicos de otras personas usuarias (nombre, correo, área y rol), necesarios para asignar resguardos y validar movimientos.</li>
                <li>Reportes en PDF y Excel con esta información.</li>
            </ul>
            <p class="mt-2">
                Esta información es <strong>propiedad del Instituto</strong> y puede incluir datos personales de otras personas.
                Úsala solo para tus funciones; no la copies, publiques ni compartas fuera del Instituto.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">3. Tu cuenta</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Tu cuenta es personal e intransferible. Eres responsable de lo que se haga con ella.</li>
                <li>Debes registrar datos verdaderos y mantenerlos actualizados.</li>
                <li>Protege tu contraseña y cierra sesión al terminar, sobre todo en equipos compartidos.</li>
                <li>Una cuenta nueva solo se activa después de verificar el correo y de que un administrador la apruebe.</li>
            </ul>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">4. Usos no permitidos</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Intentar entrar con la cuenta de otra persona o a secciones que tu rol no permite.</li>
                <li>Intentar vulnerar la seguridad del sistema (por ejemplo, escribir instrucciones SQL o código en los campos, o automatizar intentos de acceso).</li>
                <li>Registrar información falsa, alterar o borrar registros sin autorización.</li>
                <li>Subir archivos con virus, contenido ajeno al inventario o que no te pertenezcan.</li>
                <li>Usar la información del sistema para fines personales, comerciales o ajenos al Instituto.</li>
            </ul>
            <p class="mt-2">
                Los intentos de acceso no autorizados se bloquean y pueden registrarse. El Instituto puede suspender la cuenta de quien
                incumpla estos términos, sin perjuicio de las responsabilidades administrativas o legales que correspondan.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">5. Historial de los registros</h2>
            <p class="mt-2">
                Para mantener un control confiable, los movimientos cerrados (completados, rechazados o bajas) no se pueden editar ni
                eliminar: son el historial del inventario. Cada registro guarda quién lo hizo y cuándo.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">6. Privacidad y seguridad</h2>
            <p class="mt-2">
                El tratamiento de tus datos personales y las medidas de seguridad del sistema se explican en el
                <a href="{{ route('legal.privacidad') }}" class="font-semibold text-institucional underline hover:text-oscuro">Aviso de privacidad y política de seguridad</a>.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">7. Disponibilidad y cambios</h2>
            <p class="mt-2">
                El sistema puede no estar disponible durante mantenimientos o fallas técnicas. Estos términos pueden actualizarse;
                los cambios se publicarán en esta página con su fecha de actualización.
            </p>
        </section>

        <section>
            <h2 class="text-lg font-bold text-oscuro">8. Aceptación</h2>
            <p class="mt-2">
                Al crear tu cuenta y marcar la casilla «He leído y acepto», confirmas que leíste y aceptas estos términos y el
                Aviso de privacidad. La fecha de tu aceptación queda registrada. Usar el sistema implica seguir estos términos.
            </p>
        </section>
    </div>

    @include('legal._volver')
@endsection
