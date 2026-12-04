<?php

declare(strict_types=1);

/**
 * Rutas del proyecto.
 *
 * Este archivo vive en api/config/, por eso hay que subir dos niveles
 * para llegar a la raíz del proyecto.
 */

// Carpeta api/ (raíz pública del sitio).
define('RUTA_API', dirname(__DIR__));

// El Excel de tiendas vive fuera de la raíz pública.
define('RUTA_TIENDAS', dirname(__DIR__, 2) . '/datos/tiendas.xlsx');
