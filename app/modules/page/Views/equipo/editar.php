<?php
use Core_Model_Ui as Ui;

$x = $this->cuenta;
$previo = $this->previo;
$id = $x ? Core_Model_IdCrypt::encrypt($x->user_id) : '';
$valor = fn($c) => $this->e($previo[$c] ?? ($x->$c ?? ''));
$campo = function ($c, $etq, $ancho, $tipo = 'text', $req = false, $extra = '') use ($valor) { ?>
  <div class="campo campo--<?= $ancho ?>">
    <label class="campo__etiqueta" for="<?= $c ?>"><?= $etq ?><?= $req ? ' <span class="obligatorio" aria-hidden="true">*</span>' : '' ?></label>
    <input class="control" type="<?= $tipo ?>" id="<?= $c ?>" name="<?= $c ?>" value="<?= $valor($c) ?>" <?= $req ? 'required' : '' ?> <?= $extra ?>>
  </div>
<?php };
$marcados = isset($previo['roles']) ? array_flip(array_map('strval', array_filter($previo['roles'], 'is_scalar'))) : $this->tiene;

echo Ui::parcial('page-header', array(
	'titulo' => $this->titulo,
	'subtitulo' => $x ? $x->user_email : 'Le llegará un correo para crear su contraseña.',
	'migas' => array(array('Mi equipo', '/page/equipo'), array($x ? $x->user_names : 'Agregar persona', null)),
	'acciones' => $x ? ($x->user_state == 1 ? '<span class="badge badge--ok">Activa</span>' : '<span class="badge">Inactiva</span>') : '',
));
?>
<section class="card">
  <form class="form-card" method="post" action="/page/equipo/guardar">
    <?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
    <section aria-labelledby="t-datos">
      <div class="section-title"><h2 id="t-datos">Datos de la persona</h2><p>Con el correo ingresa a la plataforma.</p></div>
      <div class="campos">
        <?php
        $campo('user_names', 'Nombre completo', 6, 'text', true, 'autocomplete="name"');
        $campo('user_email', 'Correo', 6, 'email', true, 'autocomplete="email"');
        $campo('user_cargo', 'Cargo', 4);
        $campo('user_cedula', 'Cédula', 4, 'text', false, 'inputmode="numeric"');
        $campo('user_telefono', 'Celular', 4, 'tel', false, 'autocomplete="tel"');
        ?>
        <input type="hidden" name="user_telefono_oficina" value="<?= $valor('user_telefono_oficina') ?>">
      </div>
    </section>

    <fieldset class="form-section" aria-describedby="roles-ayuda">
      <legend class="section-title"><h2>Qué puede hacer</h2><p id="roles-ayuda">Elija uno o varios roles. Cada rol trae sus permisos.</p></legend>
      <div class="choices">
        <?php foreach ($this->roles as $r) { ?>
          <label class="choice">
            <input type="checkbox" name="roles[]" value="<?= (int) $r->rol_id ?>" <?= isset($marcados[$r->rol_id]) ? 'checked' : '' ?>>
            <span class="choice__body"><span class="choice__title"><?= $this->e($r->rol_nombre) ?></span><span class="choice__text"><?= $this->e($r->rol_descripcion) ?></span></span>
            <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
          </label>
        <?php } ?>
      </div>
    </fieldset>

    <?php if ($x) { ?>
      <section aria-labelledby="t-acceso">
        <div class="section-title"><h2 id="t-acceso">Acceso</h2></div>
        <label class="choice choice--row">
          <input type="checkbox" name="activo" value="1" <?= $x->user_state == 1 ? 'checked' : '' ?>>
          <span class="choice__body"><span class="choice__title">Cuenta activa</span><span class="choice__text">Si la desactiva, no podrá ingresar. Lo que hizo se conserva.</span></span>
          <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
        </label>
      </section>
    <?php } ?>

    <div class="form-actions form-actions--end">
      <a class="btn btn--ghost" href="/page/equipo">Volver</a>
      <button class="btn btn--main"><?= $x ? Ui::icono('guardar') . 'Guardar cambios' : Ui::icono('correo') . 'Agregar y enviar invitación' ?></button>
    </div>
  </form>
</section>

<?php if ($x) { ?>
  <details class="acc">
    <summary><span class="acc__title"><strong>Ajustar permisos puntuales</strong><span class="meta">Solo para excepciones: los roles ya traen sus permisos.</span></span></summary>
    <form class="stack" method="post" action="/page/equipo/permisos">
      <?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="tabla-caja">
        <table class="tabla tabla--tarjetas">
          <thead><tr><th scope="col">Permiso</th><th scope="col">Hoy</th><th scope="col">Ajuste</th></tr></thead>
          <tbody>
            <?php foreach ($this->permisos as $p) { ?>
              <tr>
                <td><?= $this->e($p->permiso_nombre) ?></td>
                <td data-t="Hoy"><?= $p->efectivo ? '<span class="badge badge--ok">Permitido</span>' : '<span class="badge">No permitido</span>' ?></td>
                <td data-t="Ajuste">
                  <?php if (Core_Model_Permisos::puedeOtorgar($p->permiso_codigo)) { ?>
                    <select class="control" aria-label="Ajuste de <?= $this->e($p->permiso_nombre) ?>" name="p[<?= $this->e($p->permiso_codigo) ?>]">
                      <?php foreach (array('' => 'Según su rol', 'agregado' => 'Permitir siempre', 'quitado' => 'Quitar') as $k => $t) { ?><option value="<?= $k ?>" <?= (string) $p->userper_efecto === $k ? 'selected' : '' ?>><?= $t ?></option><?php } ?>
                    </select>
                  <?php } else { ?><span class="muted">Usted no lo tiene</span><?php } ?>
                </td>
              </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('guardar') ?>Guardar permisos</button></div>
    </form>
  </details>
<?php } ?>
