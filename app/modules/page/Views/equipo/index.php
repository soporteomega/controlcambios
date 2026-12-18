<?php
use Core_Model_Ui as Ui;

$total = (int) $this->total;
echo Ui::parcial('page-header', array(
	'titulo' => 'Mi equipo',
	'subtitulo' => $total . ($total === 1 ? ' persona' : ' personas') . ' de ' . $this->usuario->empresa_nombre,
	'acciones' => '<a class="btn btn--main" href="/page/equipo/editar">' . Ui::icono('persona-mas') . 'Agregar persona</a>',
));
?>
<section class="card card--flush">
  <div class="table-head">
    <form class="search-inline" method="get" role="search">
      <label class="sr-only" for="buscar">Buscar por nombre o correo</label>
      <input class="control" id="buscar" name="q" type="search" placeholder="Nombre o correo" value="<?= $this->e($this->q) ?>">
      <button class="btn btn--secondary"><?= Ui::icono('buscar') ?>Buscar</button>
    </form>
    <?php if ($this->q !== '') { ?><a class="btn btn--ghost btn--sm" href="/page/equipo"><?= Ui::icono('x') ?>Limpiar búsqueda</a><?php } ?>
  </div>
  <?php if (!$this->lista) { ?>
    <?= Ui::parcial('empty-state', array(
      'titulo' => $this->q !== '' ? 'Nadie coincide con la búsqueda' : 'Todavía no hay personas en su equipo',
      'texto' => $this->q !== '' ? 'Revise el nombre o el correo, o limpie la búsqueda.' : 'Agregue a quienes van a diligenciar las solicitudes. Les llegará una invitación por correo.',
      'dibujo' => $this->q !== '' ? 'busqueda' : 'bandeja',
    )) ?>
  <?php } else { ?>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Persona</th><th scope="col">Cargo</th><th scope="col">Roles</th><th scope="col">Estado</th><th scope="col"><span class="sr-only">Acciones</span></th></tr></thead>
        <tbody>
          <?php foreach ($this->lista as $x) {
            $id = Core_Model_IdCrypt::encrypt($x->user_id);
            $puede = Core_Model_Permisos::puedeEditarUsuario($x);
            $roles = array_filter(array_map('trim', explode(',', (string) $x->roles)));
          ?>
            <tr>
              <td>
                <div class="person">
                  <span class="avatar avatar--sm" aria-hidden="true"><?= $this->e(Ui::iniciales($x->user_names)) ?></span>
                  <span class="person__text"><strong><?= $this->e($x->user_names) ?></strong><span><?= $this->e($x->user_email) ?></span></span>
                </div>
              </td>
              <td data-t="Cargo"><?= $x->user_cargo !== '' && $x->user_cargo !== null ? $this->e($x->user_cargo) : '<span class="muted">Sin cargo</span>' ?></td>
              <td data-t="Roles">
                <?php if ($roles) { ?><span class="roles"><?php foreach ($roles as $r) { ?><span class="badge badge--plain badge--azul badge--sm"><?= $this->e($r) ?></span><?php } ?></span><?php } else { ?><span class="muted">Sin rol</span><?php } ?>
              </td>
              <td data-t="Estado"><?= $x->user_state == 1 ? '<span class="badge badge--ok">Activa</span>' : '<span class="badge">Inactiva</span>' ?></td>
              <td>
                <?php if ($puede) { ?>
                  <div class="row-actions">
                    <?php if ($x->user_state == 1 && $x->user_id != $this->usuario->user_id) { ?>
                      <form method="post" action="/page/equipo/invitar"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--ghost btn--sm" aria-label="Reenviar invitación a <?= $this->e($x->user_names) ?>"><?= Ui::icono('correo') ?>Reenviar invitación</button></form>
                    <?php } ?>
                    <a class="btn btn--secondary btn--sm" href="/page/equipo/editar?id=<?= $id ?>" aria-label="Editar a <?= $this->e($x->user_names) ?>"><?= Ui::icono('lapiz') ?>Editar</a>
                  </div>
                <?php } ?>
              </td>
            </tr>
          <?php } ?>
        </tbody>
      </table>
    </div>
  <?php } ?>
</section>
