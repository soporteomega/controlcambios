<?php
use Core_Model_Ui as Ui;

$tonos = array('publicada' => 'ok', 'borrador' => 'warn', 'retirada' => '');
$csrf = '<input type="hidden" name="csrf" value="' . $this->e($this->csrf) . '">';
echo Ui::parcial('page-header', array(
	'titulo' => 'Formatos',
	'subtitulo' => 'Una versión publicada no se modifica; para cambiarla, cree una versión nueva.',
	'acciones' => $this->lista ? '<a class="btn btn--main" href="#crear">' . Ui::icono('mas') . 'Crear versión</a>' : '',
));
?>
<section class="card card--flush">
  <?php if (!$this->lista) { ?>
    <?= Ui::parcial('empty-state', array('dibujo' => 'bandeja', 'titulo' => 'No hay formatos', 'texto' => 'Los formatos se cargan con la instalación del sistema.')) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Formato</th><th scope="col">Versión</th><th scope="col">Estado</th><th scope="col" class="num">Solicitudes</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $v) { $id = Core_Model_IdCrypt::encrypt($v->version_id); ?>
            <tr>
              <td><span class="cell-main"><a class="cell-main__title" href="/administracion/formato/manage?id=<?= $id ?>"><?= $this->e($v->formato_nombre) ?></a><span class="cell-main__sub"><?= $this->e($v->formato_codigo) ?></span></span></td>
              <td data-t="Versión" class="num"><?= $this->e($v->version_numero) ?></td>
              <td data-t="Estado"><?= Ui::badge(ucfirst($v->version_estado), $tonos[$v->version_estado] ?? '') ?></td>
              <td data-t="Solicitudes" class="num"><?= (int) $v->usos ?></td>
              <td>
                <span class="row-actions">
                  <?php if ($v->version_estado === 'borrador') { ?><form method="post" action="/administracion/formato/eliminar"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--ghost btn--danger btn--sm"><?= Ui::icono('basura') ?>Eliminar</button></form><?php } ?>
                  <?php if ($v->version_estado === 'publicada') { ?><form method="post" action="/administracion/formato/retirar"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--ghost btn--sm">Retirar</button></form><?php } ?>
                  <a class="btn btn--ghost btn--sm" target="_blank" rel="noopener" href="/administracion/previa?id=<?= $id ?>"><?= Ui::icono('ojo') ?>Vista previa<span class="sr-only"> (abre otra pestaña)</span></a>
                  <a class="btn btn--secondary btn--sm" href="/administracion/formato/manage?id=<?= $id ?>"><?= $v->version_estado === 'borrador' ? Ui::icono('lapiz') . 'Editar' : 'Ver' ?></a>
                </span>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  <?php } ?>
</section>

<?php if ($this->lista) { ?>
  <section class="card" id="crear" aria-labelledby="t-crear">
    <form class="stack" method="post" action="/administracion/formato/clonar">
      <?= $csrf ?>
      <div class="section-title"><h2 id="t-crear">Crear versión o formato</h2><p>Parte de una copia, así las solicitudes que usan la versión publicada se siguen viendo igual. Deje vacíos el código y el nombre para una versión nueva del mismo formato.</p></div>
      <div class="campos">
        <div class="campo campo--4"><label class="campo__etiqueta" for="de">Copiar de</label><select class="control" id="de" name="id"><?php foreach ($this->lista as $v) { ?><option value="<?= Core_Model_IdCrypt::encrypt($v->version_id) ?>"><?= $this->e("{$v->formato_codigo} v{$v->version_numero}") ?></option><?php } ?></select></div>
        <div class="campo campo--2"><label class="campo__etiqueta" for="nu">Versión nueva <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" id="nu" name="numero" required maxlength="20" placeholder="4.0"></div>
        <div class="campo campo--3"><label class="campo__etiqueta" for="cd">Código</label><input class="control" id="cd" name="codigo" maxlength="40" placeholder="GTE-FR-0030"></div>
        <div class="campo campo--3"><label class="campo__etiqueta" for="no">Nombre</label><input class="control" id="no" name="nombre" maxlength="190"></div>
      </div>
      <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('copiar') ?>Crear borrador</button></div>
    </form>
  </section>
<?php } ?>
