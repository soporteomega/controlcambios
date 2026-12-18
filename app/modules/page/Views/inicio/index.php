<?php
use Core_Model_Ui as Ui;

$u = $this->usuario;
$z = $this->zona;
$esOpain = $u->empresa_tipo === 'opain';
$n = $this->porEstado;
$cuenta = fn(...$estados) => array_sum(array_map(fn($e) => $n[$e] ?? 0, $estados));
$total = array_sum($n);
$ver = fn($s) => $z . '/solicitud/ver?id=' . Core_Model_IdCrypt::encrypt($s->solicitud_id);
$plural = fn($k, $uno, $varios) => $k . ' ' . ($k == 1 ? $uno : $varios);

// Lo pendiente, sin repetir una solicitud que esté en dos grupos
$unicas = array();
foreach ($this->pendientes as $lista) {
  foreach ($lista as $s) { $unicas[$s->solicitud_id] = $s; }
}
$porHacer = count($unicas);
$primera = $unicas ? reset($unicas) : null;
$decision = $this->decisiones ? $this->decisiones[0] : null;
$puedeCrear = $esOpain && Core_Model_Permisos::puede('solicitud.crear');

// Hero: una línea con datos reales y una sola acción principal
if ($decision) {
  $linea = 'Tiene <strong>' . $plural(count($this->decisiones), 'solicitud', 'solicitudes') . '</strong> esperando su decisión en el comité.';
  $principal = array('Decidir ' . $decision->solicitud_codigo, $z . '/sesiones/sala?id=' . Core_Model_IdCrypt::encrypt($decision->item_sesion));
  $sobre = $decision->solicitud_titulo;
} elseif ($primera) {
  $linea = $esOpain
    ? 'Hay <strong>' . $plural($porHacer, 'solicitud', 'solicitudes') . '</strong> esperando una acción suya.'
    : 'Tiene <strong>' . $plural($porHacer, 'solicitud', 'solicitudes') . '</strong> por completar.';
  $principal = array('Continuar ' . $primera->solicitud_codigo, $ver($primera));
  $sobre = $primera->solicitud_titulo;
} else {
  $linea = 'Está al día: ninguna solicitud espera por usted.';
  $principal = $puedeCrear ? array('Nueva solicitud', $z . '/solicitud/nueva') : null;
  $sobre = '';
}
$hoy = (new IntlDateFormatter('es_CO', IntlDateFormatter::FULL, IntlDateFormatter::NONE, null, null, "EEEE d 'de' MMMM"))->format(time());

$kpis = $esOpain
  ? array(
    array('Esperan por usted', $porHacer, $z . '/solicitud'),
    array('En el proveedor', $cuenta('pendiente_proveedor', 'en_proveedor'), $z . '/solicitud?estado=en_proveedor'),
    array('Para comité', $cuenta('lista_comite', 'en_comite'), $z . '/solicitud?estado=lista_comite'),
    array('Aprobadas', $cuenta('aprobada'), $z . '/solicitud?estado=aprobada'),
  )
  : array(
    array('Por completar', $porHacer, $z . '/solicitud'),
    array('En su empresa', $cuenta('pendiente_proveedor', 'en_proveedor'), $z . '/solicitud?estado=en_proveedor'),
    array('En revisión de OPAIN', $cuenta('revision_opain'), $z . '/solicitud?estado=revision_opain'),
    array('Aprobadas', $cuenta('aprobada'), $z . '/solicitud?estado=aprobada'),
  );

$actividad = (new Core_Model_DbTable_Notificacion())->ultimas($u->user_id, 5);
$sesiones = $esOpain ? $this->sesiones : array();
?>
<div class="dash">
  <?php
  $acciones = '';
  if ($puedeCrear && $principal && $principal[0] !== 'Nueva solicitud') { $acciones .= '<a class="btn btn--secondary" href="' . $z . '/solicitud/nueva">' . Ui::icono('mas') . 'Nueva solicitud</a>'; }
  if ($principal) { $acciones .= '<a class="btn btn--main" href="' . Ui::e($principal[1]) . '"' . ($sobre !== '' ? ' title="' . Ui::e($sobre) . '"' : '') . '>' . Ui::e($principal[0]) . '</a>'; }
  ?>
  <header class="page-header">
    <div class="page-header__text">
      <h1>Hola, <?= Ui::e(strtok($u->user_names, ' ')) ?></h1>
      <p class="page-header__sub"><?= Ui::e(mb_strtoupper(mb_substr($hoy, 0, 1)) . mb_substr($hoy, 1)) ?>. <?= $linea ?></p>
    </div>
    <?php if ($acciones) { ?><div class="page-header__actions"><?= $acciones ?></div><?php } ?>
  </header>

  <section class="kpis" aria-label="Resumen">
    <?php foreach ($kpis as list($etiqueta, $valor, $url)) {
      echo Ui::parcial('kpi', array('etiqueta' => $etiqueta, 'valor' => $valor, 'url' => $url, 'total' => $total));
    } ?>
  </section>

  <div class="grid">
    <div class="col-8 stack">
      <section class="card card--flush" aria-labelledby="pendientes">
        <div class="card__head card__head--rule">
          <h2 id="pendientes"><?= $esOpain ? 'Esperan por usted' : 'Para completar' ?></h2>
          <?php if ($porHacer) { ?><span class="count"><?= $porHacer ?></span><?php } ?>
        </div>
        <?php if ($this->pendientes) { ?>
          <ul class="todo">
            <?php foreach ($this->pendientes as $grupo => $lista) { ?>
              <?php if (count($this->pendientes) > 1) { ?><li class="todo__group"><?= Ui::e($grupo) ?> (<?= count($lista) ?>)</li><?php } ?>
              <?php foreach (array_slice($lista, 0, 6) as $s) { ?>
                <li>
                  <a class="todo__row" href="<?= $ver($s) ?>">
                    <span class="todo__icon <?= Ui::claseEstado($s->solicitud_estado) ?>"><?= Ui::icono(Core_Model_Solicitud_Estados::info($s->solicitud_estado)['icono']) ?></span>
                    <span class="todo__main">
                      <span class="todo__title"><?= Ui::e($s->solicitud_titulo) ?></span>
                      <span class="todo__sub"><span class="code"><?= Ui::e($s->solicitud_codigo) ?></span><?php if ($esOpain && $s->empresa_nombre) { ?><span><?= Ui::e($s->empresa_nombre) ?></span><?php } ?></span>
                    </span>
                    <span class="todo__side">
                      <?= Ui::estado($s->solicitud_estado) ?>
                      <?php if ($s->solicitud_inicio) { ?><span class="todo__date">Ejecución <?= Ui::fecha($s->solicitud_inicio, false) ?></span><?php } ?>
                    </span>
                    <?= Ui::icono('chevron-der', 'todo__go') ?>
                  </a>
                </li>
              <?php } ?>
            <?php } ?>
          </ul>
          <?php if ($porHacer > 6) { ?><div class="card__foot"><span><?= $porHacer - 6 ?> más</span><a href="<?= $z ?>/solicitud">Ver todas en Solicitudes</a></div><?php } ?>
        <?php } else {
          echo Ui::parcial('empty-state', array(
            'dibujo' => 'check',
            'titulo' => 'Está al día',
            'texto' => $esOpain ? 'Cuando una solicitud necesite algo de usted, aparecerá aquí.' : 'Cuando OPAIN le asigne una solicitud, aparecerá aquí.',
            'accion' => $puedeCrear ? '' : '<a class="btn btn--secondary" href="' . $z . '/solicitud">Ver solicitudes</a>',
          ));
        } ?>
      </section>

      <section class="card" aria-labelledby="actividad">
        <div class="card__head">
          <h2 id="actividad">Actividad reciente</h2>
          <a class="btn btn--ghost btn--sm" href="<?= $z ?>/inicio/avisos">Ver avisos</a>
        </div>
        <?php if ($actividad) { ?>
          <ol class="feed">
            <?php foreach ($actividad as $x) {
              list($codigo, $titulo) = preg_match('/^(CC-[\d-]+): (.+)$/su', $x->notificacion_titulo, $m) ? array($m[1], $m[2]) : array('', $x->notificacion_titulo);
              list($icono, $color) = Core_Model_DbTable_Notificacion::icono($titulo); ?>
              <li>
                <a class="feed__item" href="<?= $z ?>/inicio/aviso?id=<?= Ui::e(Core_Model_IdCrypt::encrypt($x->notificacion_id)) ?>">
                  <span class="feed__icon<?= $color ? ' feed__icon--' . Ui::e($color) : '' ?>"><?= Ui::icono($icono) ?></span>
                  <span class="feed__body">
                    <span class="feed__top"><span class="feed__title"><?= Ui::e($titulo) ?></span><time class="feed__time" datetime="<?= Ui::e(str_replace(' ', 'T', $x->notificacion_fecha)) ?>"><?= Ui::e(Ui::hace($x->notificacion_fecha)) ?></time></span>
                    <span class="feed__text"><?php if ($codigo) { ?><span class="code"><?= Ui::e($codigo) ?></span> <?php } ?><?= Ui::e(strtok($x->notificacion_texto, "\n")) ?></span>
                  </span>
                </a>
              </li>
            <?php } ?>
          </ol>
        <?php } else { ?>
          <p class="meta">Aquí verá lo que pase con sus solicitudes: asignaciones, revisiones y aprobaciones.</p>
        <?php } ?>
      </section>
    </div>

    <aside class="col-4 stack" data-panel aria-label="Resumen lateral">
      <section class="card" aria-labelledby="por-estado">
        <div class="card__head">
          <h2 id="por-estado">Por estado</h2>
          <span class="card__meta"><?= $plural($total, 'solicitud', 'solicitudes') ?></span>
        </div>
        <?php if ($total) { ?>
          <div class="stackbar" role="img" aria-label="Distribución de solicitudes por estado">
            <?php $i = 0; foreach (Core_Model_Solicitud_Estados::lista() as $k => $e) { if (empty($n[$k])) { continue; } ?>
              <span class="stackbar__seg <?= Ui::claseEstado($k) ?>" style="--n: <?= (int) $n[$k] ?>; --i: <?= $i++ ?>" title="<?= Ui::e($e['nombre'] . ': ' . $n[$k]) ?>"></span>
            <?php } ?>
          </div>
          <ul class="legend">
            <?php foreach (Core_Model_Solicitud_Estados::lista() as $k => $e) { if (empty($n[$k])) { continue; } ?>
              <li><a class="legend__row <?= Ui::claseEstado($k) ?>" href="<?= $z ?>/solicitud?estado=<?= Ui::e($k) ?>"><span class="dot"></span><?= Ui::e($e['nombre']) ?><span class="num"><?= (int) $n[$k] ?></span></a></li>
            <?php } ?>
          </ul>
        <?php } else {
          echo Ui::parcial('empty-state', array('dibujo' => 'bandeja', 'titulo' => 'Sin solicitudes', 'texto' => 'Todavía no hay solicitudes para mostrar.', 'compacto' => true));
        } ?>
      </section>

      <?php if ($esOpain) { ?>
        <section class="card" aria-labelledby="comite">
          <div class="card__head">
            <h2 id="comite">Próximo comité</h2>
            <a class="btn btn--ghost btn--sm" href="<?= $z ?>/sesiones">Sesiones</a>
          </div>
          <?php if ($sesiones) {
            $prox = $sesiones[0];
            $fecha = new DateTime($prox->sesion_fecha);
            $dia = (new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, "EEEE, HH:mm"))->format($fecha); ?>
            <a class="session" href="<?= $z ?>/sesiones/sesion?id=<?= Core_Model_IdCrypt::encrypt($prox->sesion_id) ?>">
              <span class="session__date"><span><?= Ui::e($fecha->format('d')) ?></span><small><?= Ui::e(rtrim((new IntlDateFormatter('es_CO', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'MMM'))->format($fecha), '.')) ?></small></span>
              <span class="session__body">
                <strong>Sesión <?= (int) $prox->sesion_numero ?></strong>
                <span class="meta"><?= Ui::e($dia) ?>, <?= $plural((int) $prox->items, 'solicitud', 'solicitudes') ?></span>
              </span>
              <?= Ui::icono('chevron-der', 'todo__go') ?>
            </a>
            <?php if (count($sesiones) > 1) { ?>
              <ul class="legend session__more">
                <?php foreach (array_slice($sesiones, 1) as $x) { ?>
                  <li><a class="legend__row" href="<?= $z ?>/sesiones/sesion?id=<?= Core_Model_IdCrypt::encrypt($x->sesion_id) ?>">Sesión <?= (int) $x->sesion_numero ?><span class="num meta"><?= Ui::fecha($x->sesion_fecha) ?></span></a></li>
                <?php } ?>
              </ul>
            <?php } ?>
          <?php } else { ?>
            <p class="meta">No hay sesiones programadas.</p>
          <?php } ?>
        </section>
      <?php } ?>
    </aside>
  </div>
</div>
