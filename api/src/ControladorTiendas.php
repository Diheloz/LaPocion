<?php

declare(strict_types=1);

/**
 * Controlador de la página de tiendas.
 * Prepara los datos y decide qué vista se muestra.
 */
final class ControladorTiendas
{
    public function __construct(private RepositorioTiendas $repositorio)
    {
    }

    /**
     * Atiende la página principal del portal.
     */
    public function mostrar(): void
    {
        // Cabeceras pensadas para un sitio público.
        header('Content-Type: text/html; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: strict-origin-when-cross-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");

        $tiendas = [];
        $error = '';

        try {
            $tiendas = $this->repositorio->todas();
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
        usort($ciudades, static fn (string $a, string $b): int => strcmp(Texto::clave($a), Texto::clave($b)));

        // La vista solo recibe datos listos para mostrar.
        $datos = [
            'tiendas' => $tiendas,
            'ciudades' => $ciudades,
            'total' => count($tiendas),
            'error' => $error,
        ];

        require RUTA_API . '/vistas/pagina.php';
    }
}
