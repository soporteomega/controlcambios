<?php
use Core_Model_Ui as Ui;

$v = $this->f->version;
echo Ui::parcial('page-header', array(
	'titulo' => $v->formato_nombre,
	'subtitulo' => "{$v->formato_codigo}, versión {$v->version_numero}",
	'migas' => array(array('Formatos', '/administracion/formato'), array('Vista previa', null)),
	'acciones' => '<span class="badge badge--plain badge--warn">Vista previa: nada se guarda</span>',
));
?>
<form class="stack previa" data-wizard-previa>
  <?php foreach ($this->f->secciones as $s) { ?>
    <section class="card wizard-card">
      <div class="step-head">
        <span class="step-head__num step-head__num--quiet" aria-hidden="true"><?= $this->e($s['numero']) ?></span>
        <div class="step-head__text">
          <h2><?= $this->e($s['titulo']) ?></h2>
          <?php if (!empty($s['ayuda'])) { ?><p><?= $this->e($s['ayuda']) ?></p><?php } ?>
        </div>
        <span class="badge badge--plain badge--sm"><?= Ui::icono('persona', 'icono--14') ?>La diligencia: <?= $this->e(Core_Model_Formato::RESPONSABLES[$s['responsable']]) ?></span>
      </div>
      <?= Core_Model_Formato_Pintor::formulario($s, array()) ?>
    </section>
  <?php } ?>
</form>
