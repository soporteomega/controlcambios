<?php
use Core_Model_Ui as Ui;

echo Ui::parcial('page-header', array(
	'titulo' => 'Cargos del comité',
	'subtitulo' => 'Quién puede aprobar o devolver en cada comité y quién lo sigue.',
));
?>
<div class="grid">
  <section class="card card--flush col-8" aria-label="Comités">
    <?php if (!$this->lista) { ?>
      <?= Ui::parcial('empty-state', array('dibujo' => 'bandeja', 'titulo' => 'Todavía no hay comités', 'texto' => 'Cree el primero con el formulario de la derecha.')) ?>
    <?php } else { ?>
      <div class="tabla-caja">
        <table class="tabla tabla--tarjetas">
          <thead><tr><th scope="col">Comité</th><th scope="col" class="num">Cargos que deciden</th><th scope="col" class="num">Asistentes</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
          <tbody>
            <?php foreach ($this->lista as $c) { $url = '/administracion/comite/manage?id=' . Core_Model_IdCrypt::encrypt($c->comite_id); ?>
              <tr>
                <td><span class="cell-main"><a class="cell-main__title" href="<?= $url ?>"><?= $this->e($c->comite_nombre) ?></a></span></td>
                <td data-t="Cargos" class="num"><?= (int) $c->cargos ?></td>
                <td data-t="Asistentes" class="num"><?= (int) $c->miembros ?></td>
                <td><span class="row-actions"><a class="btn btn--secondary btn--sm" href="<?= $url ?>"><?= Ui::icono('ajustes') ?>Configurar</a></span></td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    <?php } ?>
  </section>
  <aside class="col-4">
    <section class="card" aria-labelledby="t-nuevo">
      <form class="stack stack--tight" method="post" action="/administracion/comite/save">
        <input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>">
        <div class="section-title"><h2 id="t-nuevo">Nuevo comité</h2></div>
        <div class="campo"><label class="campo__etiqueta" for="n">Nombre</label><input class="control" id="n" name="comite_nombre" maxlength="190" required></div>
        <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('mas') ?>Crear comité</button></div>
      </form>
    </section>
  </aside>
</div>
