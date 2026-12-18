<?php
/**
 * <head> común de la app (proveedores y OPAIN).
 * Recibe: $titulo (string), $csrf (string), $hojas (array de rutas extra bajo /assets/css),
 *  $vendor (array de rutas bajo /public: CSS heredado que entra en la capa "vendor", la más baja).
 */
use Core_Model_Ui as Ui;

$base = array(
  'tokens', 'base', 'layout',
  'components/button', 'components/card', 'components/badge', 'components/kpi', 'components/list', 'components/statusbar',
  'components/empty-state', 'components/campana', 'components/field', 'components/repeater', 'components/table', 'components/feedback',
  'components/stepper', 'components/detail', 'components/calendar',
  'pages/dashboard', 'pages/requests', 'pages/wizard', 'pages/committee', 'pages/admin',
  'motion', 'utilities',
);
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= Ui::e($csrf) ?>">
<meta name="view-transition" content="same-origin">
<title><?= Ui::e($titulo) ?> · Control de Cambios</title>
<link rel="icon" href="<?= Ui::e(Ui::favicon()) ?>">
<link rel="preload" href="/assets/fonts/inter-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if (!empty($vendor)) { ?>
<style>
@layer vendor, reset, base, layout, components, pages, utilities;
<?php foreach ($vendor as $r) { ?>
@import url("/<?= Ui::e($r) ?>?v=<?= (int) @filemtime(PUBLIC_PATH . $r) ?>") layer(vendor);
<?php } ?>
</style>
<?php } ?>
<?php foreach (array_merge($base, $hojas ?? array()) as $h) { ?>
<link rel="stylesheet" href="<?= Ui::asset("css/$h.css") ?>">
<?php } ?>
<script>
  // Antes de pintar: los paneles quedan como la persona los dejó (ver js/modules/paneles.js).
  try { for (const k of ['lateral', 'panel']) { const v = localStorage.getItem('cc-' + k); if (v) { document.documentElement.dataset[k] = v; } } } catch (e) {}
</script>
<script type="module" src="<?= Ui::asset('js/main.js') ?>"></script>
