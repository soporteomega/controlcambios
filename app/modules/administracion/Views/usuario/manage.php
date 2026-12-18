<?php
use Core_Model_Ui as Ui;

$x = $this->cuenta;
$v = fn($c) => $this->e($x->$c ?? '');
$campo = function ($id, $nombre, $etiqueta, $ancho, $tipo = 'text', $extra = '') use ($v) { ?>
  <div class="campo campo--<?= $ancho ?>"><label class="campo__etiqueta" for="<?= $id ?>"><?= $etiqueta ?></label><input class="control" type="<?= $tipo ?>" id="<?= $id ?>" name="<?= $nombre ?>" value="<?= $v($nombre) ?>" <?= $extra ?>></div>
<?php };
$req = ' <span class="obligatorio" aria-hidden="true">*</span>';

echo Ui::parcial('page-header', array(
	'titulo' => $this->titlesection,
	'subtitulo' => $x ? $x->user_email : 'Le llegará un correo para crear su contraseña.',
	'migas' => array(array('Usuarios', '/administracion/usuario'), array($x ? $x->user_names : 'Crear usuario', null)),
	'acciones' => $x ? '<a class="btn btn--secondary" href="/administracion/usuario/permisos?id=' . Core_Model_IdCrypt::encrypt($x->user_id) . '">' . Ui::icono('escudo') . 'Permisos puntuales</a>' : '',
));
?>
<section class="card">
  <form class="form-card" method="post" action="/administracion/usuario/save">
    <input type="hidden" name="csrf" value="<?= $this->e($this->csrf) ?>"><input type="hidden" name="id" value="<?= $x ? Core_Model_IdCrypt::encrypt($x->user_id) : '' ?>">

    <section aria-labelledby="t-persona">
      <div class="section-title"><h2 id="t-persona">Datos de la persona</h2></div>
      <div class="campos">
        <?php
        $campo('n', 'user_names', 'Nombre completo' . $req, 6, 'text', 'required autocomplete="off"');
        $campo('co', 'user_email', 'Correo' . $req, 6, 'email', 'required autocomplete="off"');
        $campo('ca', 'user_cargo', 'Cargo', 4);
        $campo('ce', 'user_cedula', 'Cédula', 4, 'text', 'inputmode="numeric"');
        $campo('te', 'user_telefono', 'Celular', 2, 'tel');
        $campo('to', 'user_telefono_oficina', 'Teléfono oficina', 2, 'tel');
        ?>
      </div>
    </section>

    <section aria-labelledby="t-acceso">
      <div class="section-title"><h2 id="t-acceso">Empresa y acceso</h2></div>
      <div class="campos">
        <div class="campo campo--4"><label class="campo__etiqueta" for="em">Empresa<?= $req ?></label><select class="control" id="em" name="user_empresa_id"><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $x && $x->user_empresa_id == $e->empresa_id ? 'selected' : '' ?>><?= $this->e($e->empresa_nombre) ?></option><?php } ?></select></div>
        <div class="campo campo--4"><label class="campo__etiqueta" for="ar">Área</label><select class="control" id="ar" name="user_area_id"><option value="">Sin área</option><?php foreach ($this->areas as $a) { ?><option value="<?= Core_Model_IdCrypt::encrypt($a->area_id) ?>" <?= $x && $x->user_area_id == $a->area_id ? 'selected' : '' ?>><?= $this->e($a->area_nombre) ?></option><?php } ?></select></div>
        <?php $campo('us', 'user_user', 'Usuario', 2, 'text', 'placeholder="El correo" aria-describedby="us-ayuda" autocomplete="off"'); ?>
        <div class="campo campo--2"><label class="campo__etiqueta" for="es">Estado</label><select class="control" id="es" name="user_state"><option value="1">Activo</option><option value="2" <?= $x && $x->user_state != 1 ? 'selected' : '' ?>>Inactivo</option></select></div>
        <p class="campo__ayuda campo" id="us-ayuda">Si deja el usuario vacío, ingresará con el correo.</p>
      </div>
    </section>

    <fieldset class="form-section" aria-describedby="roles-ayuda">
      <legend class="section-title"><h2>Roles</h2><p id="roles-ayuda">Cada rol trae sus permisos. Para dar o quitar uno puntual, use «Permisos puntuales».</p></legend>
      <div class="choices">
        <?php foreach ($this->roles as $r) { ?>
          <label class="choice">
            <input type="checkbox" name="roles[]" value="<?= (int) $r->rol_id ?>" <?= isset($this->tiene[$r->rol_id]) ? 'checked' : '' ?>>
            <span class="choice__body">
              <span class="choice__title"><?= $this->e($r->rol_nombre) ?></span>
              <span class="choice__text"><?= $this->e($r->rol_descripcion) ?></span>
              <?php if ($r->rol_ambito === 'opain') { ?><span class="badge badge--plain badge--azul badge--sm">Solo OPAIN</span><?php } ?>
            </span>
            <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
          </label>
        <?php } ?>
      </div>
    </fieldset>

    <div class="form-actions form-actions--end">
      <a class="btn btn--ghost" href="/administracion/usuario">Volver</a>
      <button class="btn btn--main"><?= $x ? Ui::icono('guardar') . 'Guardar cambios' : Ui::icono('correo') . 'Crear y enviar invitación' ?></button>
    </div>
  </form>
</section>
