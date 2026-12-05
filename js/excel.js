/**
 * Lectura del Excel en el navegador.
 * ---------------------------------------------------------------------
 * SheetJS (cargado desde vendor/xlsx.full.min.js) entiende el formato
 * .xlsx. Este archivo solo lo usa y devuelve las filas.
 */

// XLSX es la variable global que crea vendor/xlsx.full.min.js.
const XLSX = window.XLSX;

/**
 * Descarga un Excel y devuelve sus filas.
 *
 * Cada fila es un arreglo de celdas, por ejemplo:
 * ["T001", "Belleza Aurora Chipichape", "Colombia", "Cali", ...]
 *
 * @param {string} ruta dirección del archivo, por ejemplo "datos/tiendas.xlsx"
 * @returns {Promise<Array<Array<string|number>>>}
 */
export async function leerFilasExcel(ruta) {
    const respuesta = await fetch(ruta);

    // fetch no falla solo porque el servidor responda 404: hay que revisar.
    if (!respuesta.ok) {
        throw new Error(`No se pudo descargar ${ruta} (HTTP ${respuesta.status})`);
    }

    // El Excel es binario, así que se lee como ArrayBuffer.
    const buffer = await respuesta.arrayBuffer();

    const libro = XLSX.read(buffer, { type: 'array' });

    // Se usa la primera hoja del libro.
    const hoja = libro.Sheets[libro.SheetNames[0]];

    // header: 1 => cada fila es un arreglo (no un objeto).
    // defval: "" => las celdas vacías llegan como cadena vacía.
    return XLSX.utils.sheet_to_json(hoja, { header: 1, defval: '' });
}
