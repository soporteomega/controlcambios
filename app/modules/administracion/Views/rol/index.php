<?php
use Core_Model_Ui as Ui;

echo Ui::parcial('page-header', array(
	'titulo' => 'Roles y permisos',
	'subtitulo' => 'Cada rol es una plantilla. Los ajustes puntuales se hacen en cada usuario y no se pierden al cambiar la plantilla.',
));
?>
<div class="acc-group">
  <?php foreach ($this->roles as $r) {
    $n = (int) $r->usuarios;
    $marcados = count($this->tiene[$r->rol_id] ?? array()); ?>
    <details class="acc">
      <summary>
        <span class="acc__title"><strong><?= $this->e($r->rol_nombre) ?></strong><span class="meta"><?= $this->e($r->rol_descripcion) ?></span></span>
        <span class="acc__side meta"><?= $n ?> <?= $n === 1 ? 'usuario' : 'usuarios' ?>, <?= $marcados ?> <?= $marcados === 1 ? 'permiso' : 'permisos' ?></span>
      </summary>
      <form class="stack" method="post" action="/administracion/rol/save">
        <input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="id" value="<?= Core_Model_IdCrypt::encrypt($r->rol_id) ?>">
        <fieldset>
          <legend class="sr-only">Permisos de <?= $this->e($r->rol_nombre) ?></legend>
          <div class="checks">
            <?php foreach ($this->permisos as $p) {
              if ($p->permiso_ambito === 'opain' && $r->rol_ambito !== 'opain') { continue; } ?>
              <label class="check"><input type="checkbox" name="permisos[]" value="<?= $this->e($p->permiso_codigo) ?>" <?= isset($this->tiene[$r->rol_id][$p->permiso_codigo]) ? 'checked' : '' ?>><span><?= $this->e($p->permiso_nombre) ?></span></label>
            <?php } ?>
          </div>
        </fieldset>
        <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('guardar') ?>Guardar plantilla</button></div>
      </form>
    </details>
  <?php } ?>
</div>
