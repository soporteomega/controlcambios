<?php
/**
 * Pantallas de acceso (ingresar, recuperar y definir contraseña): foto a la
 * izquierda y formulario centrado a la derecha (README §6.7).
 */
use Core_Model_Ui as Ui;
?>
<!doctype html>
<html lang="es">
<head>
  <?= Ui::parcial('head', array('titulo' => $this->getTitle() ?: 'Ingresar', 'csrf' => '', 'hojas' => array('pages/auth'))) ?>
  <meta name="robots" content="noindex">
</head>
<body class="auth-body">
  <div class="auth">
    <aside class="auth__panel">
      <img class="auth__foto" src="/skins/page/images/acceso.webp?v=<?= (int) @filemtime(PUBLIC_PATH . 'skins/page/images/acceso.webp') ?>" alt="" width="700" height="700">
      <div class="auth__panel-body">
        <strong>Control de Cambios</strong>
        <p>Solicite, complete y apruebe los controles de cambio en un solo lugar.</p>
      </div>
    </aside>
    <main class="auth__form" id="principal">
      <div class="auth__inner">
        <?= Ui::logo('auth__logo', 'logoopain-azul.svg') ?>
        <?= $this->raw($this->_content) ?>
      </div>
      <p class="auth__credit">Desarrollado por Omega Soluciones Web</p>
    </main>
  </div>
</body>
</html>
