<?php use Core_Model_Ui as Ui; ?>
<div class="auth__head">
  <h1>Defina su contraseña</h1>
  <p>Cuenta: <strong><?= $this->e($this->cuenta) ?></strong></p>
</div>
<?php if ($this->aviso) { echo Ui::aviso($this->aviso['texto'], $this->aviso['tipo'], 'alerta'); } ?>
<form class="stack auth__fields" method="post" action="/page/acceso/clave">
  <?= Ui::csrf() ?>
  <input type="hidden" name="code" value="<?= $this->e($this->codigo) ?>">
  <div class="campo">
    <label class="campo__etiqueta" for="password">Contraseña nueva</label>
    <div class="pass">
      <input class="control" type="password" id="password" name="password" autocomplete="new-password" minlength="8" maxlength="16" aria-describedby="ayuda" required>
      <button class="pass__ver" type="button" data-ver-clave="password" aria-label="Mostrar contraseña" aria-pressed="false"><?= Ui::icono('ojo') ?><?= Ui::icono('ojo-no') ?></button>
    </div>
    <span class="campo__ayuda" id="ayuda">De 8 a 16 caracteres, con mayúscula, minúscula y número.</span>
  </div>
  <div class="campo"><label class="campo__etiqueta" for="re_password">Repita la contraseña</label><input class="control" type="password" id="re_password" name="re_password" autocomplete="new-password" required></div>
  <button class="btn btn--main btn--block"><?= Ui::icono('guardar') ?>Guardar contraseña</button>
</form>
