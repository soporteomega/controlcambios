<?php
use Core_Model_Ui as Ui;

$z = Ui::e($this->zona);
$fmt = fn($patron) => new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, $patron);
$fmtMes = $fmt('MMM');
$fmtDia = $fmt("EEEE d 'de' MMMM 'de' y");

echo Ui::parcial('page-header', array(
	'titulo' => 'Comité',
	'subtitulo' => 'Solicitudes que esperan decisión y lo decidido en cada sesión.',
));
?>
<section class="card card--flush" aria-labelledby="t-espera">
  <div class="card__head card__head--rule"><h2 id="t-espera"><?= $this->decide ? 'Esperan su decisión' : 'En comité' ?></h2><?php if ($this->enComite) { ?><span class="count"><?= count($this->enComite) ?></span><?php } ?></div>
  <?php if ($this->enComite) { ?>
    <ul class="todo">
      <?php foreach ($this->enComite as $s) { ?>
        <li>
          <a class="todo__row" href="<?= $z ?>/solicitud/ver?id=<?= Core_Model_IdCrypt::encrypt($s->solicitud_id) ?>">
            <span class="todo__icon <?= Ui::claseEstado($s->solicitud_estado) ?>"><?= Ui::icono('comite') ?></span>
            <span class="todo__main">
              <span class="todo__title"><?= Ui::e($s->solicitud_titulo) ?></span>
              <span class="todo__sub"><span class="code"><?= Ui::e($s->solicitud_codigo) ?></span><span><?= Ui::e($s->empresa_nombre) ?></span></span>
            </span>
            <span class="todo__side"><?php if ($s->solicitud_inicio) { ?><span class="todo__date">Ejecución <?= Ui::fecha($s->solicitud_inicio) ?></span><?php } ?></span>
            <?= Ui::icono('chevron-der', 'todo__go') ?>
          </a>
        </li>
      <?php } ?>
    </ul>
  <?php } else {
    echo Ui::parcial('empty-state', array('dibujo' => 'check', 'titulo' => 'Nada por decidir', 'texto' => 'Cuando OPAIN firme una solicitud, aparecerá aquí.', 'compacto' => true));
  } ?>
</section>

<section class="card" aria-labelledby="t-sesiones">
  <div class="card__head"><h2 id="t-sesiones">Sesiones</h2><?php if ($this->sesiones) { ?><span class="count"><?= count($this->sesiones) ?></span><?php } ?></div>
  <?php if ($this->sesiones) { ?>
    <ul class="session-list">
      <?php foreach ($this->sesiones as $s) { $f = new DateTime($s->sesion_fecha); $n = (int) $s->items; ?>
        <li>
          <a class="session session--row" href="<?= $z ?>/sesiones/sesion?id=<?= Core_Model_IdCrypt::encrypt($s->sesion_id) ?>">
            <span class="session__date"><span><?= Ui::e($f->format('d')) ?></span><small><?= Ui::e(rtrim($fmtMes->format($f), '.')) ?></small></span>
            <span class="session__body">
              <strong>Sesión <?= (int) $s->sesion_numero ?></strong>
              <span class="meta"><?= Ui::e(ucfirst($fmtDia->format($f))) ?>, <?= Ui::e($s->comite_nombre) ?>, <?= $n ?> <?= $n === 1 ? 'solicitud' : 'solicitudes' ?></span>
            </span>
            <?= Ui::icono('chevron-der', 'todo__go') ?>
          </a>
        </li>
      <?php } ?>
    </ul>
  <?php } else { ?>
    <p class="meta">La primera sesión aparece cuando se decida una solicitud.</p>
  <?php } ?>
</section>
