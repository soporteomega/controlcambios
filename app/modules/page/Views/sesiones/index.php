<?php
use Core_Model_Ui as Ui;

$z = Ui::e($this->zona);
$crea = Core_Model_Permisos::puede('comite.sesiones');
$fmt = fn($patron) => new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, $patron);
$fmtMes = $fmt('MMM');
$fmtDia = $fmt("EEEE d 'de' MMMM '·' HH:mm");

// Próximas primero (las que siguen abiertas), luego el historial.
$abiertas = array_filter($this->sesiones, fn($s) => in_array($s->sesion_estado, array('programada', 'convocada', 'en_curso'), true));
$pasadas = array_filter($this->sesiones, fn($s) => !in_array($s->sesion_estado, array('programada', 'convocada', 'en_curso'), true));

echo Ui::parcial('page-header', array(
	'titulo' => 'Comité',
	'subtitulo' => 'Sesiones, agenda y resultados.',
	'acciones' => $crea ? '<button class="btn btn--main" type="button" data-dialogo="d_nueva">' . Ui::icono('mas') . 'Nueva sesión</button>' : '',
));

$fila = function ($s) use ($z, $fmtMes, $fmtDia) {
	$e = Core_Model_Comite::ESTADOS[$s->sesion_estado];
	$f = new DateTime($s->sesion_fecha);
	$items = (int) $s->items; ?>
  <li>
    <a class="session session--row<?= $s->sesion_estado === 'en_curso' ? ' session--live' : '' ?>" href="<?= $z ?>/sesiones/<?= $s->sesion_estado === 'en_curso' ? 'sala' : 'sesion' ?>?id=<?= Core_Model_IdCrypt::encrypt($s->sesion_id) ?>">
      <span class="session__date"><span><?= Ui::e($f->format('d')) ?></span><small><?= Ui::e(rtrim($fmtMes->format($f), '.')) ?></small></span>
      <span class="session__body">
        <strong>Sesión <?= (int) $s->sesion_numero ?><?= $s->sesion_tipo === 'extraordinaria' ? ' <span class="badge badge--plain badge--warn badge--sm">Extraordinaria</span>' : '' ?></strong>
        <span class="meta"><?= Ui::e(ucfirst($fmtDia->format($f))) ?>, <?= Ui::e($s->comite_nombre) ?>, <?= $items ?> <?= $items === 1 ? 'solicitud' : 'solicitudes' ?></span>
      </span>
      <span class="session__state"><?= Ui::badge($e[0], $e[1]) ?></span>
      <?= Ui::icono('chevron-der', 'todo__go') ?>
    </a>
  </li>
<?php };
?>
<?php if (!$this->sesiones) { ?>
  <section class="card">
    <?= Ui::parcial('empty-state', array(
      'titulo' => 'No hay sesiones',
      'texto' => $crea ? 'Cree la primera sesión y agregue las solicitudes listas para comité.' : 'Cuando lo convoquen a una, aparecerá aquí.',
      'dibujo' => 'calendario',
      'accion' => $crea ? '<button class="btn btn--secondary" type="button" data-dialogo="d_nueva">' . Ui::icono('mas') . 'Nueva sesión</button>' : '',
    )) ?>
  </section>
<?php } else { ?>
  <?php if ($abiertas) { ?>
    <section class="card" aria-labelledby="t-prox">
      <div class="card__head"><h2 id="t-prox">Próximas y en curso</h2><span class="count"><?= count($abiertas) ?></span></div>
      <ul class="session-list"><?php foreach ($abiertas as $s) { $fila($s); } ?></ul>
    </section>
  <?php } ?>
  <?php if ($pasadas) { ?>
    <section class="card" aria-labelledby="t-hist">
      <div class="card__head"><h2 id="t-hist">Historial</h2><span class="count"><?= count($pasadas) ?></span></div>
      <ul class="session-list"><?php foreach ($pasadas as $s) { $fila($s); } ?></ul>
    </section>
  <?php } ?>
<?php } ?>

<?php if ($crea) {
  ob_start(); ?>
  <div class="campos">
    <div class="campo"><label class="campo__etiqueta" for="co">Comité</label><select class="control" id="co" name="comite"><?php foreach ($this->comites as $c) { ?><option value="<?= Core_Model_IdCrypt::encrypt($c->comite_id) ?>"><?= $this->e($c->comite_nombre) ?></option><?php } ?></select></div>
    <div class="campo campo--6"><label class="campo__etiqueta" for="fe">Fecha y hora <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" type="datetime-local" id="fe" name="fecha" required></div>
    <div class="campo campo--6"><label class="campo__etiqueta" for="ti">Tipo</label><select class="control" id="ti" name="tipo"><option value="ordinaria">Ordinaria</option><option value="extraordinaria">Extraordinaria (emergencias)</option></select></div>
    <div class="campo"><label class="campo__etiqueta" for="lu">Lugar o enlace de la reunión</label><input class="control" id="lu" name="lugar" maxlength="255" placeholder="Sala de juntas o enlace de Teams"></div>
  </div>
  <?php echo Ui::parcial('modal', array(
    'id' => 'd_nueva', 'titulo' => 'Nueva sesión', 'accion' => $this->zona . '/sesiones/crear',
    'oculto' => Ui::csrf(), 'cuerpo' => ob_get_clean(), 'boton' => 'Crear sesión', 'clase' => '',
  ));
} ?>
