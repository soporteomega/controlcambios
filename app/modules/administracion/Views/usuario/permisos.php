<?php
use Core_Model_Ui as Ui;

$u = $this->cuenta;
$id = Core_Model_IdCrypt::encrypt($u->user_id);
echo Ui::parcial('page-header', array(
	'titulo' => $this->titlesection,
	'subtitulo' => 'Los roles ya traen sus permisos. Ajuste aquí solo las excepciones.',
	'migas' => array(array('Usuarios', '/administracion/usuario'), array($u->user_names, '/administracion/usuario/manage?id=' . $id), array('Permisos', null)),
));
?>
<form method="post" action="/administracion/usuario/permisos" class="stack">
  <input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>">
  <section class="card card--flush">
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Permiso</th><th scope="col">Viene de</th><th scope="col">Resultado</th><th scope="col">Ajuste para este usuario</th></tr></thead>
        <tbody>
          <?php $grupo = ''; foreach ($this->permisos as $p) {
            if ($grupo !== $p->permiso_grupo) { $grupo = $p->permiso_grupo; ?>
              <tr class="tabla__grupo"><th colspan="4" scope="colgroup"><?= $this->e($grupo) ?></th></tr>
            <?php }
            $puede = Core_Model_Permisos::puedeOtorgar($p->permiso_codigo); ?>
            <tr>
              <td><?= $this->e($p->permiso_nombre) ?></td>
              <td data-t="Viene de" class="cell-muted"><?= $this->e($p->roles ? 'Rol: ' . $p->roles : ($p->userper_efecto === 'agregado' ? 'Agregado a este usuario' : 'Ninguno')) ?></td>
              <td data-t="Resultado"><?= $p->efectivo ? '<span class="badge badge--ok">Permitido</span>' : '<span class="badge">No permitido</span>' ?></td>
              <td data-t="Ajuste">
                <?php if ($puede) { ?>
                  <select class="control" aria-label="Ajuste de <?= $this->e($p->permiso_nombre) ?>" name="p[<?= $this->e($p->permiso_codigo) ?>]"><?php foreach (array('' => 'Según su rol', 'agregado' => 'Permitir siempre', 'quitado' => 'Quitar') as $k => $t) { ?><option value="<?= $k ?>" <?= (string) $p->userper_efecto === $k ? 'selected' : '' ?>><?= $t ?></option><?php } ?></select>
                <?php } else { ?><span class="cell-muted">No lo puede cambiar: usted no lo tiene</span><?php } ?>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  </section>
  <div class="form-actions form-actions--end sticky-actions">
    <a class="btn btn--ghost" href="/administracion/usuario">Volver</a>
    <button class="btn btn--main"><?= Ui::icono('guardar') ?>Guardar permisos</button>
  </div>
</form>
