/**
 * Lectura del Excel en el navegador.
 * ---------------------------------------------------------------------
 * SheetJS (cargado desde vendor/xlsx.full.min.js) entiende el formato
 * .xlsx. Un Excel es un ZIP con archivos XML dentro: SheetJS lo
 * descomprime y lo interpreta. Este archivo solo lo usa y devuelve las filas.
 */

// XLSX es la variable global que crea vendor/xlsx.full.min.js.
const XLSX = window.XLSX;

/**
 * Descarga un Excel y devuelve sus filas.
 *
 * `ruta` es la dirección del archivo, por ejemplo "datos/tiendas.xlsx".
 *
 * La función es `async` porque espera a que el archivo se descargue.
 * El resultado es una lista de filas y cada fila es una lista de celdas:
 * ["T001", "Belleza Aurora Chipichape", "Colombia", "Cali", ...]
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

    // SheetNames es la lista de hojas del libro; usamos la primera.
    const nombreHoja = libro.SheetNames[0];
    const hoja = libro.Sheets[nombreHoja];

    // header: 1 => cada fila es un arreglo (no un objeto).
    // defval: "" => las celdas vacías llegan como cadena vacía.
    return XLSX.utils.sheet_to_json(hoja, { header: 1, defval: '' });
}
