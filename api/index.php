<?php

declare(strict_types=1);

/**
 * La Poción · Portal público de tiendas
 * -------------------------------------
 * Punto de entrada del sitio (front controller).
 *
 * Organización tipo MVC, sin frameworks:
 * - config/rutas.php .......... rutas del proyecto
 * - src/LectorExcel.php ...... lee el archivo .xlsx
 * - src/RepositorioTiendas.php modelo: limpia, deduplica y ordena
 * - src/ControladorTiendas.php controlador: prepara los datos y llama a la vista
 * - vistas/ .................. HTML separado en parciales
 */

require __DIR__ . '/config/rutas.php';
require RUTA_API . '/src/Texto.php';
require RUTA_API . '/src/Html.php';
require RUTA_API . '/src/LectorExcel.php';
require RUTA_API . '/src/RepositorioTiendas.php';
require RUTA_API . '/src/ControladorTiendas.php';

$repositorio = new RepositorioTiendas(new LectorExcel(), RUTA_TIENDAS);
$controlador = new ControladorTiendas($repositorio);
$controlador->mostrar();
