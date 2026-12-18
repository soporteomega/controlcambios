<?php
use Core_Model_Ui as Ui;

$sinLeer = 0;
$dias = array();
$hoy = date('Y-m-d');
$ayer = date('Y-m-d', strtotime('-1 day'));
$fmtDia = class_exists('IntlDateFormatter') ? new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, 'America/Bogota', null, "EEEE d 'de' MMMM") : null;
foreach ($this->lista as $x) {
	$sinLeer += $x->notificacion_leida ? 0 : 1;
	$d = substr($x->notificacion_fecha, 0, 10);
	$etiqueta = $d === $hoy ? 'Hoy' : ($d === $ayer ? 'Ayer' : ($fmtDia ? ucfirst($fmtDia->format(strtotime($d))) : Ui::fecha($d, false)));
	$dias[$etiqueta][] = $x;
}

$acciones = '';
if ($sinLeer) {
	$acciones = '<form method="post" action="' . Ui::e($this->zona) . '/inicio/leidos">' . Ui::csrf() . '<button class="btn btn--ghost">' . Ui::icono('check') . 'Marcar todos como leídos</button></form>';
}
echo Ui::parcial('page-header', array(
	'titulo' => 'Avisos',
	'subtitulo' => $sinLeer ? ($sinLeer === 1 ? '1 aviso sin leer' : $sinLeer . ' avisos sin leer') : 'Está al día',
	'acciones' => $acciones,
));
?>
<?php if (!$this->lista) { ?>
  <section class="card">
    <?= Ui::parcial('empty-state', array(
      'titulo' => 'No hay avisos nuevos',
      'texto' => 'Cuando le asignen algo o una solicitud cambie de estado, aparecerá aquí.',
      'dibujo' => 'bandeja',
    )) ?>
  </section>
<?php } else { ?>
  <section class="card card--flush" aria-label="Lista de avisos">
    <div class="notices">
      <?php foreach ($dias as $dia => $avisos) { ?>
        <h2 class="notices__day"><?= Ui::e($dia) ?></h2>
        <?php foreach ($avisos as $x) {
          list($codigo, $titulo) = preg_match('/^(CC-[\d-]+): (.+)$/su', $x->notificacion_titulo, $m) ? array($m[1], $m[2]) : array('', $x->notificacion_titulo);
          list($icono, $tono) = Core_Model_DbTable_Notificacion::icono($titulo);
          $nuevo = !$x->notificacion_leida;
          $texto = trim(strtok((string) $x->notificacion_texto, "\n"));
        ?>
          <a class="notice<?= $nuevo ? ' notice--new' : '' ?>" href="<?= Ui::e($this->zona) ?>/inicio/aviso?id=<?= Core_Model_IdCrypt::encrypt($x->notificacion_id) ?>">
            <span class="notice__icon<?= $tono ? ' notice__icon--' . $tono : '' ?>"><?= Ui::icono($icono) ?></span>
            <span class="notice__body">
              <span class="notice__title"><?= Ui::e($titulo) ?><?= $nuevo ? '<span class="sr-only"> (sin leer)</span>' : '' ?></span>
              <span class="notice__text"><?= $codigo ? '<span class="code">' . Ui::e($codigo) . '</span> ' : '' ?><?= Ui::e($texto) ?></span>
            </span>
            <time class="notice__time" datetime="<?= Ui::e(str_replace(' ', 'T', $x->notificacion_fecha)) ?>" title="<?= Ui::e(Ui::fecha($x->notificacion_fecha)) ?>"><?= Ui::e($dia === 'Hoy' ? Ui::hace($x->notificacion_fecha) : date('H:i', strtotime($x->notificacion_fecha))) ?></time>
            <span class="notice__dot" aria-hidden="true"></span>
          </a>
        <?php } ?>
      <?php } ?>
    </div>
  </section>
<?php } ?>
