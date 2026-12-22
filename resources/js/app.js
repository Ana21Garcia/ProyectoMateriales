import { avisarExito, confirmar } from './alertas';
import { iniciarAvisoDeCookies } from './cookies';
import { asignarArchivos, reducirImagen } from './imagenes';
import { iniciarAsistente } from './asistente';
import { iniciarTema } from './tema';
import { iniciarZonasDeArchivos } from './zona-archivos';

/**
 * Confirmación con SweetAlert antes de enviar un formulario.
 *
 * Se activa con atributos en el <form> o en el botón que lo envía:
 *   data-confirmar="registrar" | "guardar" | "eliminar" | "aviso"
 *   data-confirmar-titulo="¿Eliminar este movimiento?"   (opcional)
 *   data-confirmar-texto="Esta acción no se puede deshacer." (opcional)
 *   data-confirmar-boton="Sí, dar de baja"                (opcional)
 */
const confirmaciones = {
    eliminar: {
        icon: 'warning',
        titulo: '¿Estás seguro de eliminar la información?',
        texto: 'Esta acción no se puede deshacer.',
        boton: 'Sí, eliminar',
        clase: 'btn btn-danger',
        enfocarCancelar: true,
    },
    registrar: {
        icon: 'question',
        titulo: '¿Deseas guardar el registro?',
        texto: 'Revisa que los datos sean correctos antes de guardar.',
        boton: 'Sí, guardar',
        clase: 'btn btn-primary',
        enfocarCancelar: false,
    },
    guardar: {
        icon: 'question',
        titulo: '¿Estás seguro de guardar los cambios?',
        texto: 'La información se actualizará con los datos que capturaste.',
        boton: 'Sí, guardar',
        clase: 'btn btn-primary',
        enfocarCancelar: false,
    },
    aviso: {
        icon: 'warning',
        titulo: '¿Deseas continuar?',
        texto: '',
        boton: 'Sí, continuar',
        clase: 'btn btn-danger',
        enfocarCancelar: true,
    },
};

/**
 * Marca en vivo los requisitos de la contraseña (<x-requisitos-contrasena>).
 * Deben coincidir con App\Rules\ContrasenaSegura.
 */
const requisitosContrasena = {
    longitud: (valor) => [...valor].length >= 8,
    mayuscula: (valor) => /\p{Lu}/u.test(valor),
    numero: (valor) => /\d/.test(valor),
    especial: (valor) => /[^\p{L}\p{N}\s]/u.test(valor),
};

document.querySelectorAll('[data-requisitos-de]').forEach((lista) => {
    const campo = document.getElementById(lista.dataset.requisitosDe);

    if (!campo) {
        return;
    }

    const actualizar = () => {
        lista.querySelectorAll('[data-requisito]').forEach((elemento) => {
            const cumple = requisitosContrasena[elemento.dataset.requisito](campo.value);
            elemento.dataset.cumple = String(cumple);
            elemento.querySelector('[data-estado]').textContent = cumple ? ': cumplido' : ': pendiente';
        });
    };

    campo.addEventListener('input', actualizar);
    actualizar();
});

/**
 * Selección de registros para el reporte general (partials/reporte-seleccion).
 * Las casillas de la tabla usan form="<id del formulario>" y name="ids[]".
 */
document.querySelectorAll('[data-reporte-seleccion]').forEach((formulario) => {
    const casillas = () => [...document.querySelectorAll(`input[name="ids[]"][form="${formulario.id}"]`)];
    const todas = document.querySelector(`[data-seleccionar-todos="${formulario.id}"]`);
    const botones = formulario.querySelectorAll('[data-boton-reporte]');
    const contador = formulario.querySelector('[data-contador]');

    const actualizar = () => {
        const marcadas = casillas().filter((casilla) => casilla.checked).length;
        contador.textContent = marcadas;
        botones.forEach((boton) => { boton.disabled = marcadas === 0; });

        if (todas) {
            todas.checked = marcadas > 0 && marcadas === casillas().length;
            todas.indeterminate = marcadas > 0 && marcadas < casillas().length;
        }
    };

    casillas().forEach((casilla) => casilla.addEventListener('change', actualizar));
    todas?.addEventListener('change', () => {
        casillas().forEach((casilla) => { casilla.checked = todas.checked; });
        actualizar();
    });

    actualizar();
});

document.addEventListener('submit', async (evento) => {
    const formulario = evento.target;
    const boton = evento.submitter;
    const origen = boton?.dataset.confirmar ? boton : formulario;
    const tipo = origen.dataset?.confirmar;

    if (!tipo || formulario.dataset.confirmado === '1') {
        return;
    }

    evento.preventDefault();

    const config = confirmaciones[tipo] ?? confirmaciones.aviso;
    const confirmado = await confirmar({
        icono: config.icon,
        titulo: origen.dataset.confirmarTitulo ?? config.titulo,
        texto: origen.dataset.confirmarTexto ?? config.texto,
        boton: origen.dataset.confirmarBoton ?? config.boton,
        clase: config.clase,
        enfocarCancelar: config.enfocarCancelar,
    });

    if (confirmado) {
        formulario.dataset.confirmado = '1';
        formulario.requestSubmit(boton ?? undefined);
    }
});

/**
 * Fotos sueltas (perfil y resguardo): se reducen antes de enviarse y se muestra cuál quedó elegida.
 * <input type="file" data-foto-reducible data-nombre-foto="id-del-texto">
 */
document.querySelectorAll('input[type="file"][data-foto-reducible]').forEach((campo) => {
    const nombre = document.getElementById(campo.dataset.nombreFoto);
    const botones = () => [...(campo.form?.querySelectorAll('[type="submit"]') ?? [])];

    const mostrar = (texto) => {
        if (!nombre) {
            return;
        }

        nombre.textContent = texto;
        nombre.classList.toggle('hidden', texto === '');
    };

    campo.addEventListener('change', async () => {
        const archivo = campo.files[0];

        if (!archivo) {
            mostrar('');

            return;
        }

        botones().forEach((boton) => { boton.disabled = true; });
        mostrar('Preparando la foto…');

        const reducida = await reducirImagen(archivo);
        const final = reducida !== archivo && asignarArchivos(campo, [reducida]) ? reducida : archivo;

        mostrar(`✓ Foto elegida: ${final.name} (${pesoLegible(final.size)})`);
        botones().forEach((boton) => { boton.disabled = false; });
    });
});

function pesoLegible(bytes) {
    return bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1).replace(/\.0$/, '')} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}

/**
 * Menú de categoría (<x-campo-categoria>): elegir una opción llena el campo «categoria»;
 * «Otra categoría…» muestra el campo para escribirla.
 */
document.querySelectorAll('[data-campo-categoria]').forEach((contenedor) => {
    const opcion = contenedor.querySelector('[data-opcion]');
    const otra = contenedor.querySelector('[data-otra]');
    const campo = otra.querySelector('input');

    const reflejar = ({ enfocar = false } = {}) => {
        const escribir = opcion.value === '__otra';

        otra.hidden = !escribir;
        campo.required = escribir;
        opcion.required = true;

        if (escribir) {
            if (enfocar) {
                campo.value = '';
                campo.focus();
            }
        } else {
            campo.value = opcion.value;
        }
    };

    opcion.addEventListener('change', () => reflejar({ enfocar: true }));
    reflejar();
});

/**
 * Botón para mostrar u ocultar una contraseña: <button data-ver-contrasena="id-del-campo">.
 */
document.querySelectorAll('[data-ver-contrasena]').forEach((boton) => {
    const campo = document.getElementById(boton.dataset.verContrasena);

    if (!campo) {
        return;
    }

    boton.addEventListener('click', () => {
        const mostrar = campo.type === 'password';
        const texto = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';

        campo.type = mostrar ? 'text' : 'password';
        boton.setAttribute('aria-pressed', String(mostrar));
        boton.title = texto;
        boton.querySelector('[data-texto]').textContent = texto;
        boton.querySelector('[data-icono-mostrar]').classList.toggle('hidden', mostrar);
        boton.querySelector('[data-icono-ocultar]').classList.toggle('hidden', !mostrar);
        campo.focus();
    });
});

/**
 * Menú principal en teléfonos: el botón de tres líneas lo abre y lo cierra.
 */
const botonMenu = document.querySelector('[data-boton-menu]');
const menuPrincipal = document.querySelector('[data-menu-principal]');

botonMenu?.addEventListener('click', () => {
    const abierto = botonMenu.getAttribute('aria-expanded') !== 'true';
    botonMenu.setAttribute('aria-expanded', String(abierto));
    botonMenu.querySelector('.sr-only').textContent = abierto ? 'Cerrar el menú' : 'Abrir el menú';
    botonMenu.querySelector('[data-icono-abrir]').classList.toggle('hidden', abierto);
    botonMenu.querySelector('[data-icono-cerrar]').classList.toggle('hidden', !abierto);
    menuPrincipal.classList.toggle('hidden', !abierto);
    menuPrincipal.classList.toggle('flex', abierto);
});

/**
 * Aviso de espera al enviar un formulario: en el teléfono, subir fotos o guardar puede tardar
 * unos segundos y sin aviso parece que la página se trabó. También evita enviarlo dos veces.
 * No aparece en búsquedas (GET), en PDF que se abren en otra pestaña ni en descargas de Excel.
 */
function mostrarEspera(texto) {
    let espera = document.getElementById('aviso-espera');

    if (!espera) {
        espera = document.createElement('div');
        espera.id = 'aviso-espera';
        espera.setAttribute('role', 'status');
        espera.setAttribute('aria-live', 'assertive');
        espera.className = 'fixed inset-0 z-[70] flex items-center justify-center bg-oscuro/40 p-6 backdrop-blur-[2px]';

        const tarjeta = document.createElement('div');
        tarjeta.className = 'flex items-center gap-3 rounded-xl bg-superficie px-5 py-4 text-oscuro shadow-xl';

        const giro = document.createElement('span');
        giro.className = 'size-6 shrink-0 animate-spin rounded-full border-[3px] border-institucional/25 border-t-institucional motion-reduce:animate-none';
        giro.setAttribute('aria-hidden', 'true');

        const mensaje = document.createElement('span');
        mensaje.className = 'font-semibold';
        mensaje.dataset.mensaje = '';

        tarjeta.append(giro, mensaje);
        espera.append(tarjeta);
        document.body.append(espera);
    }

    espera.querySelector('[data-mensaje]').textContent = texto;
    espera.hidden = false;
}

document.addEventListener('submit', (evento) => {
    if (evento.defaultPrevented) {
        return;
    }

    const formulario = evento.target;
    const boton = evento.submitter;
    const metodo = (boton?.getAttribute('formmethod') ?? formulario.getAttribute('method') ?? 'get').toLowerCase();
    const destino = boton?.getAttribute('formtarget') ?? formulario.getAttribute('target');

    if (metodo !== 'post' || destino === '_blank' || boton?.hasAttribute('data-descarga') || formulario.hasAttribute('data-sin-espera')) {
        return;
    }

    mostrarEspera(formulario.enctype === 'multipart/form-data' ? 'Subiendo la información, no cierres esta página…' : 'Un momento…');
});

// Al regresar con el botón «Atrás» del navegador la página puede venir de la memoria: se quita el aviso.
window.addEventListener('pageshow', (evento) => {
    if (evento.persisted) {
        document.getElementById('aviso-espera')?.setAttribute('hidden', '');
        document.querySelectorAll('form[data-confirmado]').forEach((formulario) => { delete formulario.dataset.confirmado; });
    }
});

/**
 * Mensaje de éxito que deja el servidor tras guardar, editar o eliminar (session('status')).
 */
const alertaExito = document.querySelector('[data-alerta-exito]');

if (alertaExito?.textContent.trim()) {
    avisarExito(alertaExito.textContent.trim());
}

iniciarTema();
iniciarAvisoDeCookies();
iniciarZonasDeArchivos();
iniciarAsistente();
