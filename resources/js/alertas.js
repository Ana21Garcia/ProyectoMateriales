import Swal from 'sweetalert2';
import { temaActual } from './tema';

/**
 * Ventana de confirmación con el estilo institucional.
 *
 * @param {object} opciones
 * @param {string} opciones.icono       Ícono de SweetAlert (warning, question…).
 * @param {string} opciones.titulo
 * @param {string|HTMLElement} [opciones.texto]  Texto plano o un elemento ya armado (nunca HTML en texto).
 * @param {string} opciones.boton       Texto del botón para confirmar.
 * @param {string} opciones.clase       Clases del botón para confirmar.
 * @param {boolean} [opciones.enfocarCancelar]
 * @returns {Promise<boolean>} true si la persona confirmó.
 */
export async function confirmar({ icono, titulo, texto = '', boton, clase, enfocarCancelar = false }) {
    const contenido = texto instanceof HTMLElement ? { html: texto } : { text: texto };

    const resultado = await Swal.fire({
        theme: temaActual() === 'oscuro' ? 'dark' : 'light',
        icon: icono,
        title: titulo,
        ...contenido,
        showCancelButton: true,
        confirmButtonText: boton,
        cancelButtonText: 'Cancelar',
        reverseButtons: true,
        focusCancel: enfocarCancelar,
        buttonsStyling: false,
        customClass: {
            popup: 'font-sans rounded-xl',
            title: 'text-oscuro',
            htmlContainer: 'text-slate-600',
            actions: 'gap-3',
            confirmButton: clase,
            cancelButton: 'btn btn-secondary',
        },
    });

    return resultado.isConfirmed;
}

/**
 * Aviso de que la acción se guardó correctamente.
 *
 * @param {string} texto  Mensaje del sistema (texto plano).
 */
export function avisarExito(texto) {
    return Swal.fire({
        theme: temaActual() === 'oscuro' ? 'dark' : 'light',
        icon: 'success',
        title: '¡Listo!',
        text: texto,
        confirmButtonText: 'Aceptar',
        timer: 4000,
        timerProgressBar: true,
        buttonsStyling: false,
        customClass: {
            popup: 'font-sans rounded-xl',
            title: 'text-oscuro',
            htmlContainer: 'text-slate-600',
            confirmButton: 'btn btn-primary',
        },
    });
}
