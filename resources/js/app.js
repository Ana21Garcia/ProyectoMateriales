import { avisarExito, confirmar } from './alertas';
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
 * Mensaje de éxito que deja el servidor tras guardar, editar o eliminar (session('status')).
 */
const alertaExito = document.querySelector('[data-alerta-exito]');

if (alertaExito?.textContent.trim()) {
    avisarExito(alertaExito.textContent.trim());
}

iniciarTema();
iniciarZonasDeArchivos();
iniciarAsistente();
