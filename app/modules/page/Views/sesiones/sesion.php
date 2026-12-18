<?php
use Core_Model_Ui as Ui;

$se = $this->se;
$id = Core_Model_IdCrypt::encrypt($se->sesion_id);
$e = Core_Model_Comite::ESTADOS[$se->sesion_estado];
$z = Ui::e($this->zona);
$oc = Ui::csrf() . '<input type="hidden" name="id" value="' . $id . '">';
$arma = $this->administra && in_array($se->sesion_estado, array('programada', 'convocada'));
$fecha = new DateTime($se->sesion_fecha);
$cuando = ucfirst((new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, "EEEE d 'de' MMMM, h:mm a"))->format($fecha));

// Una sola acción principal (amarilla) según el momento de la sesión.
$acciones = '';
if ($arma) {
	$acciones .= '<button class="btn btn--secondary" type="button" data-dialogo="d_editar">' . Ui::icono('calendario') . 'Cambiar fecha o lugar</button>';
}
if ($se->sesion_estado === 'cerrada' && $this->usuario->empresa_tipo === 'opain') {
	$acciones .= '<a class="btn btn--secondary" href="' . $z . '/sesiones/acta?id=' . $id . '">' . Ui::icono('descargar') . 'Acta en PDF</a>';
}
if ($arma) {
	$acciones .= '<button class="btn btn--icon btn--secondary" type="button" popovertarget="mas-sesion" aria-label="Más acciones">' . Ui::icono('opciones') . '</button>'
		. '<div class="menu-pop menu-pop--anchor" id="mas-sesion" popover><form method="post" action="' . $z . '/sesiones/cancelar">' . $oc . '<button class="menu-pop__danger">' . Ui::icono('x-circulo') . 'Cancelar sesión</button></form></div>';
}
if ($se->sesion_estado === 'en_curso') {
	$acciones .= '<a class="btn btn--main" href="' . $z . '/sesiones/sala?id=' . $id . '">' . Ui::icono('sesion') . 'Entrar a la sesión</a>';
} elseif ($this->administra && $se->sesion_estado === 'programada') {
	$acciones .= '<form method="post" action="' . $z . '/sesiones/convocar">' . $oc . '<button class="btn btn--main">' . Ui::icono('enviar') . 'Enviar convocatoria</button></form>';
} elseif ($this->administra && $se->sesion_estado === 'convocada') {
	$acciones .= '<form method="post" action="' . $z . '/sesiones/iniciar">' . $oc . '<button class="btn btn--main">' . Ui::icono('sesion') . 'Iniciar sesión del comité</button></form>';
}

echo Ui::parcial('page-header', array(
	'titulo' => 'Sesión ' . (int) $se->sesion_numero,
	'migas' => array(array('Comité', $this->zona . '/sesiones'), array('Sesión ' . (int) $se->sesion_numero, null)),
	'acciones' => $acciones,
));
?>
<div class="detail-meta">
  <?= Ui::badge($e[0], $e[1]) ?>
  <span class="meta row row--tight"><?= Ui::icono('calendario', 'icono--16') ?><?= Ui::e($cuando) ?></span>
  <span class="meta"><?= $se->sesion_tipo === 'extraordinaria' ? 'Extraordinaria' : 'Ordinaria' ?></span>
  <?php if ($se->sesion_lugar !== '') { ?><span class="meta row row--tight"><?= Ui::icono('empresa', 'icono--16') ?><?= $this->e($se->sesion_lugar) ?></span><?php } ?>
</div>

<div class="grid">
  <div class="col-8 stack">
    <section class="card" aria-labelledby="t-agenda">
      <div class="card__head"><h2 id="t-agenda">Agenda</h2><span class="count"><?= count($this->agenda) ?></span></div>
      <?php if (!$this->agenda) { ?>
        <?= Ui::parcial('empty-state', array(
          'titulo' => 'La agenda está vacía',
          'texto' => $this->administra ? 'Agregue las solicitudes que se van a tratar desde «Listas para comité».' : 'No hay solicitudes que usted pueda ver en esta agenda.',
          'dibujo' => 'bandeja', 'compacto' => true,
        )) ?>
      <?php } else { ?>
        <ol class="agenda">
          <?php foreach ($this->agenda as $n => $i) {
            $it = Core_Model_IdCrypt::encrypt($i->item_id);
            $r = $i->item_resultado !== '' ? Core_Model_Comite::RESULTADOS[$i->item_resultado] : null; ?>
            <li class="agenda__item">
              <span class="agenda__n" aria-hidden="true"><?= $n + 1 ?></span>
              <div class="agenda__body">
                <div class="agenda__top">
                  <a class="agenda__title" href="<?= $z ?>/solicitud/ver?id=<?= Core_Model_IdCrypt::encrypt($i->solicitud_id) ?>"><?= $this->e($i->solicitud_titulo) ?></a>
                  <?= $r ? Ui::badge($r[0], $r[1]) : '' ?>
                </div>
                <p class="meta"><span class="code"><?= $this->e($i->solicitud_codigo) ?></span> <?= $this->e($i->empresa_nombre) ?>, ejecución <?= Ui::fecha($i->solicitud_inicio) ?><?= $i->item_presentador !== '' ? ', presenta ' . $this->e($i->item_presentador) : '' ?></p>
                <p class="agenda__who"><?= Ui::icono('equipo', 'icono--16') ?><span>Deciden: <?= $this->e(implode(', ', array_map(fn($c) => $c->cargo_nombre, $i->cargos)) ?: 'sin cargos asignados') ?></span></p>
                <?php if ($arma) { ?>
                  <div class="agenda__actions">
                    <form method="post" action="<?= $z ?>/sesiones/mover" class="row row--tight">
                      <?= $oc ?><input type="hidden" name="item" value="<?= $it ?>">
                      <button class="btn btn--ghost btn--sm btn--icon" name="paso" value="-1" aria-label="Subir en la agenda" <?= $n === 0 ? 'disabled' : '' ?>><?= Ui::icono('chevron-abajo', 'icono--flip') ?></button>
                      <button class="btn btn--ghost btn--sm btn--icon" name="paso" value="1" aria-label="Bajar en la agenda" <?= $n === count($this->agenda) - 1 ? 'disabled' : '' ?>><?= Ui::icono('chevron-abajo') ?></button>
                    </form>
                    <a class="btn btn--ghost btn--sm" href="<?= $z ?>/solicitud/paso?id=<?= Core_Model_IdCrypt::encrypt($i->solicitud_id) ?>"><?= Ui::icono('lapiz') ?>Sección de Tecnología</a>
                    <button class="btn btn--ghost btn--sm" type="button" data-dialogo="d_<?= (int) $i->item_id ?>"><?= Ui::icono('persona') ?>Presentador y cargos</button>
                    <form method="post" action="<?= $z ?>/sesiones/quitar"><?= $oc ?><input type="hidden" name="item" value="<?= $it ?>"><button class="btn btn--ghost btn--sm btn--danger"><?= Ui::icono('basura') ?>Quitar</button></form>
                  </div>
                  <?php
                  $tiene = array_map(fn($c) => (int) $c->cargo_id, $i->cargos);
                  ob_start(); ?>
                  <div class="campos">
                    <div class="campo"><label class="campo__etiqueta" for="p<?= (int) $i->item_id ?>">Presentador</label><input class="control" id="p<?= (int) $i->item_id ?>" name="presentador" value="<?= $this->e($i->item_presentador) ?>"></div>
                    <fieldset class="campo"><legend class="campo__etiqueta">Cargos que deciden</legend>
                      <div class="opciones"><?php foreach ($this->cargos as $c) { ?><label class="opcion"><input type="checkbox" name="cargos[]" value="<?= (int) $c->cargo_id ?>" <?= in_array((int) $c->cargo_id, $tiene, true) ? 'checked' : '' ?>><?= $this->e($c->cargo_nombre) ?></label><?php } ?></div>
                    </fieldset>
                  </div>
                  <?php echo Ui::parcial('modal', array(
                    'id' => 'd_' . (int) $i->item_id, 'titulo' => 'Presentador y cargos', 'descripcion' => $i->solicitud_codigo . ' ' . $i->solicitud_titulo,
                    'accion' => $this->zona . '/sesiones/item', 'oculto' => $oc . '<input type="hidden" name="item" value="' . $it . '">',
                    'cuerpo' => ob_get_clean(), 'boton' => 'Guardar', 'clase' => '',
                  )); ?>
                <?php } elseif ($i->item_nota) { ?>
                  <p class="agenda__note"><?= $this->e($i->item_nota) ?></p>
                <?php } ?>
              </div>
            </li>
          <?php } ?>
        </ol>
      <?php } ?>
    </section>

    <?php if ($arma) { ?>
      <section class="card" aria-labelledby="t-listas">
        <div class="card__head"><h2 id="t-listas">Listas para comité</h2><span class="count"><?= count($this->listas) ?></span></div>
        <?php if (!$this->listas) { ?>
          <p class="meta">No hay solicitudes firmadas esperando sesión.</p>
        <?php } else { ?>
          <form class="stack" method="post" action="<?= $z ?>/sesiones/agregar">
            <?= $oc ?>
            <div class="choices choices--list">
              <?php foreach ($this->listas as $s) { ?>
                <label class="choice choice--row">
                  <input type="checkbox" name="solicitudes[]" value="<?= Core_Model_IdCrypt::encrypt($s->solicitud_id) ?>">
                  <span class="choice__body"><span class="choice__title"><?= $this->e($s->solicitud_titulo) ?></span><span class="choice__text"><span class="code"><?= $this->e($s->solicitud_codigo) ?></span> <?= $this->e($s->empresa_nombre) ?>, ejecución <?= Ui::fecha($s->solicitud_inicio) ?></span></span>
                  <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
                </label>
              <?php } ?>
            </div>
            <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('mas') ?>Agregar a la agenda</button></div>
          </form>
        <?php } ?>
      </section>
    <?php } ?>

    <?php if ($se->sesion_notas) { ?>
      <section class="card"><div class="card__head"><h2>Notas</h2></div><p class="prose"><?= nl2br($this->e($se->sesion_notas)) ?></p></section>
    <?php } ?>
  </div>

  <aside class="col-4 stack" data-panel aria-label="Participantes">
    <section class="card" aria-labelledby="t-gente">
      <div class="card__head"><h2 id="t-gente">Participantes</h2><span class="count"><?= count($this->gente) ?></span></div>
      <?php if (!$this->gente) { ?>
        <p class="meta">El comité todavía no tiene personas. Se configuran en Administración.</p>
      <?php } else { ?>
        <ul class="people">
          <?php foreach ($this->gente as $g) { ?>
            <li class="person">
              <span class="avatar avatar--sm" aria-hidden="true"><?= $this->e(Ui::iniciales($g->user_names)) ?></span>
              <span class="person__text"><strong><?= $this->e($g->user_names) ?></strong><span><?= $this->e($g->cargo ?: $g->empresa_nombre) ?></span></span>
              <?= $g->presente ? '<span class="badge badge--plain badge--ok badge--sm">Asistió</span>' : '' ?>
            </li>
          <?php } ?>
        </ul>
      <?php } ?>
    </section>
  </aside>
</div>

<?php if ($arma) {
  ob_start(); ?>
  <div class="campos">
    <div class="campo campo--6"><label class="campo__etiqueta" for="fe">Fecha y hora <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" type="datetime-local" id="fe" name="fecha" required value="<?= date('Y-m-d\TH:i', strtotime($se->sesion_fecha)) ?>"></div>
    <div class="campo campo--6"><label class="campo__etiqueta" for="ti">Tipo</label><select class="control" id="ti" name="tipo"><option value="ordinaria">Ordinaria</option><option value="extraordinaria" <?= $se->sesion_tipo === 'extraordinaria' ? 'selected' : '' ?>>Extraordinaria</option></select></div>
    <div class="campo"><label class="campo__etiqueta" for="lu">Lugar o enlace</label><input class="control" id="lu" name="lugar" value="<?= $this->e($se->sesion_lugar) ?>"></div>
  </div>
  <?php echo Ui::parcial('modal', array(
    'id' => 'd_editar', 'titulo' => 'Cambiar la sesión', 'accion' => $this->zona . '/sesiones/guardar',
    'oculto' => $oc, 'cuerpo' => ob_get_clean(), 'boton' => 'Guardar cambios', 'clase' => '',
  ));
} ?>
