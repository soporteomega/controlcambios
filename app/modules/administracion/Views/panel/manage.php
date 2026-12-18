<?php
use Core_Model_Ui as Ui;

$x = $this->content;
$req = ' <span class="obligatorio" aria-hidden="true">*</span>';
echo Ui::parcial('page-header', array(
	'titulo' => $x ? 'Editar enlace' : 'Crear enlace',
	'migas' => array(array('Enlaces e ingresos', '/administracion/panel'), array($x ? $x->enlaces_titulo : 'Crear enlace', null)),
));
?>
<section class="card">
  <form class="form-card" method="post" action="<?= $this->e($this->routeform) ?>">
    <input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="csrf_section" value="<?= $this->e($this->csrf_section) ?>">
    <?php if ($x) { ?><input type="hidden" name="id" value="<?= Core_Model_IdCrypt::encrypt($x->enlaces_id) ?>"><?php } ?>
    <div class="campos">
      <div class="campo campo--6"><label class="campo__etiqueta" for="enlaces_titulo">Título<?= $req ?></label><input class="control" id="enlaces_titulo" name="enlaces_titulo" value="<?= $this->e($x->enlaces_titulo ?? '') ?>" required></div>
      <div class="campo campo--6"><label class="campo__etiqueta" for="enlaces_link">Dirección<?= $req ?></label><input class="control" id="enlaces_link" name="enlaces_link" value="<?= $this->e($x->enlaces_link ?? '') ?>" inputmode="url" required></div>
    </div>
    <div class="form-actions form-actions--end">
      <a class="btn btn--ghost" href="/administracion/panel">Cancelar</a>
      <button class="btn btn--main"><?= Ui::icono('guardar') ?>Guardar</button>
    </div>
  </form>
</section>
