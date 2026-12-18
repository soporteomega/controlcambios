<?php
/**
 * Sidebar. Recibe:
 *  $inicio  (string) enlace del logo
 *  $grupos  (array)  etiqueta => lista de array(url, icono, texto, activo, contador)
 *  $nombre, $empresa (string) de quien está conectado
 *  $salir   (string) HTML del ítem "Salir" (formulario POST o enlace, según la zona)
 */
use Core_Model_Ui as Ui;
?>
<aside class="side" id="lateral" aria-label="Menú lateral">
  <a class="side__brand" href="<?= Ui::e($inicio) ?>" title="Control de Cambios">
    <span class="side__logo"><img src="/skins/page/images/logo-o.png" alt="" width="30" height="26"></span>
    <span class="side__name"><?= Ui::logo() ?><small>Control de Cambios</small></span>
  </a>
  <nav class="nav" aria-label="Principal">
    <?php foreach ($grupos as $etiqueta => $items) {
      if (!$items) { continue; } ?>
      <div class="nav__group">
        <?php if ($etiqueta !== '') { ?><p class="nav__label"><?= Ui::e($etiqueta) ?></p><?php } ?>
        <?php foreach ($items as $i) { ?>
          <a class="nav__item" href="<?= Ui::e($i[0]) ?>" title="<?= Ui::e($i[2]) ?>"<?= !empty($i[3]) ? ' aria-current="page"' : '' ?>><?= Ui::icono($i[1]) ?><span><?= Ui::e($i[2]) ?></span><?php if (!empty($i[4])) { ?><span class="nav__count"><?= (int) $i[4] ?></span><?php } ?></a>
        <?php } ?>
      </div>
    <?php } ?>
  </nav>
  <div class="side__foot">
    <div class="side__user">
      <span class="avatar" aria-hidden="true"><?= Ui::e(Ui::iniciales($nombre)) ?></span>
      <span class="side__who"><strong><?= Ui::e($nombre) ?></strong><span><?= Ui::e($empresa) ?></span></span>
    </div>
    <?= $salir ?>
    <p class="side__credit">Desarrollado por Omega Soluciones Web</p>
  </div>
</aside>
