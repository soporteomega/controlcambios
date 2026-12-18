<?php
use Core_Model_Ui as Ui;

$f = $this->filtro;
$p = $this->paginacion;
$sel = fn($a, $b) => (string) $a === (string) $b ? 'selected' : '';
$q = array_filter(array('empresa' => $f['empresa'] ? Core_Model_IdCrypt::encrypt($f['empresa']) : '', 'area' => $f['area'] ? Core_Model_IdCrypt::encrypt($f['area']) : '') + $f);
$url = fn($extra = array(), $sin = array()) => '/administracion/tablero' . (($r = array_diff_key($extra + $q, array_flip($sin))) ? '?' . http_build_query($r) : '');
$estados = Core_Model_Solicitud_Estados::INFO;
$n = $this->porEstado;
$suma = fn(...$ks) => array_sum(array_map(fn($k) => (int) ($n[$k] ?? 0), $ks));
$total = array_sum(array_map('intval', $n));

$empresas = array();
foreach ($this->empresas as $e) { $empresas[$e->empresa_id] = $e->empresa_nombre; }
$areas = array();
foreach ($this->areas as $a) { $areas[$a->area_id] = $a->area_nombre; }
$fechas = array('ejecucion' => 'Ejecución', 'comite' => 'Comité', 'creacion' => 'Creación');

// Filtros activos como chips
$chips = array();
if ($f['q'] !== '') { $chips['q'] = '“' . $f['q'] . '”'; }
if ($f['estado'] !== '' && isset($estados[$f['estado']])) { $chips['estado'] = $estados[$f['estado']]['nombre']; }
if ($f['empresa'] && isset($empresas[$f['empresa']])) { $chips['empresa'] = $empresas[$f['empresa']]; }
if ($f['area'] && isset($areas[$f['area']])) { $chips['area'] = $areas[$f['area']]; }
if ($f['desde'] !== '') { $chips['desde'] = ($fechas[$f['fecha']] ?? 'Fecha') . ' desde ' . Ui::fecha($f['desde'], false); }
if ($f['hasta'] !== '') { $chips['hasta'] = ($fechas[$f['fecha']] ?? 'Fecha') . ' hasta ' . Ui::fecha($f['hasta'], false); }

echo Ui::parcial('page-header', array(
	'titulo' => 'Tablero',
	'subtitulo' => 'Todas las solicitudes de todas las empresas.',
	'acciones' => '<button class="btn btn--secondary" form="filtros-tablero" formaction="/administracion/tablero/exportar">' . Ui::icono('exportar') . 'Exportar a Excel</button>',
));
?>
<section class="kpis" aria-label="Resumen">
  <?php
  foreach (array(
    array('En el proveedor', $suma('pendiente_proveedor', 'en_proveedor', 'con_observaciones'), $url(array('estado' => 'en_proveedor'))),
    array('En revisión de OPAIN', $suma('revision_opain'), $url(array('estado' => 'revision_opain'))),
    array('Para comité', $suma('lista_comite', 'en_comite'), $url(array('estado' => 'lista_comite'))),
    array('Aprobadas', $suma('aprobada', 'ejecutada'), $url(array('estado' => 'aprobada'))),
  ) as list($etiqueta, $valor, $enlace)) {
    echo Ui::parcial('kpi', array('etiqueta' => $etiqueta, 'valor' => $valor, 'url' => $enlace, 'total' => $total));
  } ?>
</section>

<section class="card" aria-labelledby="t-estados">
  <div class="card__head"><h2 id="t-estados">Por estado</h2><span class="card__meta"><?= $total ?> <?= $total === 1 ? 'solicitud' : 'solicitudes' ?></span></div>
  <?php if ($total) { ?>
    <div class="stackbar" role="img" aria-label="Distribución de solicitudes por estado">
      <?php $i = 0; foreach ($estados as $k => $e) { if (empty($n[$k])) { continue; } ?>
        <span class="stackbar__seg <?= Ui::claseEstado($k) ?>" style="--n: <?= (int) $n[$k] ?>; --i: <?= $i++ ?>" title="<?= Ui::e($e['nombre'] . ': ' . $n[$k]) ?>"></span>
      <?php } ?>
    </div>
  <?php } ?>
  <ul class="legend legend--grid">
    <?php foreach ($estados as $k => $e) { $activo = $f['estado'] === $k; ?>
      <li><a class="legend__row <?= Ui::claseEstado($k) ?>" href="<?= Ui::e($activo ? $url(array(), array('estado', 'pagina')) : $url(array('estado' => $k), array('pagina'))) ?>"<?= $activo ? ' aria-current="true"' : '' ?>><span class="dot"></span><?= Ui::e($e['nombre']) ?><span class="num"><?= (int) ($n[$k] ?? 0) ?></span></a></li>
    <?php } ?>
  </ul>
</section>

<section class="card" aria-label="Filtros">
  <form class="filters" id="filtros-tablero" method="get" action="/administracion/tablero">
    <div class="campo campo--grow"><label class="campo__etiqueta" for="q">Buscar</label><input class="control" type="search" id="q" name="q" placeholder="Código, título o ticket" value="<?= $this->e($f['q']) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="es">Estado</label><select class="control" id="es" name="estado"><option value="">Todos</option><?php foreach ($estados as $k => $e) { ?><option value="<?= $k ?>" <?= $sel($f['estado'], $k) ?>><?= $this->e($e['nombre']) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="em">Proveedor</label><select class="control" id="em" name="empresa"><option value="">Todos</option><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $sel($f['empresa'], $e->empresa_id) ?>><?= $this->e($e->empresa_nombre) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="ar">Área de OPAIN</label><select class="control" id="ar" name="area"><option value="">Todas</option><?php foreach ($this->areas as $a) { ?><option value="<?= Core_Model_IdCrypt::encrypt($a->area_id) ?>" <?= $sel($f['area'], $a->area_id) ?>><?= $this->e($a->area_nombre) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="fe">Fecha de</label><select class="control" id="fe" name="fecha"><?php foreach ($fechas as $k => $t) { ?><option value="<?= $k ?>" <?= $sel($f['fecha'], $k) ?>><?= $t ?></option><?php } ?></select></div>
    <div class="campo campo--date"><label class="campo__etiqueta" for="d">Desde</label><input class="control" type="date" id="d" name="desde" value="<?= $this->e($f['desde']) ?>"></div>
    <div class="campo campo--date"><label class="campo__etiqueta" for="h">Hasta</label><input class="control" type="date" id="h" name="hasta" value="<?= $this->e($f['hasta']) ?>"></div>
    <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Filtrar</button></div>
  </form>
  <?php if ($chips) { ?>
    <div class="chips">
      <span class="chips__label">Filtros:</span>
      <?php foreach ($chips as $k => $t) { ?><a class="chip" href="<?= Ui::e($url(array(), array($k, 'pagina'))) ?>" aria-label="Quitar filtro <?= Ui::e($t) ?>"><?= Ui::e($t) ?><?= Ui::icono('x') ?></a><?php } ?>
      <a class="btn btn--ghost btn--sm" href="/administracion/tablero">Limpiar todo</a>
    </div>
  <?php } ?>
</section>

<section class="card card--flush" aria-label="Resultados">
  <?php if (!$this->lista) {
    echo Ui::parcial('empty-state', array(
      'dibujo' => 'busqueda',
      'titulo' => 'Ninguna solicitud coincide',
      'texto' => 'Quite un filtro o busque con otras palabras.',
      'accion' => $chips ? '<a class="btn btn--secondary" href="/administracion/tablero">Limpiar filtros</a>' : '',
    ));
  } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Solicitud</th><th scope="col">Proveedor</th><th scope="col">Área</th><th scope="col">Ejecución</th><th scope="col">Comité</th><th scope="col">Estado</th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $s) { $ver = '/administracion/solicitud/ver?id=' . Core_Model_IdCrypt::encrypt($s->solicitud_id); ?>
            <tr>
              <td><span class="cell-main"><a class="cell-main__title" href="<?= $ver ?>"><?= $this->e($s->solicitud_titulo) ?></a><span class="cell-main__sub"><?= $this->e($s->solicitud_codigo) ?></span></span></td>
              <td data-t="Proveedor"><?= $this->e($s->empresa_nombre) ?></td>
              <td data-t="Área"><?= $s->area_nombre ? $this->e($s->area_nombre) : '<span class="cell-muted">Sin área</span>' ?></td>
              <td data-t="Ejecución" class="num"><?= $s->solicitud_inicio ? Ui::fecha($s->solicitud_inicio) : '<span class="cell-muted">Sin definir</span>' ?></td>
              <td data-t="Comité" class="num"><?= $s->comite_fecha ? Ui::fecha($s->comite_fecha) : '<span class="cell-muted">—</span>' ?></td>
              <td><?= Ui::estado($s->solicitud_estado) ?></td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php $unidadPaginas = array('solicitud', 'solicitudes'); include APP_PATH . 'modules/administracion/Views/partials/paginas.php'; ?>
  <?php } ?>
</section>
