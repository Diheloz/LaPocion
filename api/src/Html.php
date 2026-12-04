<?php

declare(strict_types=1);

/**
 * Salida segura de texto en HTML.
 */
final class Html
{
    /**
     * Escapa un texto para usarlo en HTML o dentro de un atributo.
     */
    public static function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
