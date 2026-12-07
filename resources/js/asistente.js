/**
 * Asistente de ayuda flotante (resources/views/partials/asistente.blade.php).
 *
 * Envía la pregunta a la ruta ayuda.preguntar y muestra la respuesta con sus enlaces.
 * La conversación se conserva al cambiar de página (sessionStorage, por usuario) y
 * todo el texto se pinta con textContent, nunca como HTML.
 */
export function iniciarAsistente() {
    const raiz = document.querySelector('[data-asistente]');

    if (!raiz) {
        return;
    }

    const panel = raiz.querySelector('[data-panel]');
    const abrir = raiz.querySelector('[data-abrir]');
    const mensajes = raiz.querySelector('[data-mensajes]');
    const sugerencias = raiz.querySelector('[data-sugerencias]');
    const formulario = raiz.querySelector('[data-formulario]');
    const pregunta = raiz.querySelector('[data-pregunta]');
    const enviar = raiz.querySelector('[data-enviar]');
    const token = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    const claveConversacion = `asistente-ayuda-${raiz.dataset.usuario}`;
    const claveAbierto = `${claveConversacion}-abierto`;
    const sugerenciasIniciales = JSON.parse(raiz.dataset.sugerencias);

    /** @type {{autor: 'asistente'|'persona', texto: string, enlaces?: {texto: string, url: string}[]}[]} */
    let conversacion = JSON.parse(sessionStorage.getItem(claveConversacion) ?? '[]');

    const guardar = () => sessionStorage.setItem(claveConversacion, JSON.stringify(conversacion.slice(-30)));

    const burbuja = ({ autor, texto, enlaces = [] }) => {
        const fila = document.createElement('div');
        fila.className = autor === 'persona' ? 'flex justify-end' : 'flex justify-start';

        const globo = document.createElement('div');
        globo.className = autor === 'persona'
            ? 'max-w-[85%] rounded-2xl rounded-br-sm bg-institucional px-3.5 py-2 whitespace-pre-line text-white'
            : 'max-w-[90%] rounded-2xl rounded-bl-sm bg-white px-3.5 py-2.5 whitespace-pre-line text-oscuro shadow-sm ring-1 ring-slate-200';
        globo.textContent = texto;

        if (enlaces.length > 0) {
            const lista = document.createElement('div');
            lista.className = 'mt-2.5 flex flex-wrap gap-1.5 whitespace-normal';
            enlaces.forEach(({ texto: etiqueta, url }) => {
                const enlace = document.createElement('a');
                enlace.href = url;
                enlace.textContent = `${etiqueta} →`;
                enlace.className = 'rounded-full bg-institucional/10 px-3 py-1 text-xs font-semibold text-institucional transition hover:bg-institucional hover:text-white focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none';
                lista.append(enlace);
            });
            globo.append(lista);
        }

        fila.append(globo);

        return fila;
    };

    const pintarSugerencias = (lista) => {
        sugerencias.replaceChildren(...lista.map((texto) => {
            const boton = document.createElement('button');
            boton.type = 'button';
            boton.textContent = texto;
            boton.className = 'rounded-full border border-slate-300 px-3 py-1 text-xs font-semibold text-slate-600 transition hover:border-institucional hover:text-institucional focus-visible:ring-2 focus-visible:ring-institucional focus-visible:outline-none';
            boton.addEventListener('click', () => preguntar(texto));

            return boton;
        }));
        sugerencias.hidden = lista.length === 0;
    };

    const pintar = () => {
        if (conversacion.length === 0) {
            conversacion = [{ autor: 'asistente', texto: raiz.dataset.saludo }];
        }

        mensajes.replaceChildren(...conversacion.map(burbuja));
        mensajes.scrollTop = mensajes.scrollHeight;
    };

    const agregar = (mensaje) => {
        conversacion.push(mensaje);
        guardar();
        mensajes.append(burbuja(mensaje));
        mensajes.scrollTop = mensajes.scrollHeight;
    };

    const escribiendo = () => {
        const indicador = burbuja({ autor: 'asistente', texto: 'Escribiendo…' });
        indicador.firstChild.classList.add('italic', 'text-slate-500', 'motion-safe:animate-pulse');
        mensajes.append(indicador);
        mensajes.scrollTop = mensajes.scrollHeight;

        return indicador;
    };

    async function preguntar(texto) {
        const limpio = texto.trim();

        if (limpio === '' || enviar.disabled) {
            return;
        }

        agregar({ autor: 'persona', texto: limpio });
        pregunta.value = '';
        ajustarAltura();
        enviar.disabled = true;
        const indicador = escribiendo();

        try {
            const respuesta = await fetch(raiz.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify({ pregunta: limpio }),
            });

            if (respuesta.status === 429) {
                throw new Error('Hiciste muchas preguntas seguidas. Espera un minuto e inténtalo otra vez.');
            }

            if (!respuesta.ok) {
                throw new Error('No pude responder en este momento. Recarga la página e inténtalo otra vez.');
            }

            const datos = await respuesta.json();
            indicador.remove();
            agregar({ autor: 'asistente', texto: datos.mensaje, enlaces: datos.enlaces });
            pintarSugerencias(datos.sugerencias ?? []);
        } catch (error) {
            indicador.remove();
            agregar({ autor: 'asistente', texto: error.message });
        } finally {
            enviar.disabled = false;
            pregunta.focus();
        }
    }

    const mostrar = (visible) => {
        abrir.setAttribute('aria-expanded', String(visible));
        sessionStorage.setItem(claveAbierto, visible ? '1' : '0');

        if (visible) {
            panel.hidden = false;
            panel.dataset.visible = 'false';
            requestAnimationFrame(() => { panel.dataset.visible = 'true'; });
            pintar();
            pregunta.focus();
        } else {
            panel.dataset.visible = 'false';
            setTimeout(() => { panel.hidden = true; }, 200);
            abrir.focus();
        }
    };

    function ajustarAltura() {
        pregunta.style.height = 'auto';
        pregunta.style.height = `${pregunta.scrollHeight}px`;
    }

    abrir.addEventListener('click', () => mostrar(panel.hidden));
    raiz.querySelector('[data-cerrar]').addEventListener('click', () => mostrar(false));
    raiz.querySelector('[data-limpiar]').addEventListener('click', () => {
        conversacion = [];
        guardar();
        pintar();
        pintarSugerencias(sugerenciasIniciales);
        pregunta.focus();
    });

    formulario.addEventListener('submit', (evento) => {
        evento.preventDefault();
        preguntar(pregunta.value);
    });

    // Enter envía; Shift+Enter hace salto de línea.
    pregunta.addEventListener('keydown', (evento) => {
        if (evento.key === 'Enter' && !evento.shiftKey) {
            evento.preventDefault();
            preguntar(pregunta.value);
        }
    });
    pregunta.addEventListener('input', ajustarAltura);

    panel.addEventListener('keydown', (evento) => {
        if (evento.key === 'Escape') {
            mostrar(false);
        }
    });

    pintarSugerencias(sugerenciasIniciales);

    // Si estaba abierto en la página anterior, sigue abierto.
    if (sessionStorage.getItem(claveAbierto) === '1') {
        panel.hidden = false;
        panel.dataset.visible = 'true';
        abrir.setAttribute('aria-expanded', 'true');
        pintar();
    }
}
