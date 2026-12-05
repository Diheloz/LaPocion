/**
 * La Poción · versión estática
 * ---------------------------------------------------------------------
 * Este archivo hace tres cosas:
 * 1. Pide el Excel (excel.js) y lo convierte en tiendas limpias
 *    (tiendas.js).
 * 2. Llena el filtro de ciudades y pinta una tarjeta por tienda.
 * 3. Muestra u oculta tarjetas cuando cambia la ciudad elegida.
 *
 * IMPORTANTE: los textos se escriben con textContent, nunca con
 * innerHTML. Así un texto del Excel se muestra tal cual y el navegador
 * no lo interpreta como HTML.
 */

import { leerFilasExcel } from './excel.js';
import { prepararTiendas } from './tiendas.js';

// Elementos de la página que se usan varias veces.
const selectCiudad = document.querySelector('#ciudad');
const listaTiendas = document.querySelector('#lista-tiendas');
const contador = document.querySelector('#contador');
const contadorTexto = document.querySelector('#contador-texto');
const cargando = document.querySelector('#cargando');
const sinResultados = document.querySelector('#sin-resultados');
const avisoError = document.querySelector('#aviso-error');
const plantilla = document.querySelector('#plantilla-tienda');
const filtro = document.querySelector('.filtro');

/**
 * Punto de partida: lee el Excel y prepara la página.
 */
async function iniciar() {
    try {
        // 1) Descargar y abrir el Excel.
        const filas = await leerFilasExcel('datos/tiendas.xlsx');

        // 2) Limpiar las filas y convertirlas en tiendas.
        const tiendas = prepararTiendas(filas);

        // 3) Pintar la página.
        pintarCiudades(tiendas);
        pintarTiendas(tiendas);
        actualizarContador(tiendas.length);
        cargando.hidden = true;
    } catch (error) {
        mostrarError(error);
    }
}

/**
 * Muestra un aviso si el Excel no se pudo cargar.
 * El detalle técnico queda en la consola del navegador.
 */
function mostrarError(error) {
    console.error(error);
    cargando.hidden = true;
    avisoError.hidden = false;
    avisoError.textContent = 'No pudimos cargar el directorio de tiendas. Intenta de nuevo más tarde.';
    filtro.hidden = true;
}

/**
 * Llena el <select> con las ciudades que tienen tiendas.
 */
function pintarCiudades(tiendas) {
    // map() saca solo las ciudades y Set elimina las repetidas.
    const nombres = tiendas.map((tienda) => tienda.ciudad);
    const ciudades = [...new Set(nombres)]; // [...] vuelve a convertirlo en arreglo

    // localeCompare('es') ordena alfabéticamente respetando tildes.
    ciudades.sort((a, b) => a.localeCompare(b, 'es'));

    for (const ciudad of ciudades) {
        const opcion = document.createElement('option');
        opcion.value = ciudad;
        opcion.textContent = ciudad;
        selectCiudad.append(opcion);
    }
}

/**
 * Pinta una tarjeta por cada tienda.
 */
function pintarTiendas(tiendas) {
    tiendas.forEach((tienda, indice) => {
        listaTiendas.append(crearTarjeta(tienda, indice));
    });
}

/**
 * Crea la tarjeta de una tienda usando la plantilla de index.html.
 */
function crearTarjeta(tienda, indice) {
    // El <template> no se ve en la página. cloneNode(true) hace una copia
    // completa por cada tienda, así cada tarjeta es independiente.
    const nodo = plantilla.content.cloneNode(true);
    const tarjeta = nodo.querySelector('.tienda');

    // Guardamos la ciudad en data-ciudad para poder filtrar después.
    tarjeta.dataset.ciudad = tienda.ciudad;

    // Una tienda cerrada recibe una clase extra para cambiar su estilo.
    if (tienda.cerrada) {
        tarjeta.classList.add('tienda--cerrada');
    }

    // padStart(2, '0') convierte 1 en "01" y 10 en "10".
    nodo.querySelector('.tienda-numero').textContent = String(indice + 1).padStart(2, '0');
    nodo.querySelector('.tienda-ciudad').textContent = tienda.ciudad;

    // hidden = true esconde la etiqueta; false la muestra.
    nodo.querySelector('.tienda-estado').hidden = !tienda.cerrada;

    nodo.querySelector('.tienda-nombre').textContent = tienda.nombre;
    nodo.querySelector('.tienda-direccion').textContent = tienda.direccion;

    // El Excel ya trae horario y teléfono para todas las tiendas.
    nodo.querySelector('[data-dato="horario"] dd').textContent = tienda.horario;

    const enlaceTelefono = nodo.querySelector('[data-dato="telefono"] a');
    enlaceTelefono.href = `tel:${tienda.telefonoEnlace}`;
    enlaceTelefono.textContent = tienda.telefonoVisible;

    // La observación es opcional: si está vacía, se oculta.
    const observacion = nodo.querySelector('.tienda-observacion');
    observacion.textContent = tienda.observaciones;
    observacion.hidden = tienda.observaciones === '';

    // En las tiendas cerradas el botón queda desactivado (sin enlace).
    const boton = nodo.querySelector('.boton-ruta');
    if (tienda.cerrada) {
        boton.classList.add('boton-ruta--desactivado');
        boton.setAttribute('aria-disabled', 'true');
        boton.setAttribute('aria-label', `${tienda.nombre} está cerrada`);
    } else {
        boton.href = tienda.urlMapa;
        boton.setAttribute('aria-label', `Cómo llegar a ${tienda.nombre} en Google Maps`);
    }

    return nodo;
}

/**
 * Escribe cuántas tiendas se están viendo.
 */
function actualizarContador(total) {
    contador.textContent = String(total);
    contadorTexto.textContent = total === 1 ? 'tienda' : 'tiendas';
}

/**
 * Muestra solo las tarjetas de la ciudad elegida.
 * Si el valor es "", se muestran todas.
 */
function filtrar() {
    const ciudad = selectCiudad.value;
    let visibles = 0;

    for (const tarjeta of listaTiendas.querySelectorAll('.tienda')) {
        // Si el filtro está en "Todas" ('') o la ciudad coincide:
        const coincide = ciudad === '' || tarjeta.dataset.ciudad === ciudad;

        // hidden = true esconde la tarjeta.
        tarjeta.hidden = !coincide;

        if (coincide) {
            visibles += 1;
        }
    }

    actualizarContador(visibles);
    sinResultados.hidden = visibles !== 0;
}

// Cada vez que cambia el desplegable, se vuelve a filtrar.
selectCiudad.addEventListener('change', filtrar);

// Arranca la página.
iniciar();
