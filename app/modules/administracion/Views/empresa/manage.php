<?php
use Core_Model_Ui as Ui;

$x = $this->empresa;
$id = $x ? Core_Model_IdCrypt::encrypt($x->empresa_id) : '';
$csrf = '<input type="hidden" name="csrf" value="' . $this->e($this->csrf) . '">';
echo Ui::parcial('page-header', array(
	'titulo' => $this->titlesection,
	'migas' => array(array('Empresas', '/administracion/empresa'), array($x ? $x->empresa_nombre : 'Invitar empresa', null)),
	'acciones' => $x ? ($x->empresa_estado == 1 ? '<span class="badge badge--ok">Activa</span>' : '<span class="badge">Inactiva</span>') : '',
));
?>
<div class="grid">
  <section class="card <?= $x ? 'col-8' : 'col-12' ?>">
    <form class="form-card" method="post" action="/administracion/empresa/save">
      <?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <section aria-labelledby="t-emp">
        <div class="section-title"><h2 id="t-emp">Datos de la empresa</h2></div>
        <div class="campos">
          <div class="campo campo--6"><label class="campo__etiqueta" for="n">Nombre <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" id="n" name="empresa_nombre" required maxlength="190" value="<?= $this->e($x->empresa_nombre ?? '') ?>"></div>
          <div class="campo campo--3"><label class="campo__etiqueta" for="nit">NIT</label><input class="control" id="nit" name="empresa_nit" maxlength="30" value="<?= $this->e($x->empresa_nit ?? '') ?>"></div>
          <div class="campo campo--3"><label class="campo__etiqueta" for="es">Estado</label><select class="control" id="es" name="empresa_estado"><option value="1">Activa</option><option value="2" <?= $x && $x->empresa_estado == 2 ? 'selected' : '' ?>>Inactiva</option></select></div>
          <div class="campo campo--6"><label class="campo__etiqueta" for="c">Correo de la empresa</label><input class="control" type="email" id="c" name="empresa_correo" value="<?= $this->e($x->empresa_correo ?? '') ?>"></div>
          <div class="campo campo--6"><label class="campo__etiqueta" for="t">Teléfono</label><input class="control" type="tel" id="t" name="empresa_telefono" maxlength="50" value="<?= $this->e($x->empresa_telefono ?? '') ?>"></div>
        </div>
      </section>
      <?php if (!$x) { ?>
        <section aria-labelledby="t-cuenta">
          <div class="section-title"><h2 id="t-cuenta">Cuenta principal</h2><p>Recibe la invitación y crea a los demás usuarios de la empresa.</p></div>
          <div class="campos">
            <div class="campo campo--6"><label class="campo__etiqueta" for="cn">Nombre completo <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" id="cn" name="contacto_nombre" required autocomplete="off"></div>
            <div class="campo campo--6"><label class="campo__etiqueta" for="cc">Correo <span class="obligatorio" aria-hidden="true">*</span></label><input class="control" type="email" id="cc" name="contacto_correo" required autocomplete="off"></div>
          </div>
        </section>
      <?php } ?>
      <div class="form-actions form-actions--end">
        <a class="btn btn--ghost" href="/administracion/empresa">Volver</a>
        <button class="btn btn--main"><?= $x ? Ui::icono('guardar') . 'Guardar cambios' : Ui::icono('correo') . 'Crear y enviar invitación' ?></button>
      </div>
    </form>
  </section>

  <?php if ($x) { ?>
    <aside class="col-4 stack">
      <section class="card" aria-labelledby="t-areas">
        <div class="card__head"><h2 id="t-areas">Áreas</h2><span class="count"><?= count($this->areas) ?></span></div>
        <form class="search-inline" method="post" action="/administracion/empresa/area">
          <?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
          <label class="sr-only" for="an">Nueva área</label>
          <input class="control" id="an" name="area_nombre" maxlength="190" placeholder="Nombre de la nueva área" required>
          <button class="btn btn--secondary"><?= Ui::icono('mas') ?>Agregar</button>
        </form>
        <?php if ($this->areas) { ?>
          <ul class="area-list">
            <?php foreach ($this->areas as $a) { ?>
              <li>
                <span class="<?= $a->area_estado == 1 ? '' : 'muted' ?>"><?= $this->e($a->area_nombre) ?></span>
                <?= $a->area_estado == 1 ? '' : '<span class="badge badge--sm">Inactiva</span>' ?>
                <form method="post" action="/administracion/empresa/area">
                  <?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="area" value="<?= Core_Model_IdCrypt::encrypt($a->area_id) ?>">
                  <button class="btn btn--ghost btn--sm"><?= $a->area_estado == 1 ? 'Desactivar' : 'Activar' ?></button>
                </form>
              </li>
            <?php } ?>
          </ul>
        <?php } else { ?>
          <p class="meta">Todavía no tiene áreas.</p>
        <?php } ?>
      </section>
      <a class="btn btn--secondary" href="/administracion/usuario?empresa=<?= $id ?>"><?= Ui::icono('equipo') ?>Ver usuarios de la empresa</a>
    </aside>
  <?php } ?>
</div>
