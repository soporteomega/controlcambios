<?php
/**
 * Campana de avisos con su panel. La usan el diseño de los proveedores y la
 * barra de /administracion; por eso trae sus propios estilos y script.
 *
 * Recibe $zona, $sinLeer, $claseBoton y $iconoBoton. Con $campanaPunto (app
 * nueva) el botón muestra un punto y el número va dentro del panel; sus estilos
 * vienen de /assets/css/components/campana.css.
 */
$hojaCampana = fn($r) => "/skins/$r?v=" . filemtime(PUBLIC_PATH . "skins/$r");
$campanaPunto = !empty($campanaPunto);
?>
<?php if (!$campanaPunto) { ?><link rel="stylesheet" href="<?= $hojaCampana('campana.css') ?>"><?php } ?>
<button type="button" class="<?= $claseBoton ?> campana" popovertarget="campana-panel" aria-haspopup="dialog" aria-controls="campana-panel" title="Avisos" aria-label="Avisos<?= $sinLeer ? ", $sinLeer sin leer" : '' ?>" data-campana="<?= $zona ?>/inicio">
  <?= $iconoBoton ?><span class="<?= $campanaPunto ? 'icon-btn__dot' : 'campana__numero' ?>" data-campana-numero <?= $sinLeer ? '' : 'hidden' ?>><?= $sinLeer > 99 ? '99+' : $sinLeer ?></span>
</button>
<div class="campana-panel" id="campana-panel" popover role="dialog" aria-labelledby="campana-titulo">
  <div class="campana-panel__cabeza"><strong id="campana-titulo">Avisos<?php if ($campanaPunto) { ?> <span class="count" data-campana-total <?= $sinLeer ? '' : 'hidden' ?>><?= $sinLeer > 99 ? '99+' : (int) $sinLeer ?></span><?php } ?></strong><button type="button" class="campana-panel__leer" data-campana-leer hidden>Marcar como leídos</button></div>
  <div class="campana-panel__lista" data-campana-lista aria-live="polite"></div>
  <a class="campana-panel__todos" href="<?= $zona ?>/inicio/avisos">Ver todos los avisos</a>
</div>
<script type="module" src="<?= $hojaCampana('campana.js') ?>"></script>
