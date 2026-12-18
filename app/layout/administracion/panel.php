<?php
/*
  Layout del panel (/administracion). Todas las pantallas usan el shell de la
  app (app.php, README §8): un solo sistema visual para OPAIN y proveedores.

  Los módulos heredados del sitio web (información general, logs, contenidos…)
  todavía están escritos con Bootstrap y plugins de jQuery. Para ellos app.php
  carga esas librerías en la capa "vendor", la más baja: sus vistas siguen
  funcionando y el shell nuevo no se ve afectado. Ver docs/ui-changelog.md.
*/
$controladorPanel = explode('/', trim((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/'))[1] ?? 'inicio';
$panelHeredado = !in_array($controladorPanel, array(
  '', 'inicio', 'solicitud', 'sesiones', 'previa', 'calendario', 'tablero',
  'empresa', 'usuario', 'rol', 'comite', 'formato', 'auditoria', 'informacion', 'panel',
), true);
// Vistas ya reescritas que todavía usan main.js (editor de texto, ordenar
// filas): cargan los scripts heredados, pero no el CSS de Bootstrap.
$panelScripts = $panelHeredado || in_array($controladorPanel, array('informacion', 'panel'), true);
include __DIR__ . '/app.php';
