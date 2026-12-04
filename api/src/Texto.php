<?php

declare(strict_types=1);

/**
 * Utilidades para limpiar y comparar los textos que vienen del Excel.
 */
final class Texto
{
    // Nombres "bonitos" para las ciudades conocidas.
    private const NOMBRES_CIUDAD = [
        'barranquilla' => 'Barranquilla',
        'bogota' => 'Bogotá',
        'bucaramanga' => 'Bucaramanga',
        'cali' => 'Cali',
        'medellin' => 'Medellín',
        'pereira' => 'Pereira',
    ];

    // Una ciudad escrita de otra forma que en realidad es la misma.
    private const ALIAS_CIUDAD = [
        'santiago de cali' => 'cali',
    ];

    /**
     * Deja el texto limpio: sin caracteres de control, sin HTML y sin
     * espacios repetidos.
     */
    public static function limpiar(string $valor): string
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
    public static function sinAcentos(string $valor): string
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
    public static function clave(string $valor): string
    {
        $valor = strtolower(self::sinAcentos(self::limpiar($valor)));
        $limpio = preg_replace('/[^a-z0-9]+/', ' ', $valor);

        return trim($limpio ?? $valor);
    }

    /**
     * Unifica el nombre de la ciudad que trae el Excel.
     */
    public static function normalizarCiudad(string $ciudad): string
    {
        $clave = self::clave($ciudad);
        $clave = self::ALIAS_CIUDAD[$clave] ?? $clave;

        return self::NOMBRES_CIUDAD[$clave] ?? self::limpiar($ciudad);
    }
}
