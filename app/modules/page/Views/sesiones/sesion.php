<?php
use Core_Model_Ui as Ui;

$se = $this->se;
$id = Core_Model_IdCrypt::encrypt($se->sesion_id);
$z = Ui::e($this->zona);
$oc = Ui::csrf() . '<input type="hidden" name="id" value="' . $id . '">';
$modales = '';

echo Ui::parcial('page-header', array(
	'titulo' => 'Sesión ' . (int) $se->sesion_numero,
	'migas' => array(array('Comité', $this->zona . '/sesiones'), array('Sesión ' . (int) $se->sesion_numero, null)),
	'acciones' => '<a class="btn btn--secondary" href="' . $z . '/sesiones/acta?id=' . $id . '">' . Ui::icono('descargar') . 'Acta en PDF</a>',
));
?>
<div class="detail-meta">
  <span class="meta row row--tight"><?= Ui::icono('calendario', 'icono--16') ?><?= Ui::fecha($se->sesion_fecha, false) ?></span>
  <span class="meta"><?= Ui::e($se->comite_nombre) ?></span>
</div>

<div class="grid">
  <div class="col-8 stack">
    <section class="card" aria-labelledby="t-decididas">
      <div class="card__head"><h2 id="t-decididas">Solicitudes decididas</h2><span class="count"><?= count($this->decididas) ?></span></div>
      <?php if (!$this->decididas) {
        echo Ui::parcial('empty-state', array('titulo' => 'Sin solicitudes', 'texto' => 'No hay solicitudes que usted pueda ver en esta sesión.', 'dibujo' => 'bandeja', 'compacto' => true));
      } else { ?>
        <ol class="decided">
          <?php foreach ($this->decididas as $i) {
            $it = (int) $i->item_id;
            $r = Core_Model_Comite::RESULTADOS[$i->item_resultado] ?? null; ?>
            <li class="decided__item">
              <div class="decided__top">
                <a class="decided__title" href="<?= $z ?>/solicitud/ver?id=<?= Core_Model_IdCrypt::encrypt($i->solicitud_id) ?>"><?= $this->e($i->solicitud_titulo) ?></a>
                <?= $r ? Ui::badge($r[0], $r[1]) : '' ?>
              </div>
              <p class="meta"><span class="code"><?= $this->e($i->solicitud_codigo) ?></span> <?= $this->e($i->empresa_nombre) ?>, revisión <?= (int) $i->revision_numero ?></p>
              <?php foreach ($i->cargos as $c) { ?>
                <p class="decided__who"><?= $this->e($c->aprobacion_nombre) ?>, <?= $this->e($c->cargo_nombre) ?>, <?= Ui::fecha($c->aprobacion_fecha) ?></p>
                <?php foreach (array_filter(array_merge(array($c->aprobacion_comentario), array_values(json_decode((string) $c->aprobacion_secciones, true) ?: array()))) as $t) { ?><p class="decided__note"><?= $this->e($t) ?></p><?php } ?>
              <?php } ?>
              <?php if ($i->item_nota) { ?><p class="decided__note"><?= $this->e($i->item_nota) ?></p><?php } ?>
              <?php if ($this->administra) { ?>
                <div><button class="btn btn--ghost btn--sm" type="button" data-dialogo="d_mover<?= $it ?>"><?= Ui::icono('lapiz') ?>Corregir número de sesión</button></div>
                <?php $modales .= Ui::parcial('modal', array(
                  'id' => 'd_mover' . $it, 'titulo' => 'Corregir número de sesión', 'descripcion' => $i->solicitud_codigo . ' pasa a la sesión que escriba. Si no existe, se crea.',
                  'accion' => $this->zona . '/sesiones/mover', 'oculto' => $oc . '<input type="hidden" name="item" value="' . Core_Model_IdCrypt::encrypt($it) . '">',
                  'cuerpo' => '<div class="campo"><label class="campo__etiqueta" for="n' . $it . '">Sesión n.º</label><input class="control" type="number" min="1" max="' . Core_Model_Comite::MAX_SESION . '" id="n' . $it . '" name="numero" required value="' . (int) $se->sesion_numero . '"></div>',
                  'boton' => 'Guardar',
                )); ?>
              <?php } ?>
            </li>
          <?php } ?>
        </ol>
      <?php } ?>
    </section>
  </div>

  <aside class="col-4 stack" data-panel aria-label="Notas">
    <section class="card" aria-labelledby="t-notas">
      <div class="card__head"><h2 id="t-notas">Notas</h2></div>
      <?php if ($this->administra) { ?>
        <form class="stack stack--tight" method="post" action="<?= $z ?>/sesiones/notas">
          <?= $oc ?>
          <div class="campo"><label class="campo__etiqueta" for="notas">Asistentes, acuerdos u otras notas <span class="muted">(opcional)</span></label><textarea class="control" id="notas" name="notas" aria-describedby="notas-a"><?= $this->e($se->sesion_notas) ?></textarea><p class="campo__ayuda" id="notas-a">Salen en el acta.</p></div>
          <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('guardar') ?>Guardar notas</button></div>
        </form>
      <?php } elseif ((string) $se->sesion_notas !== '') { ?>
        <p class="prose"><?= $this->e($se->sesion_notas) ?></p>
      <?php } else { ?>
        <p class="meta">Sin notas.</p>
      <?php } ?>
    </section>
  </aside>
</div>
<?= $modales ?>
