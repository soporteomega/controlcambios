<?php
use Core_Model_Ui as Ui;

$f = $this->filtro;
$txt = fn($v) => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : ($v === null || $v === '' ? '(vacío)' : (string) $v);
$p = $this->paginacion;
$hay = array_filter(array($f['usuario'], $f['empresa'], $f['accion'], $f['solicitud'], $f['desde'], $f['hasta']));
echo Ui::parcial('page-header', array(
	'titulo' => 'Auditoría',
	'subtitulo' => 'Quién hizo qué y cuándo. Los registros no se pueden modificar.',
));
?>
<section class="card" aria-label="Filtros">
  <form class="filters" method="get">
    <div class="campo"><label class="campo__etiqueta" for="u">Usuario</label><input class="control" id="u" name="usuario" value="<?= $this->e($f['usuario']) ?>"></div>
    <div class="campo"><label class="campo__etiqueta" for="em">Empresa</label><select class="control" id="em" name="empresa"><option value="">Todas</option><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $f['empresa'] == $e->empresa_id ? 'selected' : '' ?>><?= $this->e($e->empresa_nombre) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="ac">Acción</label><select class="control" id="ac" name="accion"><option value="">Todas</option><?php foreach ($this->acciones as $a) { ?><option <?= $f['accion'] === $a->a ? 'selected' : '' ?>><?= $this->e($a->a) ?></option><?php } ?></select></div>
    <div class="campo"><label class="campo__etiqueta" for="so">Código de solicitud</label><input class="control" id="so" name="solicitud" placeholder="CC-2026-0001" value="<?= $this->e($f['solicitud']) ?>"></div>
    <div class="campo campo--date"><label class="campo__etiqueta" for="d">Desde</label><input class="control" type="date" id="d" name="desde" value="<?= $this->e($f['desde']) ?>"></div>
    <div class="campo campo--date"><label class="campo__etiqueta" for="h">Hasta</label><input class="control" type="date" id="h" name="hasta" value="<?= $this->e($f['hasta']) ?>"></div>
    <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Filtrar</button><?php if ($hay) { ?><a class="btn btn--ghost" href="/administracion/auditoria">Limpiar</a><?php } ?></div>
  </form>
</section>

<section class="card card--flush" aria-label="Registros">
  <?php if (!$this->lista) { ?>
    <?= Ui::parcial('empty-state', array('dibujo' => 'busqueda', 'titulo' => 'No hay registros', 'texto' => $hay ? 'Ningún registro coincide con estos filtros.' : 'Todavía no se ha registrado ninguna acción.')) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas tabla--log">
        <thead><tr><th scope="col">Fecha</th><th scope="col">Quién</th><th scope="col">Acción</th><th scope="col">Cambio</th><th scope="col">IP</th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $x) {
            $a = json_decode((string) $x->auditoria_antes, true) ?: array();
            $b = json_decode((string) $x->auditoria_despues, true) ?: array(); ?>
            <tr>
              <td class="num nowrap"><?= Ui::fecha($x->auditoria_fecha) ?></td>
              <td data-t="Quién"><span class="cell-main"><span class="cell-main__title"><?= $this->e($x->auditoria_usuario ?: 'Sistema') ?></span><span class="cell-main__sub"><?= $this->e($x->empresa_nombre) ?></span></span></td>
              <td data-t="Acción">
                <span class="cell-main">
                  <span class="code code--action"><?= $this->e($x->auditoria_accion) ?></span>
                  <?php if ($x->solicitud_codigo) { ?><span class="cell-main__sub"><?= $this->e($x->solicitud_codigo) ?></span><?php } elseif ($x->auditoria_entidad) { ?><span class="cell-main__sub"><?= $this->e($x->auditoria_entidad . ' ' . $x->auditoria_entidad_id) ?></span><?php } ?>
                </span>
              </td>
              <td data-t="Cambio">
                <?php if ($a || $b) { $n = count($a + $b); ?>
                  <details class="diff">
                    <summary><?= $n ?> <?= $n === 1 ? 'campo' : 'campos' ?></summary>
                    <dl>
                      <?php foreach (array_keys($a + $b) as $k) { ?>
                        <dt><?= $this->e($k) ?></dt>
                        <dd><?php if ($a) { ?><del><?= $this->e($txt($a[$k] ?? null)) ?></del><span aria-hidden="true"> → </span><span class="sr-only"> cambió a </span><?php } ?><ins><?= $this->e($txt($b[$k] ?? null)) ?></ins></dd>
                      <?php } ?>
                    </dl>
                  </details>
                <?php } else { ?><span class="cell-muted">—</span><?php } ?>
              </td>
              <td data-t="IP" class="code" title="<?= $this->e($x->auditoria_navegador) ?>"><?= $this->e($x->auditoria_ip) ?></td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php $unidadPaginas = array('registro', 'registros'); include APP_PATH . 'modules/administracion/Views/partials/paginas.php'; ?>
  <?php } ?>
</section>
