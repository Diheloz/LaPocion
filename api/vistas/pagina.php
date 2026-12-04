<?php
/**
 * Vista principal.
 *
 * Recibe $datos desde ControladorTiendas:
 * - tiendas: lista de tiendas
 * - ciudades: ciudades disponibles para el filtro
 * - total: cantidad de tiendas
 * - error: mensaje de error (o cadena vacía)
 *
 * @var array{tiendas: array, ciudades: array, total: int, error: string} $datos
 */
$tiendas = $datos['tiendas'];
$ciudades = $datos['ciudades'];
$total = $datos['total'];
$error = $datos['error'];
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#ffffff">
    <meta name="description" content="Encuentra las tiendas La Poción en Colombia, filtra por ciudad y abre la ruta hasta la más cercana.">
    <title>Tiendas · La Poción</title>
    <link rel="stylesheet" href="estilos.css">
</head>
<body>
    <a class="salto" href="#tiendas">Ir al directorio de tiendas</a>

    <?php require __DIR__ . '/parciales/cabecera.php'; ?>

    <main>
        <?php require __DIR__ . '/parciales/portada.php'; ?>

        <section class="directorio" id="tiendas" tabindex="-1" aria-labelledby="titulo-directorio">
            <div class="contenedor">
                <h2 id="titulo-directorio" class="oculto">Directorio de tiendas</h2>
                <?php require __DIR__ . '/parciales/directorio.php'; ?>
            </div>
        </section>
    </main>

    <?php require __DIR__ . '/parciales/pie.php'; ?>

    <script src="app.js" defer></script>
</body>
</html>
