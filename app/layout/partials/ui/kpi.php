<?php
/**
 * Cifra de resumen. Recibe:
 *  $etiqueta (string), $valor (int)
 *  $url (string, opcional: el clic filtra el listado), $total (int, opcional: para la proporción)
 */
use Core_Model_Ui as Ui;

$pct = !empty($total) ? (int) round($valor * 100 / $total) : null;
$tag = !empty($url) ? 'a' : 'div';
?>
<<?= $tag ?> class="kpi"<?= $tag === 'a' ? ' href="' . Ui::e($url) . '"' : '' ?>>
  <span class="kpi__label"><?= Ui::e($etiqueta) ?></span>
  <strong class="kpi__num"><?= (int) $valor ?></strong>
  <?php if ($pct !== null) { ?><span class="kpi__meta"><?= $pct ?> % del total</span><?php } ?>
</<?= $tag ?>>
