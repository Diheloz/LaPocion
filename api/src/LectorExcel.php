<?php

declare(strict_types=1);

/**
 * Lee la primera hoja de un archivo .xlsx sin librerías externas.
 * Un .xlsx es un ZIP que contiene archivos XML.
 */
final class LectorExcel
{
    /**
     * Devuelve las filas de la hoja.
     * Cada fila es una lista: [índice de columna => texto].
     *
     * @return list<array<int, string>>
     */
    public function filas(string $ruta): array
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

        $textosCompartidos = $this->leerTextosCompartidos($compartidasXml);

        $doc = new DOMDocument();
        if (!$doc->loadXML($hojaXml, LIBXML_NONET)) {
            throw new RuntimeException('La hoja de tiendas no se pudo leer.');
        }
        $xp = new DOMXPath($doc);

        $filas = [];
        foreach ($xp->query('//*[local-name()="sheetData"]/*[local-name()="row"]') as $fila) {
            $celdas = [];
            foreach ($xp->query('*[local-name()="c"]', $fila) as $celda) {
                $referencia = $celda->getAttribute('r');
                if (!preg_match('/^([A-Z]+)\d+$/i', $referencia, $coincidencia)) {
                    continue;
                }
                $celdas[$this->letraAIndice(strtoupper($coincidencia[1]))] = $this->valorCelda($celda, $xp, $textosCompartidos);
            }

            if ($celdas !== []) {
                $filas[] = $celdas;
            }
        }

        return $filas;
    }

    /**
     * Algunos Excel guardan los textos aparte (sharedStrings.xml).
     *
     * @return list<string>
     */
    private function leerTextosCompartidos(string|false $xml): array
    {
        if ($xml === false) {
            return [];
        }

        $doc = new DOMDocument();
        if (!$doc->loadXML($xml, LIBXML_NONET)) {
            throw new RuntimeException('No se pudieron leer los textos del Excel.');
        }

        $xp = new DOMXPath($doc);
        $textos = [];
        foreach ($xp->query('//*[local-name()="si"]') as $si) {
            $texto = '';
            foreach ($xp->query('.//*[local-name()="t"]', $si) as $nodo) {
                $texto .= $nodo->textContent;
            }
            $textos[] = $texto;
        }

        return $textos;
    }

    /**
     * Saca el valor de una celda del Excel.
     *
     * @param list<string> $textosCompartidos
     */
    private function valorCelda(DOMElement $celda, DOMXPath $xp, array $textosCompartidos): string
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
     * Convierte "A", "B", "AA"... en 0, 1, 26...
     */
    private function letraAIndice(string $letra): int
    {
        $indice = 0;
        $largo = strlen($letra);

        for ($i = 0; $i < $largo; $i++) {
            $indice = $indice * 26 + (ord($letra[$i]) - 64);
        }

        return $indice - 1;
    }
}
