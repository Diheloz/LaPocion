/**
 * Reglas de datos de las tiendas.
 * ---------------------------------------------------------------------
 * El Excel ya viene corregido: ciudades unificadas, sin tiendas
 * repetidas, teléfonos con un mismo formato y observaciones sin HTML.
 * Por eso aquí solo hay que:
 *
 * 1. Leer las columnas por su nombre.
 * 2. Convertir cada fila en un objeto de tienda.
 * 3. Validar las coordenadas y armar el enlace del mapa.
 * 4. Ordenar las tiendas para mostrarlas.
 * 
 */

/**
 * Texto simple: convierte el valor en cadena, quita null/undefined y
 * los espacios de los extremos.
 */
function texto(valor) {
    return String(valor ?? '').trim();
}

/**
 * Devuelve el valor de una columna de una fila.
 * Si la columna no existe, devuelve cadena vacía.
 */
function campo(fila, columnas, nombre) {
    const indice = columnas[nombre];
    return indice === undefined ? '' : texto(fila[indice]);
}

/**
 * Convierte una coordenada en número, o devuelve null si no sirve.
 * Se valida que esté dentro del rango (90 para latitud, 180 para longitud).
 */
function coordenada(valor, limite) {
    const cadena = texto(valor);
    if (cadena === '') {
        return null;
    }

    const numero = Number(cadena);
    return Number.isFinite(numero) && Math.abs(numero) <= limite ? numero : null;
}

/**
 * Enlace de Google Maps. Usa las coordenadas si existen; si no,
 * busca la dirección escrita.
 */
function urlComoLlegar(tienda) {
    const destino = tienda.latitud !== null && tienda.longitud !== null
        ? `${tienda.latitud},${tienda.longitud}`
        : `${tienda.direccion}, ${tienda.ciudad}, ${tienda.pais || 'Colombia'}`;

    return `https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent(destino)}`;
}

/**
 * Convierte las filas del Excel en tiendas listas para la vista.
 *
 * @param {Array<Array<string|number>>} filas
 * @returns {Array<Object>}
 */
export function prepararTiendas(filas) {
    if (filas.length === 0) {
        throw new Error('El Excel está vacío.');
    }

    // La primera fila son los nombres de las columnas.
    // Queda así: { nombre: 1, ciudad: 3, ... }
    const columnas = {};
    filas[0].forEach((nombre, indice) => {
        columnas[texto(nombre).toLowerCase()] = indice;
    });

    for (const requerida of ['nombre', 'ciudad', 'direccion', 'estado']) {
        if (columnas[requerida] === undefined) {
            throw new Error(`Falta la columna ${requerida} en el Excel.`);
        }
    }

    const tiendas = [];

    // slice(1) salta el encabezado.
    for (const fila of filas.slice(1)) {
        const nombre = campo(fila, columnas, 'nombre');
        if (nombre === '') {
            continue; // fila vacía
        }

        let latitud = coordenada(campo(fila, columnas, 'latitud'), 90);
        let longitud = coordenada(campo(fila, columnas, 'longitud'), 180);

        // Las coordenadas van en pareja: si falta una, no hay punto.
        if (latitud === null || longitud === null) {
            latitud = null;
            longitud = null;
        }

        const telefono = campo(fila, columnas, 'telefono');

        const tienda = {
            nombre,
            ciudad: campo(fila, columnas, 'ciudad'),
            direccion: campo(fila, columnas, 'direccion'),
            pais: campo(fila, columnas, 'pais'),
            cerrada: campo(fila, columnas, 'estado').toLowerCase() === 'cerrada',
            latitud,
            longitud,
            telefonoVisible: telefono,
            telefonoEnlace: telefono.replace(/\D+/g, ''),
            horario: campo(fila, columnas, 'horario'),
            observaciones: campo(fila, columnas, 'observaciones'),
        };
        tienda.urlMapa = urlComoLlegar(tienda);
        tiendas.push(tienda);
    }

    // Orden: ciudad, activas antes que cerradas y, dentro, por nombre.
    tiendas.sort((a, b) => {
        const porCiudad = a.ciudad.localeCompare(b.ciudad, 'es');
        if (porCiudad !== 0) {
            return porCiudad;
        }

        if (a.cerrada !== b.cerrada) {
            return a.cerrada ? 1 : -1;
        }

        return a.nombre.localeCompare(b.nombre, 'es');
    });

    return tiendas;
}
