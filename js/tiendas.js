/**
 * Reglas de datos de las tiendas.
 * ---------------------------------------------------------------------
 * El Excel ya viene corregido, así que este archivo solo:
 * 1. Lee las columnas por su nombre.
 * 2. Convierte cada fila en un objeto de tienda.
 * 3. Valida las coordenadas y arma el enlace del mapa.
 * 4. Ordena las tiendas.
 *
 * Ejemplo de una fila del Excel (después de SheetJS):
 * ['T001', 'Belleza Aurora Chipichape', 'Colombia', 'Cali', ...]
 *
 * Y así queda una tienda:
 * { nombre: 'Belleza Aurora Chipichape', ciudad: 'Cali', ... }
 */

/**
 * Convierte cualquier valor en texto sin espacios sobrantes.
 * Si la celda está vacía (null o undefined), devuelve ''.
 */
function texto(valor) {
    if (valor === null || valor === undefined) {
        return '';
    }

    return String(valor).trim();
}

/**
 * Devuelve el valor de una columna de una fila.
 * `columnas` guarda en qué posición está cada columna.
 */
function campo(fila, columnas, nombre) {
    const posicion = columnas[nombre];
    if (posicion === undefined) {
        return '';
    }

    return texto(fila[posicion]);
}

/**
 * Convierte una coordenada en número.
 * Devuelve null si está vacía, no es un número o se sale del rango.
 */
function coordenada(valor, limite) {
    const cadena = texto(valor);

    // Celda vacía: la tienda no tiene esa coordenada.
    if (cadena === '') {
        return null;
    }

    const numero = Number(cadena);

    // Number('hola') devuelve NaN, y NaN no es un número válido.
    if (!Number.isFinite(numero)) {
        return null;
    }

    // Una latitud va de -90 a 90; una longitud, de -180 a 180.
    if (Math.abs(numero) > limite) {
        return null;
    }

    return numero;
}

/**
 * Enlace de Google Maps.
 * Si hay coordenadas lleva al punto exacto; si no, busca la dirección.
 */
function urlComoLlegar(tienda) {
    let destino;

    if (tienda.latitud !== null && tienda.longitud !== null) {
        destino = `${tienda.latitud},${tienda.longitud}`;
    } else {
        const pais = tienda.pais || 'Colombia';
        destino = `${tienda.direccion}, ${tienda.ciudad}, ${pais}`;
    }

    // encodeURIComponent convierte espacios y signos en un formato válido para una URL.
    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destino)}`;
}

/**
 * Convierte el encabezado del Excel en un índice de columnas.
 *
 * Entra:  ['id', 'nombre', 'pais', 'ciudad', ...]
 * Sale:   { id: 0, nombre: 1, pais: 2, ciudad: 3, ... }
 */
function indicesDeColumnas(encabezado) {
    const columnas = {};

    encabezado.forEach((nombre, indice) => {
        const clave = texto(nombre).toLowerCase();
        columnas[clave] = indice;
    });

    return columnas;
}

/**
 * Crea una tienda a partir de una fila.
 * Devuelve null si la fila está vacía o no tiene nombre.
 */
function crearTienda(fila, columnas) {
    const nombre = campo(fila, columnas, 'nombre');
    if (nombre === '') {
        return null;
    }

    const latitud = coordenada(campo(fila, columnas, 'latitud'), 90);
    const longitud = coordenada(campo(fila, columnas, 'longitud'), 180);

    // Un punto necesita las dos coordenadas. Si falta una, se usa la dirección.
    const tienePunto = latitud !== null && longitud !== null;

    const telefono = campo(fila, columnas, 'telefono');

    const tienda = {
        nombre,
        ciudad: campo(fila, columnas, 'ciudad'),
        direccion: campo(fila, columnas, 'direccion'),
        pais: campo(fila, columnas, 'pais'),
        // Se compara en minúsculas para no depender de "Cerrada" o "CERRADA".
        cerrada: campo(fila, columnas, 'estado').toLowerCase() === 'cerrada',
        latitud: tienePunto ? latitud : null,
        longitud: tienePunto ? longitud : null,
        telefonoVisible: telefono,
        // \D significa "cualquier cosa que no sea un dígito".
        telefonoEnlace: telefono.replace(/\D+/g, ''),
        horario: campo(fila, columnas, 'horario'),
        observaciones: campo(fila, columnas, 'observaciones'),
    };

    tienda.urlMapa = urlComoLlegar(tienda);

    return tienda;
}

/**
 * Ordena las tiendas:
 * 1. Por ciudad.
 * 2. Las activas antes que las cerradas.
 * 3. Por nombre.
 */
function ordenarTiendas(a, b) {
    const porCiudad = a.ciudad.localeCompare(b.ciudad, 'es');
    if (porCiudad !== 0) {
        return porCiudad;
    }

    if (a.cerrada !== b.cerrada) {
        // true (cerrada) va después de false (activa).
        return a.cerrada ? 1 : -1;
    }

    return a.nombre.localeCompare(b.nombre, 'es');
}

/**
 * Convierte las filas del Excel en tiendas listas para mostrar.
 */
export function prepararTiendas(filas) {
    if (filas.length === 0) {
        throw new Error('El Excel está vacío.');
    }

    const columnas = indicesDeColumnas(filas[0]);

    // Si falta una columna esencial, avisamos en vez de mostrar tarjetas vacías.
    const requeridas = ['nombre', 'ciudad', 'direccion', 'estado'];
    for (const nombre of requeridas) {
        if (columnas[nombre] === undefined) {
            throw new Error(`Falta la columna ${nombre} en el Excel.`);
        }
    }

    const tiendas = [];

    // slice(1) salta la primera fila (el encabezado).
    for (const fila of filas.slice(1)) {
        const tienda = crearTienda(fila, columnas);
        if (tienda !== null) {
            tiendas.push(tienda);
        }
    }

    tiendas.sort(ordenarTiendas);

    return tiendas;
}
