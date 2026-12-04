<?php

declare(strict_types=1);

/**
 * La Poción · Portal público de tiendas
 * -------------------------------------
 * Una sola página: lee el Excel de tiendas y lo muestra como directorio.
 *
 * DECISIONES SOBRE LOS DATOS (el Excel viene de una exportación real):
 * 1. Ciudades: "Santiago de Cali" se agrupa con "Cali" y "Bogota" con
 *    "Bogotá". Al comparar se ignoran tildes y mayúsculas.
 * 2. Tiendas cerradas: solo se publican las filas con estado "Activa".
 *    Las "Cerrada" se ocultan, por eso Pereira no aparece en el filtro:
 *    su única tienda está cerrada.
 * 3. Duplicados: si dos filas tienen el mismo nombre y las mismas
 *    coordenadas, se conserva la primera (pasa con T001 y T011).
 * 4. Coordenadas: si faltan o no son válidas, "Cómo llegar" busca por
 *    dirección en vez de por punto (pasa con T007).
 * 5. Observaciones: se quita el HTML/script antes de mostrarlas y todo
 *    se escapa al imprimir (T010 trae un <script> dentro del Excel).
 * 6. Teléfonos: se muestran con un formato uniforme; el enlace tel:
 *    usa solo los dígitos.
 *
 * No se recibe ningún dato de la persona que visita el sitio: el Excel
 * es la única fuente de información.
 */

// Cabeceras pensadas para un sitio público.
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

const RUTA_TIENDAS = __DIR__ . '/../datos/tiendas.xlsx';

// Nombres "bonitos" para las ciudades que trae el Excel.
const NOMBRES_CIUDAD = [
    'barranquilla' => 'Barranquilla',
    'bogota' => 'Bogotá',
    'bucaramanga' => 'Bucaramanga',
    'cali' => 'Cali',
    'medellin' => 'Medellín',
    'pereira' => 'Pereira',
];

// Una ciudad escrita de otra forma que en realidad es la misma.
const ALIAS_CIUDAD = [
    'santiago de cali' => 'cali',
];

/**
 * Escapa texto para meterlo en HTML con seguridad.
 */
function e(string $valor): string
{
    return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Deja el texto limpio: sin caracteres de control, sin HTML y sin
 * espacios repetidos. Se usa con datos que vienen del Excel.
 */
function limpiarTexto(string $valor): string
{
    $valor = trim($valor);
    if ($valor === '') {
        return '';
    }

    // Caracteres de control que no aportan nada en pantalla.
    $limpio = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', ' ', $valor);
    if ($limpio !== null) {
        $valor = $limpio;
    }

    // Bloques <script> o <style> completos (incluido su contenido).
    $limpio = preg_replace('#<(script|style)\b[^>]*>.*?</\1\s*>#is', ' ', $valor);
    if ($limpio !== null) {
        $valor = $limpio;
    }

    // Cualquier otra etiqueta HTML.
    $valor = strip_tags($valor);

    // Espacios, saltos de línea y tabulaciones repetidos.
    $limpio = preg_replace('/\s+/u', ' ', $valor);
    if ($limpio !== null) {
        $valor = $limpio;
    }

    return trim($valor);
}

/**
 * Quita tildes y diéresis para poder comparar textos.
 */
function sinAcentos(string $valor): string
{
    return strtr($valor, [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
        'ñ' => 'n',
        'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
        'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
        'Ñ' => 'N',
    ]);
}

/**
 * Clave para comparar textos: minúsculas, sin tildes y sin signos.
 */
function claveTexto(string $valor): string
{
    $valor = strtolower(sinAcentos(limpiarTexto($valor)));
    $limpio = preg_replace('/[^a-z0-9]+/', ' ', $valor);

    return trim($limpio ?? $valor);
}

/**
 * Unifica el nombre de la ciudad que trae el Excel.
 */
function normalizarCiudad(string $ciudad): string
{
    $clave = claveTexto($ciudad);
    $clave = ALIAS_CIUDAD[$clave] ?? $clave;

    return NOMBRES_CIUDAD[$clave] ?? limpiarTexto($ciudad);
}

/**
 * Convierte una coordenada del Excel en número, o null si no sirve.
 */
function numeroCoordenada(string $valor, float $minimo, float $maximo): ?float
{
    $valor = trim($valor);
    if ($valor === '') {
        return null;
    }

    // Por si la exportación usó coma decimal.
    if (str_contains($valor, ',') && !str_contains($valor, '.')) {
        $valor = str_replace(',', '.', $valor);
    }

    if (!is_numeric($valor)) {
        return null;
    }

    $numero = (float) $valor;

    return ($numero >= $minimo && $numero <= $maximo) ? $numero : null;
}

/**
 * Teléfono para mostrar: 602 555 0101, 310 555 0103...
 */
function formatearTelefono(string $telefono): string
{
    $digitos = preg_replace('/\D+/', '', $telefono) ?? '';

    // Quita el indicativo del país para mostrar solo el número local.
    if (strlen($digitos) === 12 && str_starts_with($digitos, '57')) {
        $digitos = substr($digitos, 2);
    }

    if (strlen($digitos) === 10) {
        return substr($digitos, 0, 3) . ' ' . substr($digitos, 3, 3) . ' ' . substr($digitos, 6);
    }

    return $telefono;
}

/**
 * Número para el enlace tel: (solo dígitos, con +57 si venía así).
 */
function enlaceTelefono(string $telefono): string
{
    $digitos = preg_replace('/\D+/', '', $telefono) ?? '';

    if ($digitos === '') {
        return '';
    }

    if (strlen($digitos) === 12 && str_starts_with($digitos, '57')) {
        return '+' . $digitos;
    }

    return $digitos;
}

/**
 * Enlace de navegación. Con coordenadas va al punto exacto; si no hay,
 * busca la dirección escrita.
 */
function urlComoLlegar(array $tienda): string
{
    if ($tienda['latitud'] !== null && $tienda['longitud'] !== null) {
        $destino = number_format($tienda['latitud'], 6, '.', '')
            . ','
            . number_format($tienda['longitud'], 6, '.', '');
    } else {
        $pais = $tienda['pais'] !== '' ? $tienda['pais'] : 'Colombia';
        $destino = $tienda['direccion'] . ', ' . $tienda['ciudad'] . ', ' . $pais;
    }

    return 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($destino);
}

/**
 * Convierte "A", "B", "AA"... en 0, 1, 26...
 */
function letraAIndice(string $letra): int
{
    $indice = 0;
    $largo = strlen($letra);

    for ($i = 0; $i < $largo; $i++) {
        $indice = $indice * 26 + (ord($letra[$i]) - 64);
    }

    return $indice - 1;
}

/**
 * Saca el valor de una celda del Excel.
 */
function valorCelda(DOMElement $celda, DOMXPath $xp, array $textosCompartidos): string
{
    $tipo = $celda->getAttribute('t');

    if ($tipo === 'inlineStr') {
        $texto = '';
        foreach ($xp->query('.//*[local-name()="t"]', $celda) as $nodo) {
            $texto .= $nodo->textContent;
        }

        return $texto;
    }

    $valor = $xp->query('*[local-name()="v"]', $celda)->item(0);
    $valor = $valor instanceof DOMNode ? $valor->textContent : '';

    if ($tipo === 's') {
        if ($valor === '') {
            return '';
        }

        return $textosCompartidos[(int) $valor] ?? '';
    }

    return $valor;
}

/**
 * Lee el Excel y devuelve las tiendas ya limpias y ordenadas.
 *
 * @return array<int, array<string, mixed>>
 */
function leerTiendas(string $ruta): array
{
    if (!is_readable($ruta)) {
        throw new RuntimeException('No se encuentra el archivo de tiendas.');
    }

    $zip = new ZipArchive();
    if ($zip->open($ruta) !== true) {
        throw new RuntimeException('No se pudo abrir el archivo de tiendas.');
    }

    $hojaXml = $zip->getFromName('xl/worksheets/sheet1.xml');
    $compartidasXml = $zip->getFromName('xl/sharedStrings.xml');
    $zip->close();

    if ($hojaXml === false) {
        throw new RuntimeException('El Excel no tiene la hoja esperada.');
    }

    // Algunos Excel guardan los textos aparte (sharedStrings).
    $textosCompartidos = [];
    if ($compartidasXml !== false) {
        $docCompartidas = new DOMDocument();
        if (!$docCompartidas->loadXML($compartidasXml, LIBXML_NONET)) {
            throw new RuntimeException('No se pudieron leer los textos del Excel.');
        }

        $xpCompartidas = new DOMXPath($docCompartidas);
        foreach ($xpCompartidas->query('//*[local-name()="si"]') as $si) {
            $texto = '';
            foreach ($xpCompartidas->query('.//*[local-name()="t"]', $si) as $nodo) {
                $texto .= $nodo->textContent;
            }
            $textosCompartidos[] = $texto;
        }
    }

    $doc = new DOMDocument();
    if (!$doc->loadXML($hojaXml, LIBXML_NONET)) {
        throw new RuntimeException('La hoja de tiendas no se pudo leer.');
    }
    $xp = new DOMXPath($doc);

    // Cada fila queda como una lista de celdas: [columna => valor].
    $filas = [];
    foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $fila) {
        $celdas = [];
        foreach ($xp->query('*[local-name()="c"]', $fila) as $celda) {
            $referencia = $celda->getAttribute('r');
            if (!preg_match('/^([A-Z]+)\d+$/i', $referencia, $coincidencia)) {
                continue;
            }
            $celdas[letraAIndice(strtoupper($coincidencia[1]))] = valorCelda($celda, $xp, $textosCompartidos);
        }

        if ($celdas !== []) {
            $filas[] = $celdas;
        }
    }

    $encabezado = array_shift($filas);
    if ($encabezado === null) {
        throw new RuntimeException('El Excel está vacío.');
    }

    // Se usan los nombres del encabezado, no la posición de las columnas.
    $columnas = [];
    foreach ($encabezado as $indice => $nombre) {
        $columnas[claveTexto((string) $nombre)] = $indice;
    }

    foreach (['nombre', 'ciudad', 'direccion', 'estado'] as $obligatoria) {
        if (!isset($columnas[$obligatoria])) {
            throw new RuntimeException('Falta la columna ' . $obligatoria . ' en el Excel.');
        }
    }

    $campo = static function (array $fila, string $nombre) use ($columnas): string {
        if (!isset($columnas[$nombre])) {
            return '';
        }

        return trim((string) ($fila[$columnas[$nombre]] ?? ''));
    };

    $tiendas = [];
    $vistas = [];

    foreach ($filas as $fila) {
        // Solo tiendas activas: las cerradas no ayudan a comprar.
        $estado = strtolower(sinAcentos(limpiarTexto($campo($fila, 'estado'))));
        if ($estado !== 'activa') {
            continue;
        }

        $nombre = limpiarTexto($campo($fila, 'nombre'));
        $ciudadOriginal = limpiarTexto($campo($fila, 'ciudad'));
        $direccion = limpiarTexto($campo($fila, 'direccion'));

        // Sin estos datos la ficha no sirve para llegar a la tienda.
        if ($nombre === '' || $ciudadOriginal === '' || $direccion === '') {
            continue;
        }

        $latitud = numeroCoordenada($campo($fila, 'latitud'), -90.0, 90.0);
        $longitud = numeroCoordenada($campo($fila, 'longitud'), -180.0, 180.0);

        // Las coordenadas van en pareja: si falta una, no hay punto.
        if ($latitud === null || $longitud === null) {
            $latitud = null;
            $longitud = null;
        }

        $telefono = limpiarTexto($campo($fila, 'telefono'));

        $tienda = [
            'nombre' => $nombre,
            'ciudad' => normalizarCiudad($ciudadOriginal),
            'direccion' => $direccion,
            'pais' => limpiarTexto($campo($fila, 'pais')),
            'latitud' => $latitud,
            'longitud' => $longitud,
            'telefonoVisible' => formatearTelefono($telefono),
            'telefonoEnlace' => enlaceTelefono($telefono),
            'horario' => limpiarTexto($campo($fila, 'horario')),
            'observaciones' => limpiarTexto($campo($fila, 'observaciones')),
        ];
        $tienda['urlMapa'] = urlComoLlegar($tienda);

        // Misma tienda exportada dos veces: mismo nombre y mismo punto.
        $clave = claveTexto($nombre);
        if ($latitud !== null && $longitud !== null) {
            $clave .= '|' . number_format($latitud, 5, '.', '') . ',' . number_format($longitud, 5, '.', '');
        } else {
            $clave .= '|' . claveTexto($direccion);
        }

        if (isset($vistas[$clave])) {
            continue;
        }
        $vistas[$clave] = true;
        $tiendas[] = $tienda;
    }

    // Orden alfabético por ciudad y luego por nombre, sin depender de tildes.
    usort($tiendas, static function (array $a, array $b): int {
        return strcmp(
            claveTexto($a['ciudad'] . ' ' . $a['nombre']),
            claveTexto($b['ciudad'] . ' ' . $b['nombre'])
        );
    });

    return $tiendas;
}

// ---------------------------------------------------------------------
// Datos de la página
// ---------------------------------------------------------------------

$tiendas = [];
$error = '';

try {
    $tiendas = leerTiendas(RUTA_TIENDAS);
} catch (Throwable $excepcion) {
    // El detalle se guarda en el log; a la visita no se le muestra.
    error_log('La Poción · tiendas: ' . $excepcion->getMessage());
    http_response_code(500);
    $error = 'No pudimos cargar el directorio de tiendas en este momento. Intenta de nuevo más tarde.';
}

// Ciudades que de verdad tienen tiendas para mostrar.
$ciudades = [];
foreach ($tiendas as $tienda) {
    $ciudades[$tienda['ciudad']] = true;
}
$ciudades = array_keys($ciudades);
usort($ciudades, static fn (string $a, string $b): int => strcmp(claveTexto($a), claveTexto($b)));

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

    <header class="cabecera">
        <div class="contenedor cabecera-fila">
            <a class="marca" href="./">
                <span class="marca-icono" aria-hidden="true">
                    <svg viewBox="0 0 24 24" focusable="false">
                        <path d="M12 2.5S20 11 20 15.5a8 8 0 0 1-16 0C4 11 12 2.5 12 2.5Z" fill="#E50076"/>
                        <circle cx="9.5" cy="15.5" r="1.7" fill="#fff" opacity=".8"/>
                        <circle cx="14" cy="13" r="1" fill="#fff" opacity=".6"/>
                    </svg>
                </span>
                La Poción
            </a>
            <p class="cabecera-nota">Tiendas oficiales · Colombia</p>
        </div>
    </header>

    <main>
        <section class="portada" aria-labelledby="titulo-portada">
            <div class="contenedor portada-fila">
                <div class="portada-texto">
                    <p class="sobrelinea"><span class="punto" aria-hidden="true"></span>Puntos de venta</p>
                    <h1 id="titulo-portada">Tu próxima <span class="rosa">poción</span> está cerca.</h1>
                    <p class="bajada">Encuentra dónde comprar La Poción, filtra por ciudad y abre la ruta en tu mapa.</p>
                </div>

                <div class="portada-dibujo" aria-hidden="true">
                    <svg class="pocion" viewBox="0 0 260 300" focusable="false">
                        <defs>
                            <linearGradient id="liquido" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#E50076"/>
                                <stop offset="1" stop-color="#5C0F8B"/>
                            </linearGradient>
                            <clipPath id="frasco-recorte">
                                <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62 Z"/>
                            </clipPath>
                        </defs>

                        <circle cx="130" cy="155" r="112" fill="none" stroke="#1DCAD3" stroke-width="1.5" stroke-dasharray="2 10" stroke-linecap="round" opacity=".8"/>

                        <ellipse cx="130" cy="230" rx="68" ry="9" fill="#54565A" opacity=".08"/>

                        <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62 Z" fill="#fff" stroke="#54565A" stroke-width="3" stroke-linejoin="round"/>

                        <g clip-path="url(#frasco-recorte)">
                            <path d="M50 176 C76 160 100 188 128 176 C156 164 178 186 210 172 L210 240 L50 240 Z" fill="url(#liquido)"/>
                            <path d="M50 176 C76 160 100 188 128 176 C156 164 178 186 210 172" fill="none" stroke="#fff" stroke-width="2" opacity=".4"/>
                            <circle cx="104" cy="204" r="9" fill="#1DCAD3" opacity=".9"/>
                            <circle cx="152" cy="224" r="6" fill="#1DCAD3" opacity=".75"/>
                            <circle cx="128" cy="242" r="4" fill="#fff" opacity=".55"/>
                            <circle cx="168" cy="196" r="4" fill="#fff" opacity=".5"/>
                            <circle cx="88" cy="232" r="3" fill="#fff" opacity=".5"/>
                        </g>

                        <path d="M92 150 C82 168 82 194 92 212" fill="none" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".9"/>
                        <path d="M176 160 C184 178 184 198 178 214" fill="none" stroke="#54565A" stroke-width="2" stroke-linecap="round" opacity=".25"/>

                        <path d="M112 62 L112 98 C112 110 96 116 86 130 C64 160 66 216 130 216 C194 216 196 160 174 130 C164 116 148 110 148 98 L148 62" fill="none" stroke="#54565A" stroke-width="3" stroke-linejoin="round"/>

                        <rect x="103" y="34" width="54" height="30" rx="8" fill="#5C0F8B"/>
                        <line x1="114" y1="45" x2="146" y2="45" stroke="#E50076" stroke-width="3" stroke-linecap="round"/>

                        <g fill="#1DCAD3">
                            <path d="M214 92 l3 7 7 3 -7 3 -3 7 -3 -7 -7 -3 7 -3z"/>
                            <path d="M44 116 l2 5 5 2 -5 2 -2 5 -2 -5 -5 -2 5 -2z" opacity=".8"/>
                        </g>
                        <circle cx="222" cy="150" r="5" fill="#E50076" opacity=".85"/>
                    </svg>
                </div>
            </div>
        </section>

        <section class="directorio" id="tiendas" tabindex="-1" aria-labelledby="titulo-directorio">
            <div class="contenedor">
                <h2 id="titulo-directorio" class="oculto">Directorio de tiendas</h2>

                <?php if ($error !== ''): ?>
                    <p class="aviso" role="alert"><?= e($error) ?></p>
                <?php else: ?>
                    <div class="filtro">
                        <div class="filtro-campo">
                            <label for="ciudad">Ciudad</label>
                            <div class="select-envoltura">
                                <select id="ciudad" name="ciudad">
                                    <option value="">Todas las ciudades</option>
                                    <?php foreach ($ciudades as $ciudad): ?>
                                        <option value="<?= e($ciudad) ?>"><?= e($ciudad) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <svg class="select-flecha" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                                    <path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </div>
                        </div>

                        <p class="filtro-cuenta" aria-live="polite" aria-atomic="true">
                            <span class="filtro-punto" aria-hidden="true"></span>
                            <strong id="contador"><?= count($tiendas) ?></strong>
                            <span id="contador-texto"><?= count($tiendas) === 1 ? 'tienda' : 'tiendas' ?></span>
                        </p>
                    </div>

                    <div class="rejilla" id="lista-tiendas">
                        <?php foreach ($tiendas as $indice => $tienda): ?>
                            <article class="tienda" data-ciudad="<?= e($tienda['ciudad']) ?>">
                                <p class="tienda-cabeza">
                                    <span class="tienda-numero"><?= str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                    <span class="tienda-separador" aria-hidden="true"></span>
                                    <span class="tienda-ciudad"><?= e($tienda['ciudad']) ?></span>
                                </p>

                                <h3 class="tienda-nombre"><?= e($tienda['nombre']) ?></h3>
                                <p class="tienda-direccion"><?= e($tienda['direccion']) ?></p>

                                <?php if ($tienda['horario'] !== '' || $tienda['telefonoEnlace'] !== ''): ?>
                                    <dl class="tienda-datos">
                                        <?php if ($tienda['horario'] !== ''): ?>
                                            <div class="dato">
                                                <dt>Horario</dt>
                                                <dd><?= e($tienda['horario']) ?></dd>
                                            </div>
                                        <?php endif; ?>
                                        <?php if ($tienda['telefonoEnlace'] !== ''): ?>
                                            <div class="dato">
                                                <dt>Teléfono</dt>
                                                <dd><a href="tel:<?= e($tienda['telefonoEnlace']) ?>"><?= e($tienda['telefonoVisible']) ?></a></dd>
                                            </div>
                                        <?php endif; ?>
                                    </dl>
                                <?php endif; ?>

                                <?php if ($tienda['observaciones'] !== ''): ?>
                                    <p class="tienda-observacion"><?= e($tienda['observaciones']) ?></p>
                                <?php endif; ?>

                                <div class="tienda-pie">
                                    <a class="boton-ruta"
                                       href="<?= e($tienda['urlMapa']) ?>"
                                       target="_blank"
                                       rel="noopener noreferrer"
                                       aria-label="Cómo llegar a <?= e($tienda['nombre']) ?> en Google Maps">
                                        Cómo llegar
                                        <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                                            <path d="M4 12 12 4M6 4h6v6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                    </a>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <p class="sin-resultados" id="sin-resultados" hidden>No hay tiendas en esa ciudad.</p>

                    <noscript>
                        <p class="aviso-js">El filtro por ciudad necesita JavaScript. Mientras tanto puedes ver todas las tiendas en la lista.</p>
                    </noscript>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="pie">
        <div class="contenedor pie-fila">
            <p class="pie-marca">La Poción</p>
            <p class="pie-nota">Tiendas oficiales en Colombia</p>
        </div>
    </footer>

    <script src="app.js" defer></script>
</body>
</html>
