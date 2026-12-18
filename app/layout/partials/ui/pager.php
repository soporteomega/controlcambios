<?php
/**
 * Paginación. Recibe: $total (int), $pagina (int), $paginas (int),
 * $url (callable: número de página => URL), $unidad (array singular, plural).
 */
use Core_Model_Ui as Ui;

$unidad = $unidad ?? array('resultado', 'resultados');
?>
<nav class="pager" aria-label="Páginas">
  <span><?= (int) $total ?> <?= $total == 1 ? $unidad[0] : $unidad[1] ?><?= $paginas > 1 ? ', página ' . (int) $pagina . ' de ' . (int) $paginas : '' ?></span>
  <?php if ($paginas > 1) { ?>
    <span class="pager__nav">
      <?php if ($pagina > 1) { ?><a class="btn btn--secondary btn--sm" href="<?= Ui::e($url($pagina - 1)) ?>" rel="prev"><?= Ui::icono('chevron-izq') ?>Anterior</a><?php } ?>
      <?php if ($pagina < $paginas) { ?><a class="btn btn--secondary btn--sm" href="<?= Ui::e($url($pagina + 1)) ?>" rel="next">Siguiente<?= Ui::icono('chevron-der') ?></a><?php } ?>
    </span>
  <?php } ?>
</nav>
