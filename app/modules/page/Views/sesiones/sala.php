<?php
use Core_Model_Ui as Ui;

$se = $this->se;
$i = $this->actual;
$x = $this->x;
$id = Core_Model_IdCrypt::encrypt($se->sesion_id);
$z = Ui::e($this->zona);
$oc = Ui::csrf() . '<input type="hidden" name="id" value="' . $id . '">' . ($i ? '<input type="hidden" name="item" value="' . Core_Model_IdCrypt::encrypt($i->item_id) . '">' : '');
$total = count($this->agenda);
$pos = 0;
foreach ($this->agenda as $n => $a) {
	if ($i && $a->item_id == $i->item_id) {
		$pos = $n + 1;
	}
}
?>
<div class="sala" data-sala="<?= $id ?>" data-huella="<?= $this->huella ?>">
  <header class="sala__head">
    <nav class="crumbs" aria-label="Ruta">
      <a href="<?= $z ?>/sesiones">Comité</a><?= Ui::icono('chevron-der') ?><a href="<?= $z ?>/sesiones/sesion?id=<?= $id ?>">Sesión <?= (int) $se->sesion_numero ?></a><?= Ui::icono('chevron-der') ?><span aria-current="page">Sala</span>
    </nav>
    <div class="sala__live"><span class="sala__pulse" aria-hidden="true"></span>Sesión en curso<?= $pos ? ', punto ' . $pos . ' de ' . $total : '' ?></div>
    <?php if ($i) { ?>
      <h1 class="sala__titulo"><?= $this->e($i->solicitud_titulo) ?></h1>
      <p class="sala__sub"><span class="code"><?= $this->e($i->solicitud_codigo) ?></span> <?= $this->e($i->empresa_nombre) ?>, revisión <?= (int) $i->revision_numero ?><?= $i->item_presentador !== '' ? ', presenta ' . $this->e($i->item_presentador) : '' ?></p>
    <?php } else { ?>
      <h1 class="sala__titulo">Esperando el siguiente punto</h1>
      <p class="sala__sub">Esta pantalla se actualiza sola cuando se presente una solicitud.</p>
    <?php } ?>
  </header>

  <div class="grid">
    <div class="col-8 stack">
      <?php if ($i) { ?>
        <section class="card sala__cargos" data-cargos aria-live="polite"><?= Page_sesionesController::cargosHtml($i) ?></section>

        <?php foreach ($i->cargos as $c) {
          if (!Core_Model_Comite::puedeDecidir($c)) { continue; }
          $k = (int) $c->cargo_id;
          $ya = json_decode((string) $c->aprobacion_secciones, true) ?: array(); ?>
          <section class="card decision" aria-labelledby="t-dec<?= $k ?>">
            <div class="card__head"><h2 id="t-dec<?= $k ?>">Su decisión como <?= $this->e($c->cargo_nombre) ?></h2><?= $c->aprobacion_id ? '<span class="badge badge--plain badge--ok badge--sm">Registrada</span>' : '' ?></div>
            <?php if ($c->aprobacion_id) { ?><p class="meta">Ya decidió. La puede cambiar mientras el punto siga abierto.</p><?php } ?>
            <form class="stack" method="post" action="<?= $z ?>/sesiones/decidir" data-decision>
              <?= $oc ?><input type="hidden" name="cargo" value="<?= Core_Model_IdCrypt::encrypt($k) ?>">
              <fieldset>
                <legend class="sr-only">Decisión</legend>
                <div class="choices choices--two">
                  <?php foreach (array('aprobar' => array('Aprobar', 'El cambio puede ejecutarse en la ventana propuesta.', 'check-circulo'), 'observar' => array('Devolver para corregir', 'La empresa recibe lo que debe ajustar.', 'alerta')) as $v => $t) { ?>
                    <label class="choice choice--<?= $v ?>">
                      <input type="radio" name="decision" value="<?= $v ?>" required <?= $c->aprobacion_decision === $v ? 'checked' : '' ?>>
                      <span class="choice__icon"><?= Ui::icono($t[2]) ?></span>
                      <span class="choice__body"><span class="choice__title"><?= $t[0] ?></span><span class="choice__text"><?= $t[1] ?></span></span>
                      <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
                    </label>
                  <?php } ?>
                </div>
              </fieldset>
              <fieldset class="stack obs" data-obs>
                <legend class="campo__etiqueta">Qué se debe corregir</legend>
                <p class="campo__ayuda">Escriba solo en las secciones que deben cambiar. Esto es lo que le llega a la empresa.</p>
                <?php foreach ($x->formato->secciones as $s => $sec) {
                  if ($sec['responsable'] === 'secretario') { continue; } ?>
                  <div class="campo"><label class="campo__etiqueta" for="o<?= "{$k}_$s" ?>"><?= $this->e($sec['titulo']) ?></label><textarea class="control control--short" id="o<?= "{$k}_$s" ?>" name="obs[<?= $s ?>]"><?= $this->e($ya[$s] ?? '') ?></textarea></div>
                <?php } ?>
              </fieldset>
              <div class="campo">
                <label class="campo__etiqueta" for="c<?= $k ?>">Comentario interno <span class="muted">(opcional)</span></label>
                <textarea class="control control--short" id="c<?= $k ?>" name="comentario" aria-describedby="c<?= $k ?>-ayuda"><?= $this->e($c->aprobacion_comentario) ?></textarea>
                <p class="campo__ayuda" id="c<?= $k ?>-ayuda">La empresa no lo ve.</p>
              </div>
              <div class="form-actions form-actions--end"><button class="btn btn--main"><?= Ui::icono('check') ?>Registrar decisión</button></div>
            </form>
          </section>
        <?php } ?>

        <div class="acc-group">
          <?php $v = $x->valores; foreach ($x->formato->secciones as $s => $sec) { ?>
            <details class="acc" <?= in_array($s, array('general', 'ventana')) ? 'open' : '' ?>>
              <summary><?= $this->e($sec['numero'] . '. ' . $sec['titulo']) ?></summary>
              <div><?= Core_Model_Formato_Pintor::lectura($sec, $v, $x->archivos) ?></div>
            </details>
          <?php } ?>
        </div>
      <?php } else { ?>
        <section class="card">
          <?= Ui::parcial('empty-state', array('titulo' => 'Ningún punto en pantalla', 'texto' => 'Cuando el secretario presente una solicitud, aparecerá aquí sin recargar.', 'dibujo' => 'calendario')) ?>
        </section>
      <?php } ?>
    </div>

    <aside class="col-4 stack">
      <section class="card" aria-labelledby="t-ag">
        <div class="card__head"><h2 id="t-ag">Agenda</h2><span class="count"><?= $total ?></span></div>
        <ol class="agenda agenda--compact">
          <?php foreach ($this->agenda as $n => $a) {
            $r = $a->item_resultado !== '' ? Core_Model_Comite::RESULTADOS[$a->item_resultado] : null;
            $ahora = $a->item_estado === 'presentando'; ?>
            <li class="agenda__item<?= $ahora ? ' agenda__item--now' : '' ?>"<?= $ahora ? ' aria-current="step"' : '' ?>>
              <span class="agenda__n" aria-hidden="true"><?= $r ? Ui::icono('check', 'icono--14') : $n + 1 ?></span>
              <div class="agenda__body">
                <span class="agenda__title"><?= $this->e($a->solicitud_titulo) ?></span>
                <span class="meta code"><?= $this->e($a->solicitud_codigo) ?></span>
              </div>
              <div class="agenda__side">
                <?php if ($r) {
                  echo Ui::badge($r[0], $r[1]);
                } elseif ($ahora) {
                  echo '<span class="badge badge--plain badge--purple">En pantalla</span>';
                } elseif ($this->administra) { ?>
                  <form method="post" action="<?= $z ?>/sesiones/presentar"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="item" value="<?= Core_Model_IdCrypt::encrypt($a->item_id) ?>"><button class="btn btn--secondary btn--sm">Presentar</button></form>
                <?php } ?>
              </div>
            </li>
          <?php } ?>
        </ol>
      </section>

      <?php if ($this->administra) { ?>
        <?php if ($i) { ?>
          <section class="card" aria-labelledby="t-cerrar">
            <form class="stack" method="post" action="<?= $z ?>/sesiones/cerraritem">
              <?= $oc ?>
              <div class="section-title"><h2 id="t-cerrar">Cerrar este punto</h2><p>El resultado sale de las decisiones y ya no cambia.</p></div>
              <div class="campo"><label class="campo__etiqueta" for="nota">Nota para el acta</label><textarea class="control control--short" id="nota" name="nota"></textarea></div>
              <div class="stack stack--tight">
                <button class="btn btn--block"><?= Ui::icono('check-circulo') ?>Cerrar con el resultado</button>
                <button class="btn btn--secondary btn--block" name="aplazar" value="1"><?= Ui::icono('reloj') ?>Aplazar a otra sesión</button>
                <a class="btn btn--ghost btn--block" href="<?= $z ?>/solicitud/paso?id=<?= Core_Model_IdCrypt::encrypt($i->solicitud_id) ?>&amp;s=tecnologia"><?= Ui::icono('lapiz') ?>Sección de Tecnología</a>
              </div>
            </form>
          </section>
        <?php } ?>
        <details class="acc">
          <summary><span class="acc__title"><strong>Asistencia y notas</strong><span class="meta">Quién estuvo y qué se dijo</span></span></summary>
          <form class="stack" method="post" action="<?= $z ?>/sesiones/asistencia">
            <?= $oc ?>
            <fieldset class="stack stack--tight"><legend class="campo__etiqueta">Asistentes</legend>
              <?php foreach ($this->gente as $g) { ?>
                <label class="check"><input type="checkbox" name="presentes[]" value="<?= Core_Model_IdCrypt::encrypt($g->user_id) ?>" <?= $g->presente ? 'checked' : '' ?>><span><?= $this->e($g->user_names) ?> <span class="meta"><?= $this->e($g->cargo ?: $g->empresa_nombre) ?></span></span></label>
              <?php } ?>
            </fieldset>
            <div class="campo"><label class="campo__etiqueta" for="notas">Notas de la sesión</label><textarea class="control" id="notas" name="notas"><?= $this->e($se->sesion_notas) ?></textarea></div>
            <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('guardar') ?>Guardar</button></div>
          </form>
        </details>
        <section class="card" aria-labelledby="t-fin">
          <form class="stack" method="post" action="<?= $z ?>/sesiones/cerrar">
            <?= $oc ?>
            <div class="section-title"><h2 id="t-fin">Terminar la sesión</h2><p>Los puntos sin cerrar quedan aplazados.</p></div>
            <button class="btn btn--secondary btn--block"><?= Ui::icono('candado') ?>Terminar sesión</button>
          </form>
        </section>
      <?php } ?>
    </aside>
  </div>
</div>
