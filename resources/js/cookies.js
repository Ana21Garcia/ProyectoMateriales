/**
 * Aviso de cookies (partials/banner-cookies).
 *
 * La elección se guarda un año en la cookie «consentimiento_cookies» (aceptadas | rechazadas).
 * - Aceptadas: se usan las cookies necesarias y las de preferencias (por ejemplo, el modo oscuro).
 * - Rechazadas: solo las necesarias (sesión y protección de formularios, sin ellas no se
 *   puede iniciar sesión); se borran las preferencias guardadas en este navegador.
 * El enlace [data-preferencias-cookies] del pie vuelve a mostrar el aviso.
 */
const COOKIE = 'consentimiento_cookies';
const UN_ANIO = 60 * 60 * 24 * 365;
const PREFERENCIAS = ['tema'];

export function consentimientoCookies() {
    const valor = document.cookie
        .split('; ')
        .find((parte) => parte.startsWith(`${COOKIE}=`))
        ?.split('=')[1];

    return valor === 'aceptadas' || valor === 'rechazadas' ? valor : null;
}

function guardar(eleccion) {
    const segura = window.location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = `${COOKIE}=${eleccion}; Max-Age=${UN_ANIO}; Path=/; SameSite=Lax${segura}`;

    if (eleccion === 'rechazadas') {
        try {
            PREFERENCIAS.forEach((clave) => localStorage.removeItem(clave));
        } catch {
            // Sin acceso al almacenamiento: no hay nada guardado que borrar.
        }
    }
}

export function iniciarAvisoDeCookies() {
    const banner = document.querySelector('[data-banner-cookies]');

    if (!banner) {
        return;
    }

    const mostrar = () => {
        banner.hidden = false;
        document.body.style.paddingBottom = `${banner.offsetHeight}px`;
        banner.querySelector('[data-cookies="aceptadas"]')?.focus({ preventScroll: true });
    };

    const ocultar = () => {
        banner.hidden = true;
        document.body.style.paddingBottom = '';
    };

    banner.addEventListener('click', (evento) => {
        const boton = evento.target.closest('[data-cookies]');

        if (boton) {
            guardar(boton.dataset.cookies);
            ocultar();
        }
    });

    document.addEventListener('click', (evento) => {
        if (evento.target.closest('[data-preferencias-cookies]')) {
            mostrar();
        }
    });

    if (consentimientoCookies() === null) {
        mostrar();
    }
}
