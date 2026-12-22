/**
 * Fotos tomadas con el teléfono: suelen pesar de 3 a 10 MB y el sistema acepta como máximo
 * 2 MB (foto de perfil), 4 MB (foto del resguardo) o 5 MB (facturas). Antes de enviarlas se
 * reducen en el navegador a JPEG de máximo 1600 px por lado, que se ve bien y pesa poco.
 */

const TIPOS_REDUCIBLES = ['image/jpeg', 'image/png', 'image/webp', 'image/heic', 'image/heif', 'image/avif', 'image/bmp', 'image/tiff'];

/**
 * @param {File} archivo
 * @param {{ lado?: number, calidad?: number }} [opciones]
 * @returns {Promise<File>} La imagen reducida, o el archivo original si no se puede o no hace falta.
 */
export async function reducirImagen(archivo, { lado = 1600, calidad = 0.82 } = {}) {
    if (!esImagen(archivo) || !TIPOS_REDUCIBLES.includes(archivo.type || tipoPorExtension(archivo.name))) {
        return archivo;
    }

    try {
        const imagen = await decodificar(archivo);
        const escala = Math.min(1, lado / Math.max(imagen.width, imagen.height));

        // Una imagen chica y ligera se queda como está.
        if (escala === 1 && archivo.size <= 1.5 * 1024 * 1024 && archivo.type === 'image/jpeg') {
            imagen.close?.();

            return archivo;
        }

        const lienzo = document.createElement('canvas');
        lienzo.width = Math.round(imagen.width * escala);
        lienzo.height = Math.round(imagen.height * escala);

        const contexto = lienzo.getContext('2d');
        contexto.fillStyle = '#ffffff';
        contexto.fillRect(0, 0, lienzo.width, lienzo.height);
        contexto.drawImage(imagen, 0, 0, lienzo.width, lienzo.height);
        imagen.close?.();

        const blob = await new Promise((resolver) => lienzo.toBlob(resolver, 'image/jpeg', calidad));

        if (!blob || blob.size >= archivo.size) {
            return archivo;
        }

        const nombre = `${archivo.name.replace(/\.[^.]+$/, '') || 'foto'}.jpg`;

        return new File([blob], nombre, { type: 'image/jpeg', lastModified: archivo.lastModified });
    } catch {
        // El navegador no sabe leer el formato (por ejemplo HEIC en algunos teléfonos): se envía tal cual.
        return archivo;
    }
}

/**
 * Pone los archivos en el campo para que se envíen con el formulario.
 * Devuelve false si el navegador no permite cambiar los archivos de un campo.
 *
 * @param {HTMLInputElement} campo
 * @param {File[]} archivos
 */
export function asignarArchivos(campo, archivos) {
    try {
        const transferencia = new DataTransfer();
        archivos.forEach((archivo) => transferencia.items.add(archivo));
        campo.files = transferencia.files;

        return true;
    } catch {
        return false;
    }
}

/**
 * @param {File} archivo
 */
export function esImagen(archivo) {
    return (archivo.type || tipoPorExtension(archivo.name)).startsWith('image/');
}

/**
 * Tipo según la extensión, para archivos que el teléfono entrega sin tipo.
 *
 * @param {string} nombre
 */
export function tipoPorExtension(nombre) {
    const extension = nombre.split('.').pop().toLowerCase();
    const tipos = {
        jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp', gif: 'image/gif',
        bmp: 'image/bmp', tif: 'image/tiff', tiff: 'image/tiff', heic: 'image/heic', heif: 'image/heif',
        avif: 'image/avif', pdf: 'application/pdf',
    };

    return tipos[extension] ?? '';
}

/**
 * Extensión según el tipo, para fotos de la cámara que llegan sin extensión en el nombre.
 *
 * @param {File} archivo
 */
export function extensionDe(archivo) {
    const porNombre = archivo.name.includes('.') ? archivo.name.split('.').pop().toLowerCase() : '';
    const porTipo = {
        'image/jpeg': 'jpg', 'image/png': 'png', 'image/webp': 'webp', 'image/gif': 'gif', 'image/bmp': 'bmp',
        'image/tiff': 'tiff', 'image/heic': 'heic', 'image/heif': 'heif', 'image/avif': 'avif', 'application/pdf': 'pdf',
    }[archivo.type] ?? '';

    return porNombre || porTipo;
}

/**
 * @param {File} archivo
 * @returns {Promise<ImageBitmap|HTMLImageElement>}
 */
async function decodificar(archivo) {
    if ('createImageBitmap' in window) {
        try {
            return await createImageBitmap(archivo, { imageOrientation: 'from-image' });
        } catch {
            // Algunos navegadores no aceptan las opciones: se intenta con <img>.
        }
    }

    const url = URL.createObjectURL(archivo);

    try {
        const imagen = new Image();
        imagen.decoding = 'async';
        imagen.src = url;
        await imagen.decode();

        return imagen;
    } finally {
        URL.revokeObjectURL(url);
    }
}
