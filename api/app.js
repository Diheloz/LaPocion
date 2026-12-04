/**
 * La Poción · filtro de tiendas por ciudad
 *
 * El HTML ya llega completo desde PHP. Este archivo solo muestra u
 * oculta las fichas y actualiza el contador.
 */

(() => {
    const select = document.querySelector('#ciudad');
    const lista = document.querySelector('#lista-tiendas');

    if (!select || !lista) {
        return;
    }

    const tiendas = Array.from(lista.querySelectorAll('.tienda'));
    const contador = document.querySelector('#contador');
    const contadorTexto = document.querySelector('#contador-texto');
    const sinResultados = document.querySelector('#sin-resultados');

    function filtrar() {
        const ciudad = select.value;
        let visibles = 0;

        for (const tienda of tiendas) {
            const coincide = ciudad === '' || tienda.dataset.ciudad === ciudad;
            tienda.hidden = !coincide;

            if (coincide) {
                visibles += 1;
            }
        }

        if (contador) {
            contador.textContent = String(visibles);
        }

        if (contadorTexto) {
            contadorTexto.textContent = visibles === 1 ? 'tienda' : 'tiendas';
        }

        if (sinResultados) {
            sinResultados.hidden = visibles !== 0;
        }
    }

    select.addEventListener('change', filtrar);

    // El navegador puede recordar una ciudad al recargar la página.
    filtrar();
})();
