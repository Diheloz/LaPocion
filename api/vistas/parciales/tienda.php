<?php
/**
 * Una ficha de tienda.
 *
 * Recibe $tienda y $indice desde el bucle de directorio.php.
 *
 * @var array<string, mixed> $tienda
 * @var int $indice
 */
?>
<article class="tienda<?= $tienda['cerrada'] ? ' tienda--cerrada' : '' ?>" data-ciudad="<?= Html::escapar($tienda['ciudad']) ?>">
    <p class="tienda-cabeza">
        <span class="tienda-numero"><?= str_pad((string) ($indice + 1), 2, '0', STR_PAD_LEFT) ?></span>
        <span class="tienda-separador" aria-hidden="true"></span>
        <span class="tienda-ciudad"><?= Html::escapar($tienda['ciudad']) ?></span>
        <?php if ($tienda['cerrada']): ?>
            <span class="tienda-estado">Cerrada</span>
        <?php endif; ?>
    </p>

    <h3 class="tienda-nombre"><?= Html::escapar($tienda['nombre']) ?></h3>
    <p class="tienda-direccion"><?= Html::escapar($tienda['direccion']) ?></p>

    <?php if ($tienda['horario'] !== '' || $tienda['telefonoEnlace'] !== ''): ?>
        <dl class="tienda-datos">
            <?php if ($tienda['horario'] !== ''): ?>
                <div class="dato">
                    <dt>Horario</dt>
                    <dd><?= Html::escapar($tienda['horario']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($tienda['telefonoEnlace'] !== ''): ?>
                <div class="dato">
                    <dt>Teléfono</dt>
                    <dd><a href="tel:<?= Html::escapar($tienda['telefonoEnlace']) ?>"><?= Html::escapar($tienda['telefonoVisible']) ?></a></dd>
                </div>
            <?php endif; ?>
        </dl>
    <?php endif; ?>

    <?php if ($tienda['observaciones'] !== ''): ?>
        <p class="tienda-observacion"><?= Html::escapar($tienda['observaciones']) ?></p>
    <?php endif; ?>

    <div class="tienda-pie">
        <a class="boton-ruta"
           href="<?= Html::escapar($tienda['urlMapa']) ?>"
           target="_blank"
           rel="noopener noreferrer"
           aria-label="Cómo llegar a <?= Html::escapar($tienda['nombre']) ?> en Google Maps">
            Cómo llegar
            <svg viewBox="0 0 16 16" aria-hidden="true" focusable="false">
                <path d="M4 12 12 4M6 4h6v6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </a>
    </div>
</article>
