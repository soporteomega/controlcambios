<div class="banner-internas">
  <?= $this->raw($this->banner) ?>
</div>

<?php
$csrfContacto = $this->csrfToken;
$cntVolver = '/page/contacto';
include(APP_PATH . 'modules/page/Views/partials/contacto-formulario.php');
?>
