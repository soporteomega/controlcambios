<?php
use Core_Model_Ui as Ui;

$v = $this->v;
$id = Core_Model_IdCrypt::encrypt($v->version_id);
$borrador = $v->version_estado === 'borrador';
$oc = '<input type="hidden" name="csrf" value="' . $this->e($this->csrf) . '"><input type="hidden" name="id" value="' . $id . '">';
$js = 'skins/administracion/js/constructor.js';
$tonos = array('publicada' => 'ok', 'borrador' => 'warn', 'retirada' => '');

$acciones = '<a class="btn btn--ghost" target="_blank" rel="noopener" href="/administracion/previa?id=' . $id . '">' . Ui::icono('ojo') . 'Vista previa</a>';
if ($borrador) {
	$acciones .= '<button class="btn btn--secondary" type="button" id="guardar">' . Ui::icono('guardar') . 'Guardar borrador</button>'
		. '<form method="post" action="/administracion/formato/publicar" id="publicar">' . $oc . '<button class="btn btn--main">' . Ui::icono('enviar') . 'Publicar</button></form>';
}
echo Ui::parcial('page-header', array(
	'titulo' => $this->titlesection,
	'migas' => array(array('Formatos', '/administracion/formato'), array($v->formato_codigo . ' v' . $v->version_numero, null)),
	'acciones' => $acciones,
));
?>
<div class="detail-meta">
  <?= Ui::badge(ucfirst($v->version_estado), $tonos[$v->version_estado] ?? '') ?>
  <span class="code"><?= $this->e($v->formato_codigo) ?></span>
  <span class="meta" id="estado" role="status"></span>
</div>
<div id="errores"></div>
<?php if (!$borrador) { echo Ui::aviso('Esta versión no se puede modificar. Cree una versión nueva desde el listado.', '', 'candado'); } ?>

<div class="grid">
  <div class="col-8 stack">
    <div id="constructor" class="stack" data-edita="<?= $borrador ? 1 : 0 ?>" data-id="<?= $id ?>" data-csrf="<?= $this->e($this->csrf) ?>"></div>
    <script type="application/json" id="definicion"><?= json_encode(json_decode($v->version_definicion), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <script type="application/json" id="catalogo"><?= json_encode(array('tipos' => Core_Model_Formato::TIPOS, 'columnas' => array_intersect_key(Core_Model_Formato::TIPOS, array_flip(Core_Model_Formato_Constructor::TIPOS_COLUMNA)) + array('calculado' => 'Calculado (producto)', 'duracion' => 'Duración')), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
  </div>
  <aside class="col-4 stack">
    <section class="card" aria-labelledby="t-plantilla">
      <div class="card__head"><h2 id="t-plantilla">Plantilla de Excel</h2></div>
      <?php if ($this->sinMarcador === null) { ?>
        <p class="meta">Esta versión todavía no tiene plantilla: se podrá descargar en PDF, pero no en Excel.</p>
      <?php } else { ?>
        <p><a class="meta-link" href="/administracion/formato/descargar?id=<?= $id ?>"><?= Ui::icono('descargar', 'icono--16') ?>Descargar la plantilla actual</a></p>
        <p class="meta"><?= $this->sinMarcador ? 'Estos campos no aparecen en ella: ' . $this->e(implode(', ', $this->sinMarcador)) . '.' : 'Incluye todos los campos.' ?></p>
      <?php } ?>
      <?php if ($borrador) { ?>
        <form class="stack stack--tight" method="post" enctype="multipart/form-data" action="/administracion/formato/plantilla">
          <?= $oc ?>
          <div class="campo"><label class="campo__etiqueta" for="pl">Archivo .xlsx con marcadores</label><input class="control" type="file" id="pl" name="plantilla" accept=".xlsx" required></div>
          <button class="btn btn--secondary"><?= Ui::icono('subir') ?>Subir plantilla</button>
        </form>
      <?php } ?>
    </section>
    <details class="acc">
      <summary>Cómo se escriben los marcadores</summary>
      <div class="prose stack stack--tight">
        <p>Escriba el identificador del campo entre llaves dobles en la celda o casilla donde va el dato:</p>
        <ul class="bullets">
          <li><code>{{proyecto}}</code>: el valor del campo.</li>
          <li><code>{{ventana_inicio|fecha}}</code>, <code>|hora</code>, <code>|dia</code>, <code>|mes</code> o <code>|anio</code>: una parte de una fecha.</li>
          <li><code>{{urgencia=alta}}</code>: una X si esa opción está elegida.</li>
          <li><code>{{plan_pruebas.1.tarea}}</code>: la columna de la fila 1 de una tabla. Las filas que no quepan van a la hoja «Continuación».</li>
        </ul>
        <p>Datos del sistema:</p>
        <ul class="bullets"><?php foreach (Core_Model_Exportar_Datos::SISTEMA as $k => $t) { ?><li><code>{{<?= $this->e($k) ?>}}</code>: <?= $this->e($t) ?></li><?php } ?></ul>
      </div>
    </details>
  </aside>
</div>
<script src="/<?= $js ?>?v=<?= filemtime(PUBLIC_PATH . $js) ?>" defer></script>
