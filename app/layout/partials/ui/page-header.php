<?php
/**
 * Cabecera de página. Recibe:
 *  $titulo (string), $subtitulo (string, opcional)
 *  $migas (array de array(texto, url|null), opcional)
 *  $acciones (string HTML, opcional): secundarias primero, la primaria al final
 */
use Core_Model_Ui as Ui;
?>
<header class="page-header">
  <div class="page-header__text">
    <?php if (!empty($migas)) { ?>
      <nav class="crumbs" aria-label="Ruta">
        <?php foreach ($migas as $n => $m) { ?>
          <?= $n ? Ui::icono('chevron-der') : '' ?><?= !empty($m[1]) ? '<a href="' . Ui::e($m[1]) . '">' . Ui::e($m[0]) . '</a>' : '<span aria-current="page">' . Ui::e($m[0]) . '</span>' ?>
        <?php } ?>
      </nav>
    <?php } ?>
    <h1><?= Ui::e($titulo) ?></h1>
    <?php if (!empty($subtitulo)) { ?><p class="page-header__sub"><?= Ui::e($subtitulo) ?></p><?php } ?>
  </div>
  <?php if (!empty($acciones)) { ?><div class="page-header__actions"><?= $acciones ?></div><?php } ?>
</header>
