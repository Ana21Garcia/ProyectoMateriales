import { confirmar } from './alertas';
import { asignarArchivos, esImagen, extensionDe, reducirImagen } from './imagenes';

/**
 * Zona para subir archivos arrastrándolos o eligiéndolos (facturas de muebles).
 *
 * Marcado esperado (ver resources/views/muebles/_form.blade.php):
 *   [data-zona-archivos data-maximo data-peso-maximo data-extensiones]
 *     input[type=file]   → el campo real que se envía con el formulario
 *     [data-zona]        → área punteada donde se sueltan los archivos
 *     [data-lugares]     → texto «quedan N lugares»
 *     [data-lista]       → tarjetas de los archivos elegidos
 *     [data-aviso]       → mensaje de error
 *
 * Los archivos arrastrados piden confirmación antes de agregarse. Se guardan
 * en el servidor al enviar el formulario.
 */
export function iniciarZonasDeArchivos() {
    const zonas = document.querySelectorAll('[data-zona-archivos]');

    if (zonas.length === 0) {
        return;
    }

    // Si se suelta un archivo fuera de la zona, el navegador no debe abrirlo (se perdería el formulario).
    ['dragover', 'drop'].forEach((tipo) => window.addEventListener(tipo, (evento) => {
        if (evento.dataTransfer?.types.includes('Files') && !evento.target.closest?.('[data-zona]')) {
            evento.preventDefault();
        }
    }));

    zonas.forEach(iniciarZona);
}

function iniciarZona(contenedor) {
    const campo = contenedor.querySelector('input[type="file"]');
    const zona = contenedor.querySelector('[data-zona]');
    const lugares = contenedor.querySelector('[data-lugares]');
    const lista = contenedor.querySelector('[data-lista]');
    const aviso = contenedor.querySelector('[data-aviso]');

    const maximo = Number(contenedor.dataset.maximo);
    const pesoMaximo = Number(contenedor.dataset.pesoMaximo);
    const extensiones = contenedor.dataset.extensiones.split(',');

    /** @type {File[]} */
    let seleccion = [];
    const vistasPrevias = new Map();

    const restantes = () => maximo - seleccion.length;

    const mostrarAviso = (mensaje) => {
        aviso.textContent = mensaje;
        aviso.hidden = mensaje === '';
    };

    /**
     * Separa los archivos que se pueden agregar de los que no, con el motivo.
     */
    const clasificar = (archivos) => {
        const aceptados = [];
        const rechazos = [];

        for (const archivo of archivos) {
            const extension = extensionDe(archivo);
            const repetido = [...seleccion, ...aceptados].some((otro) => mismoArchivo(otro, archivo));

            if (!extensiones.includes(extension)) {
                rechazos.push(`«${archivo.name}» no es PDF ni imagen.`);
            } else if (archivo.size > pesoMaximo) {
                rechazos.push(`«${archivo.name}» pesa ${pesoLegible(archivo.size)}; el máximo es ${pesoLegible(pesoMaximo)}.`);
            } else if (repetido) {
                rechazos.push(`«${archivo.name}» ya está en la lista.`);
            } else if (aceptados.length >= restantes()) {
                rechazos.push(`«${archivo.name}» no cabe: el máximo es ${maximo} ${maximo === 1 ? 'archivo' : 'archivos'}.`);
            } else {
                aceptados.push(archivo);
            }
        }

        return { aceptados, rechazos };
    };

    const agregar = (archivos) => {
        seleccion = [...seleccion, ...archivos];
        actualizar();
    };

    const quitar = (archivo) => {
        URL.revokeObjectURL(vistasPrevias.get(archivo));
        vistasPrevias.delete(archivo);
        seleccion = seleccion.filter((otro) => otro !== archivo);
        mostrarAviso('');
        actualizar();
        (restantes() > 0 ? campo : lista.querySelector('button'))?.focus();
    };

    /**
     * Refleja la selección en el campo real, el contador de lugares y las tarjetas.
     */
    const actualizar = () => {
        // Navegadores antiguos no dejan cambiar los archivos del campo: se envía lo último que se eligió.
        if (!asignarArchivos(campo, seleccion)) {
            seleccion = [...campo.files];
        }

        const quedan = restantes();
        lugares.textContent = quedan === 0
            ? 'ya no quedan lugares'
            : quedan === 1 ? 'queda 1 lugar' : `quedan ${quedan} lugares`;

        const llena = quedan === 0;
        zona.dataset.llena = String(llena);
        zona.setAttribute('aria-disabled', String(llena));
        zona.querySelector('[data-zona-texto]').textContent = llena
            ? 'Ya no quedan lugares. Quita un archivo para elegir otro.'
            : 'Toca o haz clic aquí para elegir archivos o fotos, o arrástralos';

        lista.replaceChildren(...seleccion.map((archivo) => tarjeta(archivo)));
        lista.hidden = seleccion.length === 0;
    };

    const tarjeta = (archivo) => {
        const elemento = document.createElement('li');
        elemento.className = 'flex items-center gap-3 rounded-lg border border-slate-200 bg-white p-2 pr-3 text-sm';

        const miniatura = document.createElement('div');
        miniatura.className = 'flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-md bg-slate-100 text-xs font-bold';

        if (esImagen(archivo)) {
            if (!vistasPrevias.has(archivo)) {
                vistasPrevias.set(archivo, URL.createObjectURL(archivo));
            }

            const imagen = document.createElement('img');
            imagen.src = vistasPrevias.get(archivo);
            imagen.alt = '';
            imagen.className = 'size-full object-cover';
            imagen.onerror = () => miniatura.replaceChildren(etiquetaTipo('IMG', 'text-institucional'));
            miniatura.append(imagen);
        } else {
            miniatura.append(etiquetaTipo('PDF', 'text-guinda'));
        }

        const datos = document.createElement('div');
        datos.className = 'min-w-0 flex-1';
        const nombre = document.createElement('p');
        nombre.className = 'truncate font-semibold text-oscuro';
        nombre.textContent = archivo.name;
        nombre.title = archivo.name;
        const peso = document.createElement('p');
        peso.className = 'text-xs text-slate-500';
        peso.textContent = `${pesoLegible(archivo.size)} · se guardará al enviar el formulario`;
        datos.append(nombre, peso);

        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'rounded-md px-2 py-1 text-xs font-semibold text-guinda transition duration-150 hover:bg-guinda/10 focus-visible:ring-2 focus-visible:ring-guinda focus-visible:outline-none motion-reduce:transition-none';
        boton.textContent = 'Quitar';
        boton.setAttribute('aria-label', `Quitar ${archivo.name}`);
        boton.addEventListener('click', () => quitar(archivo));

        elemento.append(miniatura, datos, boton);

        return elemento;
    };

    /**
     * Las fotos (de la cámara o la galería del teléfono) se reducen antes de agregarse.
     */
    const prepararFotos = async (archivos) => {
        zona.dataset.procesando = 'true';
        zona.querySelector('[data-zona-texto]').textContent = 'Preparando los archivos…';

        try {
            return await Promise.all(archivos.map((archivo) => reducirImagen(archivo)));
        } finally {
            delete zona.dataset.procesando;
        }
    };

    // Archivos elegidos con el explorador, la cámara o la galería: se agregan a los que ya estaban.
    campo.addEventListener('change', async () => {
        const elegidos = [...campo.files].filter((archivo) => !seleccion.includes(archivo));

        if (elegidos.length === 0) {
            actualizar();

            return;
        }

        const { aceptados, rechazos } = clasificar(await prepararFotos(elegidos));
        mostrarAviso(rechazos.join(' '));
        agregar(aceptados);
    });

    zona.addEventListener('click', (evento) => {
        if (zona.dataset.llena === 'true') {
            evento.preventDefault();
        }
    });

    // Archivos arrastrados desde el explorador: piden confirmación antes de agregarse.
    let profundidad = 0;
    const resaltar = (activo) => { zona.dataset.arrastrando = String(activo); };

    zona.addEventListener('dragenter', (evento) => {
        evento.preventDefault();
        profundidad++;
        resaltar(true);
    });

    zona.addEventListener('dragover', (evento) => {
        evento.preventDefault();
        evento.dataTransfer.dropEffect = zona.dataset.llena === 'true' ? 'none' : 'copy';
    });

    zona.addEventListener('dragleave', () => {
        profundidad = Math.max(0, profundidad - 1);
        resaltar(profundidad > 0);
    });

    zona.addEventListener('drop', async (evento) => {
        evento.preventDefault();
        profundidad = 0;
        resaltar(false);

        const { aceptados, rechazos } = clasificar(await prepararFotos([...evento.dataTransfer.files]));
        mostrarAviso(rechazos.join(' '));

        if (aceptados.length === 0) {
            return;
        }

        const confirmado = await confirmar({
            icono: 'question',
            titulo: aceptados.length === 1 ? '¿Subir este archivo?' : `¿Subir estos ${aceptados.length} archivos?`,
            texto: resumen(aceptados, rechazos.length),
            boton: 'Sí, subir',
            clase: 'btn btn-primary',
        });

        if (confirmado) {
            agregar(aceptados);
        }
    });

    actualizar();
}

/**
 * Lista de archivos para la ventana de confirmación (armada con nodos, sin HTML de texto).
 */
function resumen(archivos, omitidos) {
    const contenedor = document.createElement('div');
    contenedor.className = 'space-y-3 text-left text-sm';

    const lista = document.createElement('ul');
    lista.className = 'divide-y divide-slate-100 rounded-lg border border-slate-200';

    archivos.forEach((archivo) => {
        const elemento = document.createElement('li');
        elemento.className = 'flex justify-between gap-3 px-3 py-2';
        const nombre = document.createElement('span');
        nombre.className = 'truncate font-semibold text-oscuro';
        nombre.textContent = archivo.name;
        const peso = document.createElement('span');
        peso.className = 'shrink-0 text-slate-500';
        peso.textContent = pesoLegible(archivo.size);
        elemento.append(nombre, peso);
        lista.append(elemento);
    });

    const nota = document.createElement('p');
    nota.textContent = 'Se guardarán como facturas del mueble al enviar el formulario.'
        + (omitidos > 0 ? ` ${omitidos === 1 ? 'Un archivo no se agregó' : `${omitidos} archivos no se agregaron`}; revisa el aviso debajo de la zona.` : '');

    contenedor.append(lista, nota);

    return contenedor;
}

function etiquetaTipo(texto, color) {
    const etiqueta = document.createElement('span');
    etiqueta.className = color;
    etiqueta.textContent = texto;

    return etiqueta;
}

function mismoArchivo(a, b) {
    return a.name === b.name && a.size === b.size && a.lastModified === b.lastModified;
}

function pesoLegible(bytes) {
    return bytes >= 1048576
        ? `${(bytes / 1048576).toFixed(1).replace(/\.0$/, '')} MB`
        : `${Math.max(1, Math.round(bytes / 1024))} KB`;
}
