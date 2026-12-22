@extends('layouts.invitado')

@section('title', 'Aviso de privacidad y política de seguridad')
@section('subtitle', 'Sistema de inventario del Departamento de Recursos Materiales del Instituto Tecnológico Superior de San Martín Texmelucan.')
@section('ancho', 'max-w-3xl')

@section('content')
    <div class="space-y-8 text-sm leading-relaxed text-slate-700">
        <nav aria-label="Contenido" class="rounded-lg bg-fondo p-4">
            <p class="font-semibold text-oscuro">En esta página</p>
            <ol class="mt-2 list-decimal space-y-1 pl-5">
                <li><a href="#responsable" class="text-institucional hover:underline">Responsable de tus datos</a></li>
                <li><a href="#datos" class="text-institucional hover:underline">Datos que se recaban</a></li>
                <li><a href="#finalidades" class="text-institucional hover:underline">Para qué se usan</a></li>
                <li><a href="#transferencias" class="text-institucional hover:underline">Con quién se comparten</a></li>
                <li><a href="#derechos" class="text-institucional hover:underline">Tus derechos (ARCO)</a></li>
                <li><a href="#seguridad" class="text-institucional hover:underline">Política de seguridad</a></li>
                <li><a href="#cookies" class="text-institucional hover:underline">Cookies</a></li>
                <li><a href="#cambios" class="text-institucional hover:underline">Cambios a este aviso</a></li>
            </ol>
        </nav>

        <section id="responsable" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">1. Responsable de tus datos</h2>
            <p class="mt-2">
                El Instituto Tecnológico Superior de San Martín Texmelucan (ITSSMT), a través del Departamento de Recursos Materiales,
                es responsable del tratamiento de los datos personales que se registran en este sistema, conforme a la Ley General de
                Protección de Datos Personales en Posesión de Sujetos Obligados y demás normas aplicables.
            </p>
        </section>

        <section id="datos" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">2. Datos que se recaban</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li><strong>Identificación:</strong> nombre, apellidos y área de adscripción.</li>
                <li><strong>Contacto:</strong> correo electrónico, para verificar tu cuenta, recuperar tu contraseña y enviarte avisos del sistema.</li>
                <li><strong>Acceso:</strong> tu contraseña, que se guarda cifrada (nadie, ni los administradores, puede leerla), y tu rol dentro del sistema.</li>
                <li><strong>Foto de perfil</strong> (opcional).</li>
                <li><strong>Registros de trabajo:</strong> muebles a tu cargo, resguardos, movimientos, ingresos, facturas y fotos que tú o un administrador registren, junto con la fecha y quién los registró.</li>
                <li><strong>Datos técnicos:</strong> la dirección IP desde la que te conectas, solo para limitar intentos fallidos de inicio de sesión, y las cookies descritas en la sección 7.</li>
            </ul>
            <p class="mt-2">No se solicitan datos personales sensibles (salud, origen étnico, creencias, datos financieros, etc.).</p>
        </section>

        <section id="finalidades" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">3. Para qué se usan</h2>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>Crear y administrar tu cuenta, y verificar tu identidad al iniciar sesión.</li>
                <li>Controlar el inventario de bienes muebles del Instituto: quién los tiene a resguardo, dónde están y qué movimientos tienen.</li>
                <li>Generar reportes, etiquetas QR y constancias de resguardo.</li>
                <li>Enviarte por correo códigos de verificación, avisos de aprobación de cuenta y avisos relacionados con el sistema.</li>
                <li>Proteger el sistema contra accesos no autorizados.</li>
            </ul>
            <p class="mt-2">Tus datos no se usan con fines comerciales ni publicitarios.</p>
        </section>

        <section id="transferencias" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">4. Con quién se comparten</h2>
            <p class="mt-2">
                Tus datos solo los consultan el personal autorizado del Instituto según su rol (por ejemplo, los administradores del
                Departamento de Recursos Materiales). No se venden ni se transfieren a terceros, salvo cuando lo requiera una autoridad
                competente conforme a la ley o en procesos de auditoría y fiscalización del propio Instituto.
            </p>
        </section>

        <section id="derechos" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">5. Tus derechos (ARCO)</h2>
            <p class="mt-2">
                Puedes <strong>acceder</strong> a tus datos, <strong>rectificarlos</strong> si son incorrectos, pedir su <strong>cancelación</strong>
                u <strong>oponerte</strong> a su uso. Parte de tus datos (nombre, foto y contraseña) puedes corregirlos tú en «Ajustes de cuenta».
                Para lo demás, acude al Departamento de Recursos Materiales o a la Unidad de Transparencia del Instituto.
            </p>
            <p class="mt-2">
                Los registros de inventario (resguardos y movimientos cerrados) forman parte del historial del Instituto y deben conservarse
                durante los plazos que marcan las normas de archivo; por eso pueden no eliminarse aunque se dé de baja tu cuenta.
            </p>
        </section>

        <section id="seguridad" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">6. Política de seguridad</h2>
            <p class="mt-2">Para proteger tu información, el sistema aplica estas medidas:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li><strong>Contraseñas cifradas</strong> con un algoritmo de un solo sentido; se exigen contraseñas seguras (mínimo 8 caracteres, con una mayúscula, un número y un carácter especial).</li>
                <li><strong>Protección contra inyección SQL:</strong> todas las consultas a la base de datos usan parámetros preparados, así que un texto escrito en un campo nunca se ejecuta como instrucción.</li>
                <li><strong>Límite de intentos:</strong> después de 5 intentos fallidos de inicio de sesión, el acceso se bloquea temporalmente.</li>
                <li><strong>Verificación por correo</strong> y <strong>aprobación de un administrador</strong> antes de activar una cuenta nueva.</li>
                <li><strong>Permisos por rol:</strong> cada persona solo puede hacer lo que su rol le permite.</li>
                <li><strong>Protección de formularios</strong> con un código único por sesión (CSRF), para que otras páginas no puedan enviar datos en tu nombre.</li>
                <li><strong>Protección contra código malicioso:</strong> el texto que se muestra en pantalla se limpia para que no pueda ejecutar programas (XSS), y el sistema no puede mostrarse dentro de otras páginas.</li>
                <li><strong>Sesión protegida:</strong> la cookie de sesión va cifrada, no es accesible desde JavaScript y la sesión se cierra tras un tiempo sin actividad. Tras cerrar sesión, las páginas no pueden verse con el botón «Atrás».</li>
                <li><strong>Archivos privados:</strong> facturas y fotos se guardan fuera del acceso público y solo se muestran a personas con sesión iniciada.</li>
            </ul>
            <p class="mt-2 font-semibold text-oscuro">Tú también ayudas a proteger el sistema:</p>
            <ul class="mt-2 list-disc space-y-1 pl-5">
                <li>No compartas tu contraseña ni la anotes a la vista.</li>
                <li>Cierra sesión al terminar, sobre todo en computadoras compartidas.</li>
                <li>Si sospechas que alguien usó tu cuenta, cambia tu contraseña y avisa al Departamento de Recursos Materiales.</li>
            </ul>
        </section>

        <section id="cookies" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">7. Cookies</h2>
            <p class="mt-2">Las cookies son pequeños archivos que el navegador guarda para que el sistema funcione. Este sistema usa:</p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full min-w-[32rem] border-collapse text-left">
                    <thead>
                        <tr class="border-b-2 border-institucional text-oscuro">
                            <th scope="col" class="py-2 pr-3 font-semibold">Cookie</th>
                            <th scope="col" class="py-2 pr-3 font-semibold">Tipo</th>
                            <th scope="col" class="py-2 font-semibold">Para qué sirve</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs">Sesión del sistema</td>
                            <td class="py-2 pr-3">Necesaria</td>
                            <td class="py-2">Mantiene tu sesión iniciada. Se borra al cerrar sesión o tras un tiempo sin actividad.</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs">XSRF-TOKEN</td>
                            <td class="py-2 pr-3">Necesaria</td>
                            <td class="py-2">Protege los formularios contra envíos desde otras páginas.</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs">consentimiento_cookies</td>
                            <td class="py-2 pr-3">Necesaria</td>
                            <td class="py-2">Recuerda si aceptaste o rechazaste las cookies (dura un año).</td>
                        </tr>
                        <tr>
                            <td class="py-2 pr-3 font-mono text-xs">tema</td>
                            <td class="py-2 pr-3">Preferencias</td>
                            <td class="py-2">Recuerda si elegiste modo claro u oscuro en este navegador.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-3">
                Si <strong>rechazas</strong> las cookies, solo se usan las necesarias (sin ellas no es posible iniciar sesión) y no se guardan tus
                preferencias. No usamos cookies de publicidad ni de rastreo. Puedes cambiar tu elección cuando quieras:
            </p>
            <button type="button" data-preferencias-cookies class="btn btn-primary mt-3">Cambiar mis preferencias de cookies</button>
        </section>

        <section id="cambios" class="scroll-mt-6">
            <h2 class="text-lg font-bold text-oscuro">8. Cambios a este aviso</h2>
            <p class="mt-2">
                Cualquier cambio a este aviso se publicará en esta misma página, con su fecha de actualización.
            </p>
        </section>
    </div>

    @include('legal._volver')
@endsection
