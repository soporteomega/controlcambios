<?php
use Core_Model_Solicitud_Flujo as Flujo;
use Core_Model_Ui as Ui;

$s = $this->s; $x = $this->x; $n = $this->n; $z = $this->zona;
$id = Core_Model_IdCrypt::encrypt($s->solicitud_id);
$oculto = Ui::csrf() . '<input type="hidden" name="id" value="' . $id . '">';
$puede = fn($a) => Flujo::puede($a, $s);
$editables = $x->editables();
$opain = $this->usuario->empresa_tipo === 'opain';
$estado = Core_Model_Solicitud_Estados::visible($s->solicitud_estado);

// Formularios de una sola acción (POST con CSRF)
$form = fn($accion, $texto, $clase, $icono = '') => '<form method="post" action="' . $z . '/solicitud/' . $accion . '">' . $oculto . '<button class="' . $clase . '">' . ($icono ? Ui::icono($icono) : '') . Ui::e($texto) . '</button></form>';
$abre = fn($d, $texto, $clase, $icono = '') => '<button class="' . $clase . '" type="button" data-dialogo="' . $d . '">' . ($icono ? Ui::icono($icono) : '') . Ui::e($texto) . '</button>';

$propuesta = (bool) $s->solicitud_iniciador;
$suBorrador = !$opain && $propuesta && $s->solicitud_estado === 'borrador';
// La inició un proveedor: OPAIN completa su parte y después firma
$enRevision = $opain && $s->solicitud_estado === 'revision_opain';
$faltaOpain = $enRevision && array_filter($editables, fn($k) => $x->errores($k));
// Una sola acción principal (amarilla); el resto, secundarias o en "Más"
$principal = '';
if ($puede('decidir')) {
  $principal = $abre('d_decidir', 'Decidir', 'btn btn--main', 'comite');
} elseif ($editables && !($enRevision && !$faltaOpain)) {
  $principal = '<a class="btn btn--main" href="' . $z . '/solicitud/paso?id=' . $id . '">' . Ui::icono('lapiz') . ($enRevision ? 'Completar datos de OPAIN' : ($s->solicitud_estado === 'con_observaciones' ? 'Corregir' : ($s->solicitud_estado === 'en_comite' ? 'Completar Tecnología' : 'Continuar diligenciando'))) . '</a>';
} elseif ($puede('tomar')) {
  $principal = $form('tomar', 'Tomar esta solicitud', 'btn btn--main', 'persona');
} elseif ($puede('revisar')) {
  $principal = $abre('d_firmar', 'Firmar y pasar a comité', 'btn btn--main', 'escudo');
} elseif ($puede('ejecutar')) {
  $principal = $abre('d_ejecutar', 'Registrar la ejecución', 'btn btn--main', 'rayo');
} elseif ($puede('cerrar')) {
  $principal = $abre('d_cerrar', 'Aceptar entregables y cerrar', 'btn btn--main', 'check-circulo');
}
$secundarias = '';
$mas = '';
if ($editables && $puede('decidir')) { $secundarias .= '<a class="btn btn--secondary" href="' . $z . '/solicitud/paso?id=' . $id . '">' . Ui::icono('lapiz') . 'Completar Tecnología</a>'; }
if ($editables && $puede('tomar')) { $secundarias .= $form('tomar', 'Tomar', 'btn btn--secondary', 'persona'); }
if ($enRevision && $editables && !$faltaOpain) { $mas .= '<a href="' . $z . '/solicitud/paso?id=' . $id . '">' . Ui::icono('lapiz') . 'Editar datos de OPAIN</a>'; }
if ($puede('revisar')) { $secundarias .= $abre('d_devolver', 'Devolver con observaciones', 'btn btn--secondary', 'mensaje'); }
$secundarias .= '<a class="btn btn--secondary" href="' . $z . '/solicitud/pdf?id=' . $id . '">' . Ui::icono('descargar') . 'PDF</a>';
if ($opain) { $mas .= '<a href="' . $z . '/solicitud/excel?id=' . $id . '">' . Ui::icono('exportar') . 'Excel oficial</a>'; }
if ($puede('ejecutar') && $principal && strpos($principal, 'd_ejecutar') === false) { $mas .= $abre('d_ejecutar', 'Registrar la ejecución', '', 'rayo'); }
if ($puede('cerrar') && strpos($principal, 'd_cerrar') === false) { $mas .= $abre('d_cerrar', 'Aceptar entregables y cerrar', '', 'check-circulo'); }
if ($puede('reasignar')) { $mas .= $abre('d_reasignar', 'Reasignar a otra persona', '', 'equipo'); }
if ($puede('transferir') && $this->encargados) { $mas .= $abre('d_transferir', 'Pasar a otra persona de OPAIN', '', 'equipo'); }
if ($puede('liberar')) { $mas .= $form('liberar', 'Liberar', '', 'volver'); }
if ($puede('ticket')) { $mas .= $abre('d_ticket', 'Ticket de mesa de ayuda', '', 'bandera'); }
if ($puede('cancelar')) { $mas .= $abre('d_cancelar', $suBorrador ? 'Descartar borrador' : 'Cancelar solicitud', 'menu-pop__danger', 'x-circulo'); }
$acciones = $secundarias
  . ($mas ? '<button class="btn btn--secondary btn--icon" type="button" popovertarget="mas-acciones" aria-label="Más acciones">' . Ui::icono('opciones') . '</button><div class="menu-pop menu-pop--anchor" id="mas-acciones" popover>' . $mas . '</div>' : '')
  . $principal;

// Línea de estados del ciclo
$fases = $opain
  ? array('Borrador', 'En el proveedor', 'Revisión OPAIN', 'Comité', 'Aprobada', 'Ejecutada', 'Cerrada')
  : array('En su empresa', 'Revisión OPAIN', 'Aprobada', 'Ejecutada', 'Cerrada');
$indice = $opain
  ? array('borrador' => 0, 'pendiente_proveedor' => 1, 'en_proveedor' => 1, 'con_observaciones' => 1, 'revision_opain' => 2, 'en_comite' => 3, 'aprobada' => 4, 'ejecutada' => 5, 'cerrada' => 7)
  : array('borrador' => 0, 'pendiente_proveedor' => 0, 'en_proveedor' => 0, 'con_observaciones' => 0, 'revision_opain' => 1, 'aprobada' => 2, 'ejecutada' => 3, 'cerrada' => 5);
$ahora = $indice[$estado] ?? null;

$comentarios = $this->comentarios;
$historia = $this->historia;
?>
<?= Ui::parcial('page-header', array(
  'migas' => array(array('Solicitudes', "$z/solicitud"), array($s->solicitud_codigo, null)),
  'titulo' => $s->solicitud_titulo,
  'acciones' => $acciones,
)) ?>
<div class="detail-meta">
  <?= Ui::estado($s->solicitud_estado) ?>
  <span class="code"><?= Ui::e($s->solicitud_codigo) ?></span>
  <?php if ($s->solicitud_ticket !== '') { ?><span class="meta">Ticket <?= Ui::e($s->solicitud_ticket) ?></span><?php } ?>
  <?php if ($s->solicitud_revision) { ?><span class="meta">Revisión <?= (int) $s->solicitud_revision ?></span><?php } ?>
</div>

<?php if ($s->solicitud_estado === 'cancelada') { echo Ui::aviso('Cancelada. Motivo: ' . $s->solicitud_motivo, 'error', 'x-circulo'); } ?>

<div class="grid detail">
  <div class="col-8 stack">
    <?php if ($ahora !== null) { ?>
      <section class="card" aria-label="Ciclo de la solicitud">
        <ol class="lifecycle<?= $s->solicitud_estado === 'con_observaciones' ? ' lifecycle--warn' : '' ?>">
          <?php foreach ($fases as $i => $f) { $c = $i < $ahora ? 'done' : ($i === $ahora ? 'now' : 'todo'); ?>
            <li class="lifecycle__step lifecycle__step--<?= $c ?>"<?= $c === 'now' ? ' aria-current="step"' : '' ?>><span class="lifecycle__dot"><?= $c === 'done' ? Ui::icono('check') : '' ?></span><span class="lifecycle__label"><?= Ui::e($f) ?></span></li>
          <?php } ?>
        </ol>
      </section>
    <?php } ?>

    <nav class="tabs" data-tabs aria-label="Secciones del detalle">
      <a id="t-resumen" href="#resumen" data-tab="resumen" aria-selected="true">Resumen</a>
      <a id="t-formulario" href="#formulario" data-tab="formulario">Formulario<span class="count"><?= count($x->visibles()) ?></span></a>
      <a id="t-comentarios" href="#comentarios" data-tab="comentarios">Comentarios<?php if ($comentarios) { ?><span class="count"><?= count($comentarios) ?></span><?php } ?></a>
      <a id="t-historial" href="#historial" data-tab="historial">Historial</a>
    </nav>

    <div id="resumen" data-tab-panel>
      <?php foreach (array_filter($x->observaciones, fn($o) => $o->observacion_resuelta === null) as $o) { echo Ui::aviso($x->formato->secciones[$o->observacion_seccion]['titulo'] . ' (' . $o->observacion_origen . ")\n" . $o->observacion_texto, 'warn', 'mensaje'); } ?>
      <section class="card">
        <div class="card__head"><h2><?= $propuesta ? 'Qué se va a cambiar' : 'Qué se necesita' ?></h2></div>
        <p class="texto"><?= Ui::e($s->solicitud_encargo) ?></p>
        <dl class="datos detail__datos">
          <?php if ($propuesta) { ?><div><dt>Iniciada por</dt><dd><?= Ui::e($n->iniciador . ', ' . $n->proveedor) ?></dd></div><?php } ?>
          <div><dt><?= $propuesta ? 'A cargo en OPAIN' : 'Solicitante' ?></dt><dd><?= Ui::e($n->solicitante . ($n->area ? ', ' . $n->area : '')) ?></dd></div>
          <div><dt>Ventana propuesta</dt><dd class="num"><?= $s->solicitud_inicio ? Ui::fecha($s->solicitud_inicio) . ' a ' . Ui::fecha($s->solicitud_fin) : 'Sin definir' ?></dd></div>
          <?php if ($s->solicitud_resultado !== '') { ?><div class="ancho"><dt>Ejecución</dt><dd><?= $s->solicitud_resultado === 'exitosa' ? 'Exitosa' : 'Revertida' ?>, del <?= Ui::fecha($s->solicitud_ejecutada_inicio) ?> al <?= Ui::fecha($s->solicitud_ejecutada_fin) ?><?= $s->solicitud_resultado_nota ? "\n" . Ui::e($s->solicitud_resultado_nota) : '' ?></dd></div><?php } ?>
          <?php if ($s->solicitud_cierre_nota) { ?><div class="ancho"><dt>Cierre</dt><dd><?= Ui::e($s->solicitud_cierre_nota) ?></dd></div><?php } ?>
        </dl>
      </section>
      <?php foreach ($this->decisiones as $d) {
        $res = $d->item_resultado !== '' ? Core_Model_Comite::RESULTADOS[$d->item_resultado] : null; ?>
        <section class="card">
          <div class="card__head"><h2>Comité, sesión <?= (int) $d->sesion_numero ?></h2><?= $res ? Ui::badge($res[0], $res[1]) : '' ?></div>
          <?php if ($d->aprobaciones) { ?>
            <ul class="votes">
              <?php foreach ($d->aprobaciones as $a) { $dec = Core_Model_Comite::DECISIONES[$a->aprobacion_decision]; ?>
                <li class="vote">
                  <span class="avatar avatar--sm" aria-hidden="true"><?= Ui::e(Ui::iniciales($a->aprobacion_nombre)) ?></span>
                  <span class="vote__who"><strong><?= Ui::e($a->aprobacion_cargo_nombre) ?></strong><span class="meta"><?= Ui::e($a->aprobacion_nombre) ?>, <?= Ui::fecha($a->aprobacion_fecha) ?></span><?php if ($a->aprobacion_comentario) { ?><span class="texto"><?= Ui::e($a->aprobacion_comentario) ?></span><?php } ?></span>
                  <?php if (count($d->aprobaciones) > 1) { echo Ui::badge($dec[0], $dec[1]); } ?>
                </li>
              <?php } ?>
            </ul>
          <?php } ?>
          <?php if ($d->item_nota) { ?><p class="texto meta"><?= Ui::e($d->item_nota) ?></p><?php } ?>
        </section>
      <?php } ?>
    </div>

    <div id="formulario" data-tab-panel>
      <div class="acc-group">
        <?php foreach ($x->visibles() as $k => $sec) { ?>
          <details class="acc" <?= count($x->formato->secciones) < 4 || $k === 'general' ? 'open' : '' ?>>
            <summary><?= Ui::e($sec['numero'] . '. ' . $sec['titulo']) ?><?= in_array($k, $editables, true) ? Ui::badge('Puede editarla', 'cian') : '' ?></summary>
            <div><?= Core_Model_Formato_Pintor::lectura($sec, $x->valores, $x->archivos) ?></div>
          </details>
        <?php } ?>
      </div>
    </div>

    <div id="comentarios" data-tab-panel>
      <section class="card">
        <div class="card__head"><h2>Comentarios</h2></div>
        <?php if ($comentarios) { ?>
          <ul class="comments">
            <?php foreach ($comentarios as $c) { ?>
              <li class="comment">
                <span class="avatar" aria-hidden="true"><?= Ui::e(Ui::iniciales($c->user_names)) ?></span>
                <div>
                  <p class="comment__head"><strong><?= Ui::e($c->user_names) ?></strong><span><?= Ui::e($c->empresa_nombre) ?>, <?= Ui::fecha($c->comentario_fecha) ?></span><?= $c->comentario_interno ? Ui::badge('Interno de OPAIN') : '' ?></p>
                  <p class="comment__body"><?= Ui::e($c->comentario_texto) ?></p>
                </div>
              </li>
            <?php } ?>
          </ul>
        <?php } else {
          echo Ui::parcial('empty-state', array('dibujo' => 'bandeja', 'titulo' => 'Sin comentarios', 'texto' => 'Las preguntas y aclaraciones sobre esta solicitud quedan aquí.', 'compacto' => true));
        } ?>
        <?php if ($puede('comentar')) { ?>
          <form class="comment-form" method="post" action="<?= $z ?>/solicitud/comentar"><?= $oculto ?>
            <div class="campo"><label class="campo__etiqueta" for="texto">Nuevo comentario</label><textarea class="control" id="texto" name="texto" required maxlength="5000" placeholder="Escriba su comentario"></textarea>
              <?php if ($opain) { ?><p class="campo__ayuda"><?= Flujo::puedeCompartir($s) ? 'Si no marca la casilla, solo lo ve OPAIN.' : 'Solo lo ve OPAIN.' ?></p><?php } ?></div>
            <div class="form-actions form-actions--between">
              <?php if (Flujo::puedeCompartir($s)) { ?><label class="check"><input type="checkbox" name="compartir" value="1">Que también lo vea el proveedor</label><?php } else { ?><span></span><?php } ?>
              <button class="btn btn--secondary"><?= Ui::icono('mensaje') ?>Comentar</button>
            </div>
          </form>
        <?php } ?>
      </section>
    </div>

    <div id="historial" data-tab-panel>
      <section class="card">
        <div class="card__head"><h2>Historial</h2><span class="card__meta"><?= count($historia) ?> eventos</span></div>
        <ol class="linea"><?php foreach ($historia as $h) { ?><li><strong><?= Ui::e($this->textos[$h->auditoria_accion]) ?></strong><br><span class="meta"><?= Ui::e($h->user_names ?: 'Sistema') ?>, <?= Ui::fecha($h->auditoria_fecha) ?></span></li><?php } ?></ol>
      </section>
    </div>
  </div>

  <aside class="col-4 stack" data-panel aria-label="Datos clave">
    <section class="card">
      <div class="card__head"><h2>Datos clave</h2></div>
      <dl class="facts">
        <div><dt>Proveedor</dt><dd><?= Ui::e($n->proveedor) ?></dd></div>
        <div><dt>Responsable</dt><dd><?= Ui::e($n->responsable ?: 'Nadie la ha tomado') ?></dd></div>
        <div><dt>Área</dt><dd><?= Ui::e($n->area ?: 'Sin área') ?></dd></div>
        <div><dt>Ejecución</dt><dd class="num"><?= $s->solicitud_inicio ? Ui::fecha($s->solicitud_inicio) : 'Sin definir' ?></dd></div>
        <?php if ($opain && $this->decisiones) { $ult = $this->decisiones[0]; ?><div><dt>Comité</dt><dd>Sesión <?= (int) $ult->sesion_numero ?>, <?= Ui::fecha($ult->sesion_fecha, false) ?></dd></div><?php } ?>
      </dl>
    </section>
    <?php if ($this->revisiones) { ?>
      <section class="card">
        <div class="card__head"><h2>Revisiones firmadas</h2></div>
        <ul class="linea"><?php foreach ($this->revisiones as $r) { ?><li><strong>Revisión <?= (int) $r->revision_numero ?></strong><br><span class="meta"><?= Ui::e($r->revision_firma_nombre . ', ' . $r->revision_firma_rol) ?>, <?= Ui::fecha($r->revision_fecha) ?></span><br><a class="meta-link" href="<?= $z ?>/solicitud/pdf?id=<?= $id ?>&amp;rev=<?= (int) $r->revision_numero ?>"><?= Ui::icono('descargar', 'icono--14') ?>PDF de la revisión</a></li><?php } ?></ul>
      </section>
    <?php } ?>
  </aside>
</div>
<?php
$campo = fn($nombre, $etq, $control, $ayuda = '') => '<div class="campo"><label class="campo__etiqueta" for="k_' . $nombre . '">' . $etq . '</label>' . $control . ($ayuda ? '<p class="campo__ayuda">' . $ayuda . '</p>' : '') . '</div>';
$modal = fn($d, $titulo, $accion, $cuerpo, $boton, $clase = '', $desc = '') => Ui::parcial('modal', array('id' => $d, 'titulo' => $titulo, 'accion' => "$z/solicitud/$accion", 'oculto' => $oculto, 'cuerpo' => $cuerpo, 'boton' => $boton, 'clase' => $clase, 'descripcion' => $desc));
if ($puede('revisar')) {
  $obs = '';
  foreach ($x->formato->secciones as $k => $sec) { if ($sec['responsable'] !== 'secretario' && !($propuesta && $sec['responsable'] === 'opain')) { $obs .= $campo("obs_$k", Ui::e($sec['titulo']), '<textarea class="control control--short" id="k_obs_' . Ui::e($k) . '" name="obs[' . Ui::e($k) . ']"></textarea>'); } }
  echo $modal('d_devolver', 'Devolver con observaciones', 'devolver', '<div class="modal__scroll">' . $obs . '</div>', 'Devolver', '', 'Escriba solo en las secciones que se deben corregir. Las demás quedan bloqueadas.');
  // Lo obligatorio de la sección interna (prioridad y tipo de cambio) se elige al firmar.
  $tec = '';
  foreach (Flujo::alFirmar($x->formato) as $sec) { $tec .= str_replace('aria-required="true"', 'required', Core_Model_Formato_Pintor::formulario($sec, $x->valores)); }
  echo $modal('d_firmar', 'Firmar y pasar a comité', 'firmar', '<div class="campos">' . str_replace('class="campo"', 'class="campo campo--6"', $campo('nombre', 'Nombre del autorizado', '<input class="control" id="k_nombre" name="nombre" required value="' . Ui::e($this->usuario->user_names) . '">') . $campo('rol', 'Rol', '<input class="control" id="k_rol" name="rol" required value="' . Ui::e($this->usuario->user_cargo) . '">')) . '</div>' . $tec . '<label class="choice choice--row"><input type="checkbox" name="acepta" value="1" required><span class="choice__mark">' . Ui::icono('check') . '</span><span class="choice__body"><span class="choice__title">Revisé el contenido y autorizo pasarlo al comité</span><span class="choice__text">Quedan registrados su usuario, la fecha y la dirección IP.</span></span></label>', 'Firmar y pasar a comité');
}
if ($this->misCargos) {
  $cargos = $this->misCargos;
  $uno = count($cargos) === 1;
  $num = Core_Model_Comite::ultimoNumero($cargos[0]->cargo_comite);
  ob_start(); ?>
  <div class="modal__scroll decision">
    <?php if ($uno) { ?><input type="hidden" name="cargo" value="<?= Core_Model_IdCrypt::encrypt($cargos[0]->cargo_id) ?>">
    <?php } else { ?><div class="campo"><label class="campo__etiqueta" for="k_cargo">Decide como</label><select class="control" id="k_cargo" name="cargo"><?php foreach ($cargos as $c) { ?><option value="<?= Core_Model_IdCrypt::encrypt($c->cargo_id) ?>"><?= Ui::e($c->cargo_nombre) ?></option><?php } ?></select></div><?php } ?>
    <fieldset>
      <legend class="sr-only">Decisión</legend>
      <div class="choices choices--two">
        <?php foreach (array('aprobar' => array('Aprobar', 'Se puede ejecutar en la ventana propuesta.', 'check-circulo'), 'observar' => array('Devolver para corregir', 'Vuelve a quien debe ajustarla.', 'alerta')) as $v => $t) { ?>
          <label class="choice choice--<?= $v ?>">
            <input type="radio" name="decision" value="<?= $v ?>" required>
            <span class="choice__icon"><?= Ui::icono($t[2]) ?></span>
            <span class="choice__body"><span class="choice__title"><?= $t[0] ?></span><span class="choice__text"><?= $t[1] ?></span></span>
            <span class="choice__mark" aria-hidden="true"><?= Ui::icono('check') ?></span>
          </label>
        <?php } ?>
      </div>
    </fieldset>
    <fieldset class="stack obs">
      <legend class="campo__etiqueta">Qué se debe corregir</legend>
      <p class="campo__ayuda">Escriba solo en las secciones que deben cambiar. Esto es lo que le llega a la empresa.</p>
      <?php foreach ($x->formato->secciones as $k => $sec) { if ($sec['responsable'] !== 'secretario') { echo $campo("dec_$k", Ui::e($sec['titulo']), '<textarea class="control control--short" id="k_dec_' . Ui::e($k) . '" name="obs[' . Ui::e($k) . ']"></textarea>'); } } ?>
    </fieldset>
    <?= $campo('comentario', 'Comentario interno <span class="muted">(opcional)</span>', '<textarea class="control control--short" id="k_comentario" name="comentario"></textarea>', 'La empresa no lo ve.') ?>
    <?= $campo('numero', 'Sesión del comité n.º', '<input class="control" type="number" min="1" max="' . Core_Model_Comite::MAX_SESION . '" id="k_numero" name="numero" required value="' . $num . '">', 'Viene con la última usada. Si fue otra reunión, cambie el número.') ?>
  </div>
  <?php echo $modal('d_decidir', 'Su decisión' . ($uno ? ' como ' . $cargos[0]->cargo_nombre : ''), 'decidir', ob_get_clean(), 'Registrar decisión', '', 'Queda en firme al registrarla: nadie más tiene que decidir.');
}
if ($puede('reasignar')) {
  $op = ''; foreach ($this->equipo as $u) { $op .= '<option value="' . Core_Model_IdCrypt::encrypt($u->user_id) . '"' . ($u->user_id == $s->solicitud_responsable ? ' selected' : '') . '>' . Ui::e($u->user_names) . '</option>'; }
  echo $modal('d_reasignar', 'Reasignar', 'reasignar', $campo('usuario', 'Persona', "<select class=\"control\" id=\"k_usuario\" name=\"usuario\">$op</select>"), 'Reasignar');
}
if ($puede('transferir') && $this->encargados) {
  $op = ''; foreach ($this->encargados as $u) { $op .= '<option value="' . Core_Model_IdCrypt::encrypt($u->user_id) . '">' . Ui::e($u->user_names . ($u->user_cargo ? ' · ' . $u->user_cargo : '')) . '</option>'; }
  echo $modal('d_transferir', 'Pasar a otra persona de OPAIN', 'transferir', $campo('persona', 'Persona', "<select class=\"control\" id=\"k_persona\" name=\"persona\" required><option value=\"\">Elija una persona</option>$op</select>"), 'Pasar', '', 'Recibe el aviso y queda a cargo. Los datos del solicitante se cambian por los suyos.');
}
if ($puede('ejecutar')) {
  echo $modal('d_ejecutar', 'Registrar la ejecución', 'ejecutar', '<fieldset class="campo"><legend class="campo__etiqueta">Resultado</legend><div class="opciones"><label class="opcion"><input type="radio" name="resultado" value="exitosa" required>Exitosa</label><label class="opcion"><input type="radio" name="resultado" value="revertida">Revertida</label></div></fieldset><div class="campos">' . str_replace('class="campo"', 'class="campo campo--6"', $campo('inicio', 'Inicio real', '<input class="control" type="datetime-local" id="k_inicio" name="inicio" required>') . $campo('fin', 'Fin real', '<input class="control" type="datetime-local" id="k_fin" name="fin" required>')) . '</div>' . $campo('nota', 'Nota', '<textarea class="control" id="k_nota" name="nota"></textarea>', 'Obligatoria si se revirtió.'), 'Guardar');
}
if ($puede('cerrar')) {
  echo $modal('d_cerrar', 'Cerrar la solicitud', 'cerrar', '<label class="choice choice--row"><input type="checkbox" name="acepta" value="1" required><span class="choice__mark">' . Ui::icono('check') . '</span><span class="choice__body"><span class="choice__title">Revisé los entregables contra sus criterios de aceptación</span></span></label>' . $campo('cnota', 'Nota', '<textarea class="control" id="k_cnota" name="nota"></textarea>'), 'Cerrar solicitud');
}
if ($puede('cancelar')) {
  echo $modal('d_cancelar', $suBorrador ? 'Descartar el borrador' : 'Cancelar la solicitud', 'cancelar', $campo('motivo', 'Motivo', '<textarea class="control" id="k_motivo" name="motivo" required></textarea>'), $suBorrador ? 'Descartar' : 'Cancelar solicitud', 'btn--danger-solid', $suBorrador ? 'No se puede deshacer. OPAIN no la ha recibido y no se le avisa.' : 'No se puede deshacer. El proveedor recibe el aviso.');
}
if ($puede('ticket')) {
  echo $modal('d_ticket', 'Ticket de mesa de ayuda', 'ticket', $campo('ticket', 'Número', '<input class="control" id="k_ticket" name="ticket" maxlength="60" value="' . Ui::e($s->solicitud_ticket) . '">'), 'Guardar');
}
?>
