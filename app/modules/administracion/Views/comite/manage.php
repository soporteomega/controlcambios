<?php
use Core_Model_Ui as Ui;

$id = Core_Model_IdCrypt::encrypt($this->comite->comite_id);
$oc = '<input type="hidden" name="csrf" value="' . $this->e($this->csrf) . '"><input type="hidden" name="id" value="' . $id . '">';
$lista = function ($nombre, $actual, $etq) {
	$h = '<select class="control" aria-label="' . $this->e($etq) . '" name="' . $nombre . '"><option value="">Vacante</option>';
	foreach ($this->deciden as $u) {
		$h .= '<option value="' . Core_Model_IdCrypt::encrypt($u->user_id) . '"' . ((int) $actual === (int) $u->user_id ? ' selected' : '') . '>' . $this->e($u->user_names) . '</option>';
	}
	return $h . '</select>';
};
echo Ui::parcial('page-header', array(
	'titulo' => $this->comite->comite_nombre,
	'migas' => array(array('Cargos del comité', '/administracion/comite'), array($this->comite->comite_nombre, null)),
));
?>
<section class="card card--flush" aria-labelledby="t-cargos">
  <form method="post" action="/administracion/comite/cargos">
    <?= $oc ?>
    <div class="card__head card__head--rule">
      <div class="section-title"><h2 id="t-cargos">Cargos que deciden</h2><p>La solicitud se aprueba cuando todos aprueban. Si alguno pide correcciones, vuelve a la empresa y, ya corregida, pasa a otra sesión. El suplente decide si el titular no lo ha hecho. Aquí aparecen las personas de OPAIN con el rol Aprobador.</p></div>
    </div>
    <div class="tabla-caja">
      <table class="tabla tabla--tarjetas">
        <thead><tr><th scope="col">Cargo</th><th scope="col">Titular</th><th scope="col">Suplente</th><th scope="col">Decide por defecto</th><th scope="col">Quitar</th></tr></thead>
        <tbody>
          <?php foreach ($this->cargos as $c) { $n = "cargo[{$c->cargo_id}]"; ?>
            <tr>
              <td><input class="control" aria-label="Nombre del cargo" name="<?= $n ?>[nombre]" value="<?= $this->e($c->cargo_nombre) ?>"></td>
              <td data-t="Titular"><?= $lista("{$n}[titular]", $c->cargo_titular, 'Titular de ' . $c->cargo_nombre) ?></td>
              <td data-t="Suplente"><?= $lista("{$n}[suplente]", $c->cargo_suplente, 'Suplente de ' . $c->cargo_nombre) ?></td>
              <td data-t="Por defecto"><label class="check"><input type="checkbox" name="<?= $n ?>[requerido]" value="1" <?= $c->cargo_requerido ? 'checked' : '' ?>><span class="sr-only">Decide por defecto</span></label></td>
              <td data-t="Quitar"><label class="check check--danger"><input type="checkbox" name="<?= $n ?>[quitar]" value="1"><span class="sr-only">Quitar el cargo <?= $this->e($c->cargo_nombre) ?></span></label></td>
            </tr>
          <?php } ?>
          <tr class="tabla__nueva">
            <td><input class="control" aria-label="Nuevo cargo" name="cargo[nuevo][nombre]" placeholder="Nuevo cargo"></td>
            <td data-t="Titular"><?= $lista('cargo[nuevo][titular]', 0, 'Titular del nuevo cargo') ?></td>
            <td data-t="Suplente"><?= $lista('cargo[nuevo][suplente]', 0, 'Suplente del nuevo cargo') ?></td>
            <td colspan="2"></td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="card__foot form-actions form-actions--end"><button class="btn btn--main"><?= Ui::icono('guardar') ?>Guardar cargos</button></div>
  </form>
</section>

<section class="card" aria-labelledby="t-asis">
  <div class="card__head"><div class="section-title"><h2 id="t-asis">Asistentes</h2><p>Reciben la convocatoria, ven la agenda y comentan. Aquí aparecen las personas de OPAIN con el rol Asistente del comité.</p></div><span class="count"><?= count($this->miembros) ?></span></div>
  <div class="grid">
    <div class="col-6">
      <?php if ($this->miembros) { ?>
        <ul class="people">
          <?php foreach ($this->miembros as $m) { ?>
            <li class="person">
              <span class="avatar avatar--sm" aria-hidden="true"><?= $this->e(Ui::iniciales($m->user_names)) ?></span>
              <span class="person__text"><strong><?= $this->e($m->user_names) ?><?= $m->user_state == 1 ? '' : ' <span class="badge badge--sm">Inactivo</span>' ?></strong><span><?= $this->e($m->empresa_nombre) ?></span></span>
              <form method="post" action="/administracion/comite/miembro"><?= $oc ?><input type="hidden" name="quitar" value="<?= Core_Model_IdCrypt::encrypt($m->user_id) ?>"><button class="btn btn--ghost btn--sm" aria-label="Quitar a <?= $this->e($m->user_names) ?>">Quitar</button></form>
            </li>
          <?php } ?>
        </ul>
      <?php } else { ?>
        <p class="meta">Todavía no hay asistentes.</p>
      <?php } ?>
    </div>
    <form class="col-6 stack stack--tight" method="post" action="/administracion/comite/miembro">
      <?= $oc ?>
      <div class="campo"><label class="campo__etiqueta" for="us">Agregar personas</label><select class="control control--multi" id="us" name="usuarios[]" multiple size="6" aria-describedby="us-ayuda"><?php foreach ($this->disponibles as $u) { ?><option value="<?= Core_Model_IdCrypt::encrypt($u->user_id) ?>"><?= $this->e("{$u->user_names} · {$u->empresa_nombre}") ?></option><?php } ?></select><p class="campo__ayuda" id="us-ayuda">Mantenga Ctrl o Cmd para elegir varias.</p></div>
      <div class="form-actions form-actions--end"><button class="btn btn--secondary"><?= Ui::icono('persona-mas') ?>Agregar</button></div>
    </form>
  </div>
</section>
