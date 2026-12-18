<?php
/**
 * Enlaces del pie del sitio web y últimos ingresos. El resumen de datos
 * generales que había aquí se ve y se edita en /administracion/informacion.
 */
use Core_Model_Ui as Ui;

$total = (int) $this->register_number;
$puedeEliminar = Session::getInstance()->get('kt_login_level') == 1;
echo Ui::parcial('page-header', array(
	'titulo' => 'Enlaces e ingresos',
	'subtitulo' => 'Enlaces del pie del sitio web y últimos ingresos al administrador.',
	'acciones' => '<a class="btn btn--secondary" href="/administracion/informacion">' . Ui::icono('ajustes') . 'Correo y datos generales</a><a class="btn btn--main" href="/administracion/panel/manage">' . Ui::icono('mas') . 'Crear enlace</a>',
));
?>
<input type="hidden" id="csrf" value="<?= $this->e($this->csrf) ?>">
<input type="hidden" id="order-route" value="<?= $this->e($this->route) ?>/order">
<section class="card card--flush" aria-labelledby="t-enlaces">
  <div class="table-head"><h2 id="t-enlaces">Enlaces de interés</h2><span class="card__meta"><?= $total ?> <?= $total === 1 ? 'enlace' : 'enlaces' ?></span></div>
  <?php if (!$this->lists) { ?>
    <?= Ui::parcial('empty-state', array('titulo' => 'Todavía no hay enlaces', 'texto' => 'Los que cree aparecerán en el pie del sitio web.', 'compacto' => true)) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th>Título</th><th>Dirección</th><th>Orden</th><th><span class="solo-lector">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lists as $n => $c) {
            $id = Core_Model_IdCrypt::encrypt($c->enlaces_id); ?>
            <tr>
              <td data-titulo="Título"><strong><?= $this->e($c->enlaces_titulo) ?></strong></td>
              <td data-titulo="Dirección"><?= $this->e($c->enlaces_link) ?></td>
              <td data-titulo="Orden">
                <input type="hidden" id="<?= $id ?>" value="<?= $this->e($c->orden) ?>">
                <button class="up_table btn btn--ghost btn--sm" type="button" aria-label="Subir <?= $this->e($c->enlaces_titulo) ?>">Subir</button>
                <button class="down_table btn btn--ghost btn--sm" type="button" aria-label="Bajar <?= $this->e($c->enlaces_titulo) ?>">Bajar</button>
              </td>
              <td>
                <span class="row-actions">
                  <a class="btn btn--secondary btn--sm" href="/administracion/panel/manage?id=<?= $id ?>"><?= Ui::icono('lapiz') ?>Editar</a>
                  <?php if ($puedeEliminar) { ?>
                    <form method="post" action="/administracion/panel/delete" onsubmit="return confirm('¿Eliminar este enlace?')"><input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--ghost btn--danger btn--sm btn--icon" title="Eliminar" aria-label="Eliminar <?= $this->e($c->enlaces_titulo) ?>"><?= Ui::icono('basura') ?></button></form>
                  <?php } ?>
                </span>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php if ($this->totalpages > 1) { ?>
      <div class="card__foot"><span>Página <?= (int) $this->page ?> de <?= (int) $this->totalpages ?></span><span class="row-actions">
        <?php if ($this->page > 1) { ?><a class="btn btn--secondary btn--sm" href="?page=<?= $this->page - 1 ?>">Anterior</a><?php } ?>
        <?php if ($this->page < $this->totalpages) { ?><a class="btn btn--secondary btn--sm" href="?page=<?= $this->page + 1 ?>">Siguiente</a><?php } ?>
      </span></div>
    <?php } ?>
  <?php } ?>
</section>

<section class="card card--flush" aria-labelledby="t-ingresos">
  <div class="table-head"><h2 id="t-ingresos">Últimos ingresos</h2><a class="btn btn--ghost btn--sm" href="/administracion/log/">Ver todos</a></div>
  <?php if (!$this->log) { ?>
    <?= Ui::parcial('empty-state', array('titulo' => 'Sin ingresos registrados', 'compacto' => true)) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th>Usuario</th><th>Fecha y hora</th><th><span class="solo-lector">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->log as $l) { ?>
            <tr>
              <td data-titulo="Usuario"><strong><?= $this->e($l->log_usuario) ?></strong></td>
              <td data-titulo="Fecha y hora" class="num"><?= $this->e(Ui::fecha($l->log_fecha)) ?></td>
              <td><span class="row-actions"><a class="btn btn--ghost btn--sm" href="/administracion/log/?log_usuario=<?= $this->e(urlencode($l->log_usuario)) ?>">Ver actividad</a></span></td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  <?php } ?>
</section>
