<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Generador De Administradores</title>
  <!-- Jquery -->
  <script src="/components/jquery/jquery-4.0.0.min.js"></script>

  <!-- Bootstrap Js -->
  <script src="/components/bootstrap/js/bootstrap.bundle.min.js"></script>
  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="/components/bootstrap/css/bootstrap.min.css">
  <!-- FontAwesome -->
  <link rel="stylesheet" href="/components/Font-Awesome/css/all.min.css">
  <!-- Global CSS -->
  <link rel="stylesheet" href="/skins/tokens.css?v=<?= filemtime(PUBLIC_PATH . 'skins/tokens.css') ?>">
  <?php // Transicion entre pantallas. Ver /skins/transiciones.css. ?>
  <link rel="stylesheet" href="/skins/transiciones.css?v=<?= filemtime(PUBLIC_PATH . 'skins/transiciones.css') ?>">
  <link rel="stylesheet" href="/skins/administracion/css/global.css?v=<?= filemtime(PUBLIC_PATH . 'skins/administracion/css/global.css') ?>">
</head>

<body>
  <?= $this->raw($this->_content) ?>
  <?php include APP_PATH . 'layout/partials/cookies-consent.php'; ?>
</body>

</html>