<?php
use Core_Model_Ui as Ui;

$fl = $this->filtro;
$p = $this->paginacion;
$empresaFiltrada = $fl['empresa'] !== '' && $this->lista ? $this->lista[0]->empresa_nombre : '';
echo Ui::parcial('page-header', array(
	'titulo' => 'Usuarios',
	'subtitulo' => (int) $p['total'] . ((int) $p['total'] === 1 ? ' usuario' : ' usuarios') . ($empresaFiltrada ? ' de ' . $empresaFiltrada : ''),
	'migas' => $fl['empresa'] !== '' ? array(array('Empresas', '/administracion/empresa'), array('Usuarios', null)) : array(),
	'acciones' => '<a class="btn btn--main" href="/administracion/usuario/manage">' . Ui::icono('persona-mas') . 'Crear usuario</a>',
));
?>
<section class="card card--flush">
  <div class="table-head">
    <form class="filters" method="get">
      <input type="hidden" name="empresa" value="<?= $this->e($fl['empresa']) ?>">
      <div class="campo campo--grow"><label class="campo__etiqueta" for="q">Buscar</label><input class="control" type="search" id="q" name="q" placeholder="Nombre, correo o empresa" value="<?= $this->e($fl['q']) ?>"></div>
      <div class="campo"><label class="campo__etiqueta" for="estado">Estado</label><select class="control" id="estado" name="estado"><option value="">Todos</option><option value="1" <?= $fl['estado'] === 1 ? 'selected' : '' ?>>Activo</option><option value="2" <?= $fl['estado'] === 2 ? 'selected' : '' ?>>Inactivo</option></select></div>
      <div class="filters__actions"><button class="btn btn--secondary"><?= Ui::icono('filtro') ?>Filtrar</button><?php if ($fl['q'] !== '' || $fl['estado'] || $fl['empresa'] !== '') { ?><a class="btn btn--ghost" href="/administracion/usuario">Limpiar</a><?php } ?></div>
    </form>
  </div>
  <?php if (!$this->lista) { ?>
    <?= Ui::parcial('empty-state', array('dibujo' => 'busqueda', 'titulo' => 'Ningún usuario coincide', 'texto' => 'Busque por otro nombre, correo o empresa.')) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Persona</th><th scope="col">Empresa</th><th scope="col">Roles</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $x) {
            $id = Core_Model_IdCrypt::encrypt($x->user_id);
            $roles = array_filter(array_map('trim', explode(',', (string) $x->roles))); ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar avatar--sm" aria-hidden="true"><?= $this->e(Ui::iniciales($x->user_names)) ?></span>
                  <span class="person__text"><strong><?= $this->e($x->user_names) ?></strong><span><?= $this->e($x->user_user !== $x->user_email ? $x->user_user . ', ' . $x->user_email : $x->user_email) ?></span></span>
                </div>
              </td>
              <td data-t="Empresa"><?= $this->e($x->empresa_nombre) ?></td>
              <td data-t="Roles"><?php if ($roles) { ?><span class="roles"><?php foreach ($roles as $r) { ?><span class="badge badge--plain badge--azul badge--sm"><?= $this->e($r) ?></span><?php } ?></span><?php } else { ?><span class="cell-muted">Sin rol</span><?php } ?></td>
              <td data-t="Estado"><?= $x->user_state == 1 ? '<span class="badge badge--ok">Activo</span>' : '<span class="badge">Inactivo</span>' ?></td>
              <td>
                <?php if (Core_Model_Permisos::puedeEditarUsuario($x)) { ?>
                  <span class="row-actions">
                    <form method="post" action="/administracion/usuario/invitar"><input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--ghost btn--sm btn--icon" title="Reenviar invitación" aria-label="Reenviar invitación a <?= $this->e($x->user_names) ?>"><?= Ui::icono('correo') ?></button></form>
                    <a class="btn btn--ghost btn--sm btn--icon" href="/administracion/usuario/permisos?id=<?= $id ?>" title="Permisos" aria-label="Permisos de <?= $this->e($x->user_names) ?>"><?= Ui::icono('escudo') ?></a>
                    <a class="btn btn--secondary btn--sm" href="/administracion/usuario/manage?id=<?= $id ?>" aria-label="Editar a <?= $this->e($x->user_names) ?>"><?= Ui::icono('lapiz') ?>Editar</a>
                  </span>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
    <?php $unidadPaginas = array('usuario', 'usuarios'); include APP_PATH . 'modules/administracion/Views/partials/paginas.php'; ?>
  <?php } ?>
</section>
