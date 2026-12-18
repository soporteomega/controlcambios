<?php
use Core_Model_Ui as Ui;

$fl = $this->filtro;
$p = $this->paginacion;
echo Ui::parcial('page-header', array(
	'titulo' => 'Empresas',
	'subtitulo' => (int) $p['total'] . ((int) $p['total'] === 1 ? ' empresa' : ' empresas'),
	'acciones' => '<a class="btn btn--main" href="/administracion/empresa/manage">' . Ui::icono('mas') . 'Invitar empresa</a>',
));
?>
<section class="card card--flush">
  <div class="table-head">
    <form class="filters" method="get">
      <div class="campo campo--grow"><label class="campo__etiqueta" for="q">Buscar</label><input class="control" type="search" id="q" name="q" placeholder="Nombre o NIT" value="<?= $this->e($fl['q']) ?>"></div>
      <div class="campo"><label class="campo__etiqueta" for="estado">Estado</label><select class="control" id="estado" name="estado"><option value="">Todos</option><option value="1" <?= $fl['estado'] === 1 ? 'selected' : '' ?>>Activa</option><option value="2" <?= $fl['estado'] === 2 ? 'selected' : '' ?>>Inactiva</option></select></div>
      <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Filtrar</button><?php if ($fl['q'] !== '' || $fl['estado']) { ?><a class="btn btn--ghost" href="/administracion/empresa">Limpiar</a><?php } ?></div>
    </form>
  </div>
  <?php if (!$this->lista) { ?>
    <?= Ui::parcial('empty-state', array('dibujo' => 'busqueda', 'titulo' => 'Ninguna empresa coincide', 'texto' => 'Busque con otro nombre o NIT, o quite el filtro de estado.')) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Empresa</th><th scope="col">NIT</th><th scope="col">Tipo</th><th scope="col" class="num">Usuarios activos</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $x) { $id = Core_Model_IdCrypt::encrypt($x->empresa_id); ?>
            <tr>
              <td><span class="cell-main"><a class="cell-main__title" href="/administracion/empresa/manage?id=<?= $id ?>"><?= $this->e($x->empresa_nombre) ?></a></span></td>
              <td data-t="NIT" class="num"><?= $x->empresa_nit ? $this->e($x->empresa_nit) : '<span class="cell-muted">Sin NIT</span>' ?></td>
              <td data-t="Tipo"><?= $x->empresa_tipo === 'opain' ? '<span class="badge badge--plain badge--azul badge--sm">OPAIN</span>' : '<span class="badge badge--plain badge--sm">Proveedor</span>' ?></td>
              <td data-t="Usuarios" class="num"><?= (int) $x->usuarios ?></td>
              <td data-t="Estado"><?= $x->empresa_estado == 1 ? '<span class="badge badge--ok">Activa</span>' : '<span class="badge">Inactiva</span>' ?></td>
              <td>
                <span class="row-actions">
                  <a class="btn btn--ghost btn--sm" href="/administracion/usuario?empresa=<?= $id ?>" aria-label="Usuarios de <?= $this->e($x->empresa_nombre) ?>"><?= Ui::icono('equipo') ?>Usuarios</a>
                  <a class="btn btn--secondary btn--sm" href="/administracion/empresa/manage?id=<?= $id ?>" aria-label="Editar <?= $this->e($x->empresa_nombre) ?>"><?= Ui::icono('lapiz') ?>Editar</a>
                </span>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php $unidadPaginas = array('empresa', 'empresas'); include APP_PATH . 'modules/administracion/Views/partials/paginas.php'; ?>
  <?php } ?>
</section>
