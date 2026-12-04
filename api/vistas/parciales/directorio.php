<?php
/**
 * Directorio: filtro por ciudad, contador y fichas de tiendas.
 *
 * Recibe $tiendas, $ciudades, $total y $error desde pagina.php.
 */
?>
<?php if ($error !== ''): ?>
    <p class="aviso" role="alert"><?= Html::escapar($error) ?></p>
<?php else: ?>
    <div class="filtro">
        <div class="filtro-campo">
            <label for="ciudad">Ciudad</label>
            <div class="select-envoltura">
                <select id="ciudad" name="ciudad">
                    <option value="">Todas las ciudades</option>
                    <?php foreach ($ciudades as $ciudad): ?>
                        <option value="<?= Html::escapar($ciudad) ?>"><?= Html::escapar($ciudad) ?></option>
                    <?php endforeach; ?>
                </select>
                <svg class="select-flecha" viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                    <path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </div>
        </div>

        <p class="filtro-cuenta" aria-live="polite" aria-atomic="true">
            <span class="filtro-punto" aria-hidden="true"></span>
            <strong id="contador"><?= $total ?></strong>
            <span id="contador-texto"><?= $total === 1 ? 'tienda' : 'tiendas' ?></span>
        </p>
    </div>

    <div class="rejilla" id="lista-tiendas">
        <?php foreach ($tiendas as $indice => $tienda): ?>
            <?php require __DIR__ . '/tienda.php'; ?>
        <?php endforeach; ?>
    </div>

    <p class="sin-resultados" id="sin-resultados" hidden>No hay tiendas en esa ciudad.</p>

    <noscript>
        <p class="aviso-js">El filtro por ciudad necesita JavaScript. Mientras tanto puedes ver todas las tiendas en la lista.</p>
    </noscript>
<?php endif; ?>
