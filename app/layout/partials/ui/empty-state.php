<?php
/**
 * Estado vacío. Recibe:
 *  $titulo (string), $texto (string)
 *  $dibujo (bandeja|check|busqueda|calendario), $accion (string HTML, opcional), $compacto (bool)
 */
use Core_Model_Ui as Ui;

$dibujos = array(
  'bandeja' => '<path class="relleno" d="M14 46h14l4 8h16l4-8h14v16a4 4 0 0 1-4 4H18a4 4 0 0 1-4-4z"/><path d="M14 46 22 22a4 4 0 0 1 4-3h28a4 4 0 0 1 4 3l8 24"/><path class="acento" d="M30 32h20M34 38h12"/>',
  'check' => '<circle class="relleno" cx="40" cy="40" r="26"/><path class="acento" d="m29 41 8 8 15-17"/><path d="M40 6v6M40 68v6M6 40h6M68 40h6"/>',
  'busqueda' => '<circle class="relleno" cx="35" cy="35" r="19"/><path d="m49 49 17 17"/><path class="acento" d="M27 35h16"/>',
  'calendario' => '<rect class="relleno" x="12" y="18" width="56" height="48" rx="6"/><path d="M12 30h56M26 12v12M54 12v12"/><path class="acento" d="M30 46h20"/>',
);
?>
<div class="empty<?= !empty($compacto) ? ' empty--compact' : '' ?>">
  <svg class="empty__art" viewBox="0 0 80 80" aria-hidden="true"><?= $dibujos[$dibujo ?? 'bandeja'] ?? $dibujos['bandeja'] ?></svg>
  <h2><?= Ui::e($titulo) ?></h2>
  <?php if (!empty($texto)) { ?><p><?= Ui::e($texto) ?></p><?php } ?>
  <?= $accion ?? '' ?>
</div>
