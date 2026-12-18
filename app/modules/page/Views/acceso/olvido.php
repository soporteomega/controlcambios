<?php use Core_Model_Ui as Ui; ?>
<div class="auth__head">
  <a class="meta-link" href="/page/acceso"><?= Ui::icono('chevron-izq', 'icono--16') ?>Volver a ingresar</a>
  <h1>Recuperar contraseña</h1>
  <p>Escriba su correo y le enviaremos un enlace para cambiarla.</p>
</div>
<?php if ($this->aviso) { echo Ui::aviso($this->aviso['texto'], $this->aviso['tipo'], $this->aviso['tipo'] === 'error' ? 'alerta' : 'check'); } ?>
<form class="stack auth__fields" method="post" action="/page/acceso/enlace">
  <?= Ui::csrf() ?>
  <div class="campo"><label class="campo__etiqueta" for="email">Correo</label><input class="control" type="email" id="email" name="email" autocomplete="email" required autofocus></div>
  <button class="btn btn--main btn--block"><?= Ui::icono('correo') ?>Enviar enlace</button>
</form>
