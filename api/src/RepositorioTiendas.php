<?php

declare(strict_types=1);

/**
 * Modelo de tiendas: lee el Excel y entrega los datos listos para la vista.
 *
 * DECISIONES SOBRE LOS DATOS (el Excel viene de una exportación real):
 * 1. Ciudades: "Santiago de Cali" se agrupa con "Cali" y "Bogota" con
 *    "Bogotá". Al comparar se ignoran tildes y mayúsculas.
 * 2. Estados: las tiendas "Activas" se muestran normalmente y las
 *    "Cerradas" también, con una etiqueta visible. Dentro de cada ciudad
 *    las activas van primero. Las filas con un estado desconocido no se
 *    publican.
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
final class RepositorioTiendas
{
    public function __construct(
        private LectorExcel $lector,
        private string $ruta
    ) {
    }

    /**
     * Devuelve las tiendas limpias y ordenadas.
     *
     * @return list<array<string, mixed>>
     */
    public function todas(): array
    {
        $filas = $this->lector->filas($this->ruta);

        $encabezado = array_shift($filas);
        if ($encabezado === null) {
            throw new RuntimeException('El Excel está vacío.');
        }

        // Se usan los nombres del encabezado, no la posición de las columnas.
        $columnas = [];
        foreach ($encabezado as $indice => $nombre) {
            $columnas[Texto::clave((string) $nombre)] = $indice;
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
            $estado = strtolower(Texto::sinAcentos(Texto::limpiar($campo($fila, 'estado'))));

            // Estados conocidos: activa o cerrada. Cualquier otro no se publica.
            if (!in_array($estado, ['activa', 'cerrada'], true)) {
                continue;
            }

            $cerrada = $estado === 'cerrada';

            $nombre = Texto::limpiar($campo($fila, 'nombre'));
            $ciudadOriginal = Texto::limpiar($campo($fila, 'ciudad'));
            $direccion = Texto::limpiar($campo($fila, 'direccion'));

            // Sin estos datos la ficha no sirve para llegar a la tienda.
            if ($nombre === '' || $ciudadOriginal === '' || $direccion === '') {
                continue;
            }

            $latitud = $this->numeroCoordenada($campo($fila, 'latitud'), -90.0, 90.0);
            $longitud = $this->numeroCoordenada($campo($fila, 'longitud'), -180.0, 180.0);

            // Las coordenadas van en pareja: si falta una, no hay punto.
            if ($latitud === null || $longitud === null) {
                $latitud = null;
                $longitud = null;
            }

            $telefono = Texto::limpiar($campo($fila, 'telefono'));

            $tienda = [
                'nombre' => $nombre,
                'ciudad' => Texto::normalizarCiudad($ciudadOriginal),
                'direccion' => $direccion,
                'pais' => Texto::limpiar($campo($fila, 'pais')),
                'cerrada' => $cerrada,
                'latitud' => $latitud,
                'longitud' => $longitud,
                'telefonoVisible' => $this->formatearTelefono($telefono),
                'telefonoEnlace' => $this->enlaceTelefono($telefono),
                'horario' => Texto::limpiar($campo($fila, 'horario')),
                'observaciones' => Texto::limpiar($campo($fila, 'observaciones')),
            ];
            $tienda['urlMapa'] = $this->urlComoLlegar($tienda);

            // Misma tienda exportada dos veces: mismo nombre y mismo punto.
            $clave = Texto::clave($nombre);
            if ($latitud !== null && $longitud !== null) {
                $clave .= '|' . number_format($latitud, 5, '.', '') . ',' . number_format($longitud, 5, '.', '');
            } else {
                $clave .= '|' . Texto::clave($direccion);
            }

            if (isset($vistas[$clave])) {
                continue;
            }
            $vistas[$clave] = true;
            $tiendas[] = $tienda;
        }

        // Orden: ciudad, activas antes que cerradas y, dentro, por nombre.
        usort($tiendas, static function (array $a, array $b): int {
            $porCiudad = strcmp(Texto::clave($a['ciudad']), Texto::clave($b['ciudad']));
            if ($porCiudad !== 0) {
                return $porCiudad;
            }

            if ($a['cerrada'] !== $b['cerrada']) {
                return $a['cerrada'] ? 1 : -1;
            }

            return strcmp(Texto::clave($a['nombre']), Texto::clave($b['nombre']));
        });

        return $tiendas;
    }

    /**
     * Enlace de navegación. Con coordenadas va al punto exacto; si no
     * hay, busca la dirección escrita.
     */
    private function urlComoLlegar(array $tienda): string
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
     * Teléfono para mostrar: 602 555 0101, 310 555 0103...
     */
    private function formatearTelefono(string $telefono): string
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
    private function enlaceTelefono(string $telefono): string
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
     * Convierte una coordenada del Excel en número, o null si no sirve.
     */
    private function numeroCoordenada(string $valor, float $minimo, float $maximo): ?float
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
}
