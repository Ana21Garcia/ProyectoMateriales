/**
 * Modo claro / oscuro.
 *
 * Sin preferencia guardada se sigue el modo del sistema operativo. La opción
 * [data-cambiar-tema] del menú de ajustes fija Claro u Oscuro.
 * La preferencia se guarda en este navegador (localStorage «tema»).
 * partials/tema-inicial aplica el tema antes de pintar la página para que no parpadee.
 * Si se rechazaron las cookies de preferencias, el cambio dura solo esta página.
 */
import { consentimientoCookies } from './cookies';

const CLAVE = 'tema';
const sistemaOscuro = window.matchMedia('(prefers-color-scheme: dark)');

function preferencia() {
    try {
        const valor = localStorage.getItem(CLAVE);

        return valor === 'claro' || valor === 'oscuro' ? valor : null;
    } catch {
        return null;
    }
}

function guardar(valor) {
    try {
        if (consentimientoCookies() === 'rechazadas') {
            localStorage.removeItem(CLAVE);
        } else {
            valor ? localStorage.setItem(CLAVE, valor) : localStorage.removeItem(CLAVE);
        }
    } catch {
        // Sin acceso al almacenamiento (modo privado estricto): el cambio dura solo esta página.
    }

    aplicar(valor);
}

export function temaActual() {
    return document.documentElement.dataset.tema === 'oscuro' ? 'oscuro' : 'claro';
}

function aplicar(valor = preferencia()) {
    const oscuro = valor === 'oscuro' || (valor === null && sistemaOscuro.matches);
    document.documentElement.dataset.tema = oscuro ? 'oscuro' : 'claro';

    // La opción del menú de ajustes ya muestra su texto («Modo oscuro» / «Modo claro»).
    document.querySelectorAll('[data-cambiar-tema]:not([data-cambiar-tema="menu"])').forEach((boton) => {
        const texto = oscuro ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro';
        boton.setAttribute('aria-pressed', String(oscuro));
        boton.setAttribute('aria-label', texto);
        boton.title = texto;
    });

}

export function iniciarTema() {
    document.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-cambiar-tema]')) {
            guardar(temaActual() === 'oscuro' ? 'claro' : 'oscuro');
        }
    });

    // Si se sigue al sistema y este cambia, o si se cambió en otra pestaña.
    sistemaOscuro.addEventListener('change', () => aplicar());
    window.addEventListener('storage', (evento) => {
        if (evento.key === CLAVE) {
            aplicar();
        }
    });

    aplicar();
}
