<?php use Core_Model_Ui as Ui; ?>
<div class="auth__head">
  <h1>Bienvenidos</h1>
  <p>Ingrese con su correo o usuario de la plataforma.</p>
</div>
<?php if ($this->aviso) { echo Ui::aviso($this->aviso['texto'], $this->aviso['tipo'], $this->aviso['tipo'] === 'error' ? 'alerta' : 'info'); } ?>
<form class="stack auth__fields" method="post" action="/page/acceso/entrar">
  <?= Ui::csrf() ?>
  <div class="campo">
    <label class="campo__etiqueta" for="user">Usuario o correo</label>
    <input class="control" id="user" name="user" value="<?= $this->e($this->recordado) ?>" autocomplete="username" required autofocus>
  </div>
  <div class="campo">
    <label class="campo__etiqueta" for="password">Contraseña</label>
    <div class="pass">
      <input class="control" type="password" id="password" name="password" autocomplete="current-password" required>
      <button class="pass__ver" type="button" data-ver-clave="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= Ui::icono('ojo') ?><?= Ui::icono('ojo-no') ?></button>
    </div>
  </div>
  <?php if (RECORDAR_CUENTA_ENABLED) { ?>
    <label class="check"><input type="checkbox" name="recordar" value="1" <?= $this->recordado !== '' ? 'checked' : '' ?>><span>Recordar mi usuario</span></label>
  <?php } ?>
  <button class="btn btn--main btn--block">Ingresar</button>
  <a class="auth__olvido" href="/page/acceso/olvido">¿Olvidó su contraseña?</a>
</form>
