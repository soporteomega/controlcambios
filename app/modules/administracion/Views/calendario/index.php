<?php
use Core_Model_Ui as Ui;

$f = $this->filtro;
$meses = array(1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre');
$q = array_filter(array('vista' => $this->semana ? 'semana' : '', 'fecha' => $f['fecha'], 'estado' => $f['estado'], 'empresa' => $f['empresa'] ? Core_Model_IdCrypt::encrypt($f['empresa']) : ''));
$ir = fn($d, $mas = array(), $sin = array()) => '?' . http_build_query(array_diff_key($mas + array('dia' => $d) + $q, array_flip($sin)));
$base = $this->semana ? clone $this->ini : (clone $this->dia)->modify('first day of this month');
$paso = $this->semana ? 'week' : 'month';
$titulo = $this->semana
	? 'Semana del ' . $this->ini->format('j') . ' de ' . $meses[(int) $this->ini->format('n')] . ' de ' . $this->ini->format('Y')
	: ucfirst($meses[(int) $this->dia->format('n')]) . ' de ' . $this->dia->format('Y');
$dia = $this->dia->format('Y-m-d');
$hoy = date('Y-m-d');
$estados = Core_Model_Solicitud_Estados::INFO;
$fechas = array('ejecucion' => 'Ejecución', 'comite' => 'Comité', 'creacion' => 'Creación');

echo Ui::parcial('page-header', array(
	'titulo' => 'Calendario de cambios',
	'subtitulo' => 'Cada solicitud aparece en su fecha de ' . mb_strtolower($fechas[$f['fecha']] ?? 'ejecución') . '.',
	'acciones' => '<nav class="segmented" aria-label="Vista"><a href="/administracion/solicitud">' . Ui::icono('lista') . 'Lista</a><a href="/administracion/calendario" aria-current="page">' . Ui::icono('calendario') . 'Calendario</a></nav>',
));
?>
<section class="card" aria-label="Filtros">
  <form class="filters" method="get" action="/administracion/calendario">
    <input type="hidden" name="dia" value="<?= $dia ?>">
    <?php if ($this->semana) { ?><input type="hidden" name="vista" value="semana"><?php } ?>
    <div class="campo"><label class="campo__etiqueta" for="fe">Ubicar por fecha de</label><select class="control" id="fe" name="fecha"><?php foreach ($fechas as $k => $t) { ?><option value="<?= $k ?>" <?= $f['fecha'] === $k ? 'selected' : '' ?>><?= $t ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="es">Estado</label><select class="control" id="es" name="estado"><option value="">Todos</option><?php foreach ($estados as $k => $e) { ?><option value="<?= $k ?>" <?= $f['estado'] === $k ? 'selected' : '' ?>><?= $this->e($e['nombre']) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="em">Proveedor</label><select class="control" id="em" name="empresa"><option value="">Todos</option><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $f['empresa'] == $e->empresa_id ? 'selected' : '' ?>><?= $this->e($e->empresa_nombre) ?></option><?php } ?></select></div>
    <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Aplicar</button></div>
  </form>
</section>

<section class="card card--flush" aria-labelledby="t-cal">
  <div class="cal-head">
    <div class="cal-head__nav">
      <a class="btn btn--secondary btn--icon btn--sm" href="<?= $this->e($ir((clone $base)->modify("-1 $paso")->format('Y-m-d'))) ?>" aria-label="<?= $this->semana ? 'Semana anterior' : 'Mes anterior' ?>"><?= Ui::icono('chevron-izq') ?></a>
      <a class="btn btn--secondary btn--icon btn--sm" href="<?= $this->e($ir((clone $base)->modify("+1 $paso")->format('Y-m-d'))) ?>" aria-label="<?= $this->semana ? 'Semana siguiente' : 'Mes siguiente' ?>"><?= Ui::icono('chevron-der') ?></a>
      <h2 id="t-cal"><?= $this->e($titulo) ?></h2>
    </div>
    <div class="cal-head__nav">
      <a class="btn btn--ghost btn--sm" href="<?= $this->e($ir($hoy)) ?>">Hoy</a>
      <nav class="segmented" aria-label="Rango">
        <a href="<?= $this->e($ir($dia, array(), array('vista'))) ?>"<?= $this->semana ? '' : ' aria-current="page"' ?>>Mes</a>
        <a href="<?= $this->e($ir($dia, array('vista' => 'semana'))) ?>"<?= $this->semana ? ' aria-current="page"' : '' ?>>Semana</a>
      </nav>
    </div>
  </div>

  <div class="cal<?= $this->semana ? ' cal--week' : '' ?>">
    <?php foreach (array('Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom') as $n) { ?><div class="cal__wd" aria-hidden="true"><?= $n ?></div><?php } ?>
    <?php
    $nombres = array('lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo');
    for ($d = clone $this->ini; $d <= $this->fin; $d->modify('+1 day')) {
      $k = $d->format('Y-m-d');
      $lista = $this->dias[$k] ?? array();
      $tope = $this->semana ? 100 : 3;
      $clases = array('cal__day');
      if ((int) $d->format('N') >= 6) { $clases[] = 'cal__day--weekend'; }
      if (!$this->semana && $d->format('m') !== $this->dia->format('m')) { $clases[] = 'cal__day--out'; }
      if ($k === $hoy) { $clases[] = 'cal__day--today'; }
      if (!$lista) { $clases[] = 'cal__day--empty'; }
      $semana = $this->semana;
      $chip = function ($s) use ($k, $semana) {
        $e = Core_Model_Solicitud_Estados::info($s->solicitud_estado);
        $hora = substr($s->momento, 0, 10) === $k ? date('H:i', strtotime($s->momento)) : 'Sigue'; ?>
        <a class="cal-chip <?= Ui::claseEstado($s->solicitud_estado) ?>" href="/administracion/solicitud/ver?id=<?= Core_Model_IdCrypt::encrypt($s->solicitud_id) ?>" title="<?= Ui::e("{$s->solicitud_codigo} · {$s->solicitud_titulo} · {$s->empresa_nombre} · {$e['nombre']}") ?>">
          <time><?= $hora ?></time><span><?= Ui::e($s->solicitud_titulo) ?><?= $semana ? ', ' . Ui::e($s->empresa_nombre) : '' ?></span><span class="sr-only">, <?= Ui::e($e['nombre']) ?></span>
        </a>
      <?php }; ?>
      <div class="<?= implode(' ', $clases) ?>">
        <span class="cal__num"<?= $k === $hoy ? ' aria-current="date"' : '' ?>><?= $d->format('j') ?></span>
        <span class="cal__dname"><?= ucfirst($nombres[(int) $d->format('N') - 1]) ?> <?= $d->format('j') ?> de <?= $meses[(int) $d->format('n')] ?></span>
        <?php foreach (array_slice($lista, 0, $tope) as $s) { $chip($s); } ?>
        <?php if (count($lista) > $tope) { $pid = 'mas-' . $k; ?>
          <button class="cal-more" type="button" popovertarget="<?= $pid ?>">+<?= count($lista) - $tope ?> más</button>
          <div class="cal-pop" id="<?= $pid ?>" popover>
            <h3><?= ucfirst($nombres[(int) $d->format('N') - 1]) ?> <?= $d->format('j') ?> de <?= $meses[(int) $d->format('n')] ?></h3>
            <?php foreach ($lista as $s) { $chip($s); } ?>
            <a class="btn btn--ghost btn--sm" href="<?= $this->e($ir($k, array('vista' => 'semana'))) ?>">Ver la semana</a>
          </div>
        <?php } ?>
      </div>
    <?php } ?>
  </div>

  <nav class="cal-legend" aria-label="Filtrar por estado">
    <?php foreach ($estados as $k => $e) { $activo = $f['estado'] === $k; ?>
      <a class="<?= Ui::claseEstado($k) ?>" href="<?= $this->e($activo ? $ir($dia, array(), array('estado')) : $ir($dia, array('estado' => $k))) ?>"<?= $activo ? ' aria-current="true"' : '' ?>><span class="dot"></span><?= $this->e($e['nombre']) ?></a>
    <?php } ?>
  </nav>
</section>
