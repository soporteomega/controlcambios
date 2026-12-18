<?php
use Core_Model_Ui as Ui;

$f = $this->filtro;
$p = $this->paginacion;
$z = $this->zona;
$opain = $this->usuario->empresa_tipo === 'opain';
$q = array_filter(array('q' => $f['q'], 'estado' => $f['estado'], 'empresa' => $f['empresa'] ? Core_Model_IdCrypt::encrypt($f['empresa']) : '', 'urgencia' => $f['urgencia'], 'desde' => $f['desde'], 'hasta' => $f['hasta'], 'orden' => $f['orden'] === 'reciente' ? '' : $f['orden']));
$sin = fn($k) => $z . '/solicitud' . (($r = array_diff_key($q, array($k => 1))) ? '?' . http_build_query($r) : '');
$estados = Core_Model_Solicitud_Estados::lista();
$empresas = array();
foreach ($this->empresas ?? array() as $e) { $empresas[$e->empresa_id] = $e->empresa_nombre; }

// Filtros activos como chips
$chips = array();
if ($f['q'] !== '') { $chips['q'] = '“' . $f['q'] . '”'; }
if ($f['estado'] !== '' && isset($estados[$f['estado']])) { $chips['estado'] = $estados[$f['estado']]['nombre']; }
if ($f['empresa'] && isset($empresas[$f['empresa']])) { $chips['empresa'] = $empresas[$f['empresa']]; }
if ($f['desde'] !== '') { $chips['desde'] = 'Desde ' . Ui::fecha($f['desde'], false); }
if ($f['hasta'] !== '') { $chips['hasta'] = 'Hasta ' . Ui::fecha($f['hasta'], false); }
if ($f['urgencia'] !== '') { $chips['urgencia'] = 'Urgencia ' . $f['urgencia']; }

$acciones = '';
if ($opain && Core_Model_Permisos::puede('solicitud.ver_todas')) {
  $acciones .= '<nav class="segmented" aria-label="Vista"><a href="' . $z . '/solicitud" aria-current="page">' . Ui::icono('lista') . 'Lista</a><a href="' . $z . '/calendario">' . Ui::icono('calendario') . 'Calendario</a></nav>';
}
if (Core_Model_Solicitud_Flujo::puedeIniciar()) {
  $acciones .= '<a class="btn btn--main" href="' . $z . '/solicitud/nueva">' . Ui::icono('mas') . 'Nueva solicitud</a>';
}
?>
<?= Ui::parcial('page-header', array(
  'titulo' => 'Solicitudes',
  'subtitulo' => $p['total'] . ' ' . ($p['total'] === 1 ? 'solicitud' : 'solicitudes') . ($chips ? ' con estos filtros' : ''),
  'acciones' => $acciones,
)) ?>

<section class="card" aria-label="Filtros">
  <form class="filters" method="get" action="<?= $z ?>/solicitud">
    <div class="campo campo--grow"><label class="campo__etiqueta" for="bq">Buscar</label><input class="control" id="bq" name="q" type="search" placeholder="Código, título o ticket" value="<?= Ui::e($f['q']) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="be">Estado</label><select class="control" id="be" name="estado"><option value="">Todos</option><?php foreach ($estados as $k => $i) { ?><option value="<?= Ui::e($k) ?>" <?= $f['estado'] === $k ? 'selected' : '' ?>><?= Ui::e($i['nombre']) ?></option><?php } ?></select></div>
    <?php if ($opain) { ?><div class="campo"><label class="campo__etiqueta" for="bp">Proveedor</label><select class="control" id="bp" name="empresa"><option value="">Todos</option><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $f['empresa'] == $e->empresa_id ? 'selected' : '' ?>><?= Ui::e($e->empresa_nombre) ?></option><?php } ?></select></div><?php } ?>
    <div class="campo campo--date"><label class="campo__etiqueta" for="bd">Ejecución desde</label><input class="control" type="date" id="bd" name="desde" value="<?= Ui::e($f['desde']) ?>"></div>
    <div class="campo campo--date"><label class="campo__etiqueta" for="bh">Hasta</label><input class="control" type="date" id="bh" name="hasta" value="<?= Ui::e($f['hasta']) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="bo">Ordenar por</label><select class="control" id="bo" name="orden"><option value="reciente">Más recientes</option><option value="ventana" <?= $f['orden'] === 'ventana' ? 'selected' : '' ?>>Fecha de ejecución</option></select></div>
    <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Filtrar</button></div>
  </form>
  <?php if ($chips) { ?>
    <div class="chips">
      <span class="chips__label">Filtros:</span>
      <?php foreach ($chips as $k => $t) { ?><a class="chip" href="<?= Ui::e($sin($k)) ?>" aria-label="Quitar filtro <?= Ui::e($t) ?>"><?= Ui::e($t) ?><?= Ui::icono('x') ?></a><?php } ?>
      <a class="btn btn--ghost btn--sm" href="<?= $z ?>/solicitud">Limpiar todo</a>
    </div>
  <?php } ?>
</section>

<section class="card card--flush" aria-label="Resultados">
  <?php if (!$this->lista) {
    echo Ui::parcial('empty-state', array(
      'dibujo' => 'busqueda',
      'titulo' => $chips ? 'Ninguna solicitud coincide' : 'Todavía no hay solicitudes',
      'texto' => $chips ? 'Quite un filtro o busque con otras palabras.' : ($opain ? 'Las solicitudes que cree aparecerán aquí.' : 'Aquí aparecerán las que OPAIN le asigne' . (Core_Model_Solicitud_Flujo::puedeIniciar() ? ' y las que su empresa inicie.' : '.')),
      'accion' => $chips ? '<a class="btn btn--secondary" href="' . $z . '/solicitud">Limpiar filtros</a>' : '',
    ));
  } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Solicitud</th><th scope="col"><?= $opain ? 'Proveedor' : 'Responsable' ?></th><th scope="col">Ejecución</th><th scope="col">Urgencia</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $s) { $ver = $z . '/solicitud/ver?id=' . Core_Model_IdCrypt::encrypt($s->solicitud_id); ?>
            <tr>
              <td><span class="cell-main"><a class="cell-main__title" href="<?= $ver ?>"><?= Ui::e($s->solicitud_titulo) ?></a><span class="cell-main__sub"><?= Ui::e($s->solicitud_codigo) ?></span></span></td>
              <td data-t="<?= $opain ? 'Proveedor' : 'Responsable' ?>"><?= $opain ? Ui::e($s->empresa_nombre) : ($s->responsable ? Ui::e($s->responsable) : '<span class="cell-muted">Sin tomar</span>') ?></td>
              <td data-t="Ejecución" class="num"><?= $s->solicitud_inicio ? Ui::fecha($s->solicitud_inicio) : '<span class="cell-muted">Sin definir</span>' ?></td>
              <td data-t="Urgencia"><?= $s->solicitud_urgencia ? Ui::e(ucfirst(str_replace('critica', 'crítica', $s->solicitud_urgencia))) : '<span class="cell-muted">Sin definir</span>' ?></td>
              <td><?= Ui::estado($s->solicitud_estado) ?></td>
              <td class="end"><span class="row-actions"><a class="btn btn--ghost btn--sm" href="<?= $ver ?>" aria-label="Abrir <?= Ui::e($s->solicitud_codigo) ?>">Abrir<?= Ui::icono('chevron-der') ?></a></span></td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?= Ui::parcial('pager', array('total' => $p['total'], 'pagina' => $p['pagina'], 'paginas' => $p['paginas'], 'unidad' => array('solicitud', 'solicitudes'), 'url' => fn($n) => '?' . http_build_query($q + array('pagina' => $n)))) ?>
  <?php } ?>
</section>
