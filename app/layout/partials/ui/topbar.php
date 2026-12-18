<?php
/**
 * Barra superior. Recibe:
 *  $zona (string) '/page' o '/administracion'
 *  $buscar (bool) si muestra el buscador de solicitudes
 *  $sinLeer (int) avisos sin leer
 *  $nombre, $empresa (string)
 *  $menuUsuario (string) HTML extra del menú de la persona (ítems)
 */
use Core_Model_Ui as Ui;
?>
<header class="topbar">
  <button class="icon-btn solo-movil" type="button" data-menu aria-controls="lateral" aria-expanded="false" aria-label="Abrir menú"><?= Ui::icono('menu', 'icono--20') ?></button>
  <button class="icon-btn solo-escritorio" type="button" data-alternar="lateral" aria-controls="lateral" aria-expanded="true" title="Cerrar el menú lateral" hidden><?= Ui::icono('lateral', 'icono--20') ?><span class="sr-only">Menú lateral</span></button>
  <?php if ($buscar) { ?>
    <form class="search" action="<?= Ui::e($zona) ?>/solicitud" role="search">
      <label class="sr-only" for="buscar-global">Buscar solicitudes</label>
      <?= Ui::icono('buscar') ?>
      <input id="buscar-global" name="q" type="search" placeholder="Código o título" autocomplete="off" data-atajo="/">
      <kbd aria-hidden="true">/</kbd>
    </form>
  <?php } ?>
  <div class="topbar__end">
    <button class="icon-btn solo-ancho" type="button" data-alternar="panel" aria-expanded="true" title="Cerrar el panel derecho" hidden><?= Ui::icono('lateral', 'icono--20 icono--flip') ?><span class="sr-only">Panel derecho</span></button>
    <?php $claseBoton = 'icon-btn'; $iconoBoton = Ui::icono('campana', 'icono--20'); $campanaPunto = true; include APP_PATH . 'layout/partials/campana.php'; ?>
    <button class="user-btn" type="button" popovertarget="menu-usuario" aria-haspopup="menu">
      <span class="avatar avatar--sm" aria-hidden="true"><?= Ui::e(Ui::iniciales($nombre)) ?></span><span class="sr-only">Menú de <?= Ui::e($nombre) ?></span>
      <?= Ui::icono('chevron-abajo', 'icono--16') ?>
    </button>
    <div class="menu-pop" id="menu-usuario" popover>
      <div class="menu-pop__head"><strong><?= Ui::e($nombre) ?></strong><span><?= Ui::e($empresa) ?></span></div>
      <?= $menuUsuario ?>
    </div>
  </div>
</header>
