<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $this->eText($this->_titlepage) ?></title>
  <?php $infopageModel = new Page_Model_DbTable_Informacion();
  $infopage = $infopageModel->getById(1);
  ?>

  <?php // Modo claro / oscuro, antes del primer pintado. Ver el comentario del
        // mismo script en app/layout/administracion/panel.php. ?>
  <script src="/skins/tema.js?v=<?= filemtime(PUBLIC_PATH . 'skins/tema.js') ?>"></script>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="/components/bootstrap/css/bootstrap.min.css">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="/components/Font-Awesome/css/all.min.css">
  <!-- CSS Global -->
  <?php // La misma escala que usa el sitio publico. Ver /skins/tokens.css. ?>
  <link rel="stylesheet" href="/skins/tokens.css?v=<?= filemtime(PUBLIC_PATH . 'skins/tokens.css') ?>">
  <?php // Transicion entre pantallas. Antes que global.css, que apaga el
        // desplazamiento para el panel. Ver /skins/transiciones.css. ?>
  <link rel="stylesheet" href="/skins/transiciones.css?v=<?= filemtime(PUBLIC_PATH . 'skins/transiciones.css') ?>">

  <link rel="stylesheet" href="/skins/administracion/css/global.css?v=<?= filemtime(PUBLIC_PATH . 'skins/administracion/css/global.css') ?>">

  <link rel="shortcut icon" href="/images/<?= $this->mediaFile($infopage->info_pagina_favicon) ?>">

</head>

<body class="auth-page">
  <div class="auth-background"></div>

  <div class="auth-layout">
    <main class="auth-main">
      <div class="auth-card">
        <div class="auth-card-header">
          <div class="auth-logo">
            <img src="/skins/administracion/images/logo-horizontal.png" alt="Logo">
          </div>
        </div>

        <div class="auth-card-content">
          <?= $this->raw($this->_content) ?>
        </div>
      </div>

      <footer class="auth-footer">
        <p>&copy; <?php echo date('Y') ?> Todos los derechos reservados | Diseñado por <a
            href="https://omegasolucionesweb.com" target="_blank">OMEGA SOLUCIONES WEB</a></p>
        <p>info@omegawebsystems.com | 318 642 5229 | 350 708 7228</p>
      </footer>
    </main>
  </div>

  <!-- jQuery -->
  <script src="/components/jquery/jquery-4.0.0.min.js"></script>

  <!-- Bootstrap JS -->
  <script src="/components/bootstrap/js/bootstrap.bundle.min.js"></script>
  <?php include APP_PATH . 'layout/partials/cookies-consent.php'; ?>

</body>

</html>