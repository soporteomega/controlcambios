<?php
/**
 * Pantallas de acceso (ingresar, recuperar y definir contraseña): formulario a
 * la izquierda y panel de marca a la derecha (README §6.8).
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
    <main class="auth__form" id="principal">
      <div class="auth__inner">
        <span class="auth__brand"><span class="side__logo"><img src="/skins/page/images/logo-o.png" alt="" width="30" height="26"></span><strong>Control de Cambios</strong></span>
        <?= $this->raw($this->_content) ?>
      </div>
      <p class="auth__credit">Desarrollado por Omega Soluciones Web</p>
    </main>
    <aside class="auth__panel">
      <?= Ui::logo('auth__logo') ?>
      <div class="auth__panel-body">
        <h2>Cada cambio, claro y a tiempo.</h2>
        <p>Solicite, complete y apruebe los controles de cambio en un solo lugar, con su historial completo.</p>
        <ol class="auth__steps">
          <li>OPAIN asigna la solicitud</li>
          <li>El proveedor la diligencia</li>
          <li>El comité decide</li>
        </ol>
      </div>
    </aside>
  </div>
</body>
</html>
