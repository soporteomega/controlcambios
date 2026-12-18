<?php
use Core_Model_Ui as Ui;

$s = $this->s; $x = $this->x; $clave = $this->clave; $z = $this->zona;
$id = Core_Model_IdCrypt::encrypt($s->solicitud_id);
$url = fn($c) => "$z/solicitud/paso?id=$id&s=$c";
$sec = $clave === 'revisar' ? null : $x->formato->secciones[$clave];
$edita = $sec && in_array($clave, $this->editables, true);
$mias = array_values(array_filter($this->editables, fn($c) => $x->formato->secciones[$c]['responsable'] !== 'secretario'));
$opain = $this->usuario->empresa_tipo === 'opain';
$propuesta = (bool) $s->solicitud_iniciador;
// Un proveedor la inició y OPAIN completa su parte antes de firmar
$porFirmar = $opain && $s->solicitud_estado === 'revision_opain';
$eligePersona = !$opain && $propuesta && $s->solicitud_estado === 'borrador';

// Pasos: las secciones visibles y, al final, el resumen
$visibles = $x->visibles();
$total = count($visibles);
$listos = count(array_filter(array_keys($visibles), fn($k) => empty($this->faltan[$k])));
$pct = $total ? (int) round($listos * 100 / $total) : 0;
$claves = array_keys($visibles);
$posicion = $clave === 'revisar' ? $total + 1 : array_search($clave, $claves, true) + 1;
$cierre = $porFirmar ? 'Resumen' : 'Resumen y envío';
$tituloActual = $sec ? $sec['titulo'] : $cierre;

$check = Ui::icono('check');
$candado = Ui::icono('candado');
$pie = function ($derecha) use ($url) {
  $izq = $this->anterior ? '<a class="btn btn--ghost" href="' . Ui::e($url($this->anterior)) . '">' . Ui::icono('volver') . 'Anterior</a>' : '<span></span>';
  return '<div class="wizard-bar"><div class="wizard-bar__start">' . $izq . '<span class="wizard-bar__status" data-guardado role="status"></span></div><div class="wizard-bar__end">' . $derecha . '</div></div>';
};
?>
<?= Ui::parcial('page-header', array(
  'migas' => array(array('Solicitudes', "$z/solicitud"), array($s->solicitud_codigo, "$z/solicitud/ver?id=$id"), array('Diligenciar', null)),
  'titulo' => $s->solicitud_titulo,
  'acciones' => Ui::estado($s->solicitud_estado),
)) ?>

<div class="wizard">
  <nav class="stepper wizard__steps" aria-label="Pasos del formulario">
    <p class="stepper__now">Paso <?= (int) $posicion ?> de <?= $total + 1 ?> <span>· <?= Ui::e($tituloActual) ?></span></p>
    <div class="stepper__progress">
      <p class="stepper__count"><span><strong><?= $listos ?> de <?= $total ?></strong> secciones</span><span><?= $pct ?> %</span></p>
      <div class="bar" role="progressbar" aria-label="Avance" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $pct ?>"><i style="--p: <?= $pct / 100 ?>"></i></div>
    </div>
    <ol class="stepper__list">
      <?php foreach ($visibles as $k => $otra) {
        $ajeno = !in_array($k, $this->editables, true);
        $listo = empty($this->faltan[$k]);
        $estado = $k === $clave ? 'current' : ($ajeno ? 'locked' : ($listo ? 'done' : 'todo'));
        $meta = $ajeno ? 'Lo diligencia ' . (Core_Model_Formato::RESPONSABLES[$otra['responsable']] ?? 'otra persona') : ($listo ? 'Completo' : ''); ?>
        <li class="step step--<?= $estado ?><?= $listo && $estado === 'current' ? ' step--done' : '' ?>">
          <a class="step__link" href="<?= Ui::e($url($k)) ?>"<?= $k === $clave ? ' aria-current="step"' : '' ?>>
            <span class="step__dot"><?= $estado === 'done' ? $check : ($estado === 'locked' ? $candado : (int) ($otra['numero'] ?: array_search($k, $claves, true) + 1)) ?></span>
            <span class="step__text"><span class="step__title"><?= Ui::e($otra['titulo']) ?></span><?php if ($meta !== '') { ?><span class="step__meta"><?= Ui::e($meta) ?></span><?php } ?></span>
          </a>
        </li>
      <?php } ?>
      <li class="step step--<?= $clave === 'revisar' ? 'current' : 'todo' ?>">
        <a class="step__link" href="<?= Ui::e($url('revisar')) ?>"<?= $clave === 'revisar' ? ' aria-current="step"' : '' ?>>
          <span class="step__dot"><?= Ui::icono('enviar') ?></span>
          <span class="step__text"><span class="step__title"><?= $cierre ?></span></span>
        </a>
      </li>
    </ol>
  </nav>

  <div class="wizard__main">
    <?php if ($sec) { ?>
      <section class="card wizard-card" aria-labelledby="paso-titulo">
        <header class="step-head">
          <span class="step-head__num"><?= Ui::e($sec['numero'] ?: $posicion) ?></span>
          <div class="step-head__text">
            <h2 id="paso-titulo"><?= Ui::e($sec['titulo']) ?></h2>
            <?php if (!empty($sec['ayuda'])) { ?><p><?= Ui::e($sec['ayuda']) ?></p><?php } ?>
          </div>
          <?php if (!$edita) { ?><span class="badge badge--plain"><?= Ui::e('Lo diligencia ' . (Core_Model_Formato::RESPONSABLES[$sec['responsable']] ?? 'otra persona')) ?></span><?php } ?>
        </header>
        <?php foreach ($x->observada($clave) as $o) { echo Ui::aviso($o->observacion_origen . "\n" . $o->observacion_texto, 'warn', 'mensaje'); } ?>
        <?php if ($edita) { ?>
          <form method="post" action="<?= $z ?>/solicitud/guardar" enctype="multipart/form-data" data-wizard novalidate>
            <?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="seccion" value="<?= Ui::e($clave) ?>"><input type="hidden" name="version" value="<?= (int) $x->secciones[$clave]->solsec_version ?>">
            <button class="sr-only" tabindex="-1" aria-hidden="true" name="ir" value="<?= Ui::e($this->siguiente) ?>"></button>
            <?php // Responsables sugeridos: la empresa del proveedor, OPAIN y la lista de contactos de los planes.
            $planes = Core_Model_Formato_Plan::planes($x->formato->campos);
            $contexto = array('proveedor' => (string) $this->n->proveedor, 'contactos' => $planes ? Core_Model_Formato_Plan::contactos($planes[0], $x->valores) : array()); ?>
            <?= Core_Model_Formato_Pintor::formulario($sec, $x->valores, $this->errores, $x->archivos, $contexto) ?>
            <?= $pie('<button class="btn btn--secondary" name="ir" value="salir">Guardar y salir</button><button class="btn" name="ir" value="' . Ui::e($this->siguiente) . '">Guardar y continuar</button>') ?>
          </form>
        <?php } else { ?>
          <?= Core_Model_Formato_Pintor::lectura($sec, $x->valores, $x->archivos) ?>
          <?= $pie('<a class="btn" href="' . Ui::e($url($this->siguiente)) . '">Continuar</a>') ?>
        <?php } ?>
      </section>
    <?php } else {
      $pend = array_filter(array_intersect_key($this->faltan, array_flip($mias))); ?>
      <section class="card wizard-card" aria-labelledby="paso-titulo">
        <header class="step-head">
          <span class="step-head__num"><?= Ui::icono('enviar') ?></span>
          <div class="step-head__text">
            <h2 id="paso-titulo"><?= $cierre ?></h2>
            <p>Revise cada sección antes de <?= $porFirmar ? 'firmar' : 'enviar' ?>.</p>
          </div>
        </header>
        <?php if ($mias && $pend) { ?>
          <?= Ui::aviso('Faltan datos en ' . count($pend) . (count($pend) === 1 ? ' sección' : ' secciones') . '. Corríjalas para poder ' . ($porFirmar ? 'firmar' : 'enviar') . '.', 'warn', 'alerta') ?>
          <ul class="todo todo--inset">
            <?php foreach ($pend as $k => $er) { ?>
              <li><a class="todo__row" href="<?= Ui::e($url($k)) ?>&amp;rev=1">
                <span class="todo__icon st-con_observaciones"><?= Ui::icono('alerta') ?></span>
                <span class="todo__main"><span class="todo__title"><?= Ui::e($x->formato->secciones[$k]['titulo']) ?></span><span class="todo__sub"><?= count($er) ?> <?= count($er) === 1 ? 'campo por corregir' : 'campos por corregir' ?></span></span>
                <span class="todo__side"><span class="btn btn--ghost btn--sm">Corregir</span></span>
                <?= Ui::icono('chevron-der', 'todo__go') ?>
              </a></li>
            <?php } ?>
          </ul>
        <?php } elseif ($mias && $porFirmar) { ?>
          <div class="ready">
            <span class="ready__icon"><?= Ui::icono('check') ?></span>
            <div><h3>Los datos de OPAIN están completos</h3><p class="meta">Ya puede firmarla o devolverla desde el detalle.</p></div>
            <a class="btn btn--main" href="<?= Ui::e("$z/solicitud/ver?id=$id") ?>">Ir a firmar</a>
          </div>
        <?php } elseif ($mias && $eligePersona) { ?>
          <form class="form-card" method="post" action="<?= $z ?>/solicitud/enviar"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>">
            <div class="ready">
              <span class="ready__icon"><?= Ui::icono('check') ?></span>
              <div><h3>Todo listo para enviarla</h3><p class="meta">Al enviarla, la persona que elija recibe el aviso y usted ya no la podrá editar.</p></div>
            </div>
            <div class="campo"><label class="campo__etiqueta" for="persona">Persona de OPAIN que la recibe</label>
              <select class="control" id="persona" name="persona" required><option value="">Elija una persona</option><?php foreach ($this->encargados as $u) { ?><option value="<?= Core_Model_IdCrypt::encrypt($u->user_id) ?>" <?= $u->user_id == $s->solicitud_solicitante ? 'selected' : '' ?>><?= Ui::e($u->user_names . ($u->user_cargo ? ' · ' . $u->user_cargo : '')) ?></option><?php } ?></select></div>
            <div class="form-actions form-actions--end"><button class="btn btn--main"><?= Ui::icono('enviar') ?>Enviar a revisión de OPAIN</button></div>
          </form>
        <?php } elseif ($mias) { $asigna = $s->solicitud_estado === 'borrador'; ?>
          <div class="ready">
            <span class="ready__icon"><?= Ui::icono('check') ?></span>
            <div><h3><?= $asigna ? 'Todo listo para asignarla' : 'Todo listo para enviarla' ?></h3>
              <p class="meta"><?= $asigna ? 'La recibirá el equipo de ' . Ui::e($this->n->proveedor) . '.' : 'Al enviarla, OPAIN recibe el aviso y usted ya no la podrá editar.' ?></p></div>
            <form method="post" action="<?= $z ?>/solicitud/<?= $asigna ? 'asignar' : 'enviar' ?>"><?= Ui::csrf() ?><input type="hidden" name="id" value="<?= $id ?>"><button class="btn btn--main"><?= Ui::icono('enviar') ?><?= $asigna ? 'Asignar a ' . Ui::e($this->n->proveedor) : 'Enviar a revisión de OPAIN' ?></button></form>
          </div>
        <?php } else { ?>
          <p class="meta">No tiene secciones por enviar en este momento.</p>
        <?php } ?>
        <div class="acc-group">
          <?php foreach ($visibles as $k => $otra) { $mal = !empty($this->faltan[$k]) && in_array($k, $mias, true); ?>
            <details class="acc">
              <summary><?= Ui::e($otra['numero'] . '. ' . $otra['titulo']) ?><?= $mal ? '<span class="badge badge--plain badge--warn">Incompleta</span>' : '' ?></summary>
              <div>
                <?= Core_Model_Formato_Pintor::lectura($otra, $x->valores, $x->archivos) ?>
                <?php if (in_array($k, $this->editables, true)) { ?><p class="acc__edit"><a class="btn btn--ghost btn--sm" href="<?= Ui::e($url($k)) ?>"><?= Ui::icono('lapiz') ?>Editar esta sección</a></p><?php } ?>
              </div>
            </details>
          <?php } ?>
        </div>
        <?php if ($this->anterior) { ?><div class="wizard-bar wizard-bar--static"><div class="wizard-bar__start"><a class="btn btn--ghost" href="<?= Ui::e($url($this->anterior)) ?>"><?= Ui::icono('volver') ?>Anterior</a></div></div><?php } ?>
      </section>
    <?php } ?>
  </div>

  <aside class="wizard__aside" data-panel aria-label="Encargo">
    <details class="acc brief" open data-colapsa-movil>
      <summary><?= Ui::icono('mensaje') ?><?= $propuesta ? ($opain ? 'Qué propone el proveedor' : 'Qué se va a cambiar') : ($opain ? 'Encargo al proveedor' : 'Qué pidió OPAIN') ?></summary>
      <div class="brief__body">
        <p class="texto"><?= Ui::e($s->solicitud_encargo) ?></p>
        <dl class="facts">
          <div><dt>Código</dt><dd class="code"><?= Ui::e($s->solicitud_codigo) ?></dd></div>
          <?php if ($s->solicitud_ticket !== '') { ?><div><dt>Ticket</dt><dd><?= Ui::e($s->solicitud_ticket) ?></dd></div><?php } ?>
          <?php if ($s->solicitud_inicio) { ?><div><dt>Ejecución</dt><dd class="num"><?= Ui::fecha($s->solicitud_inicio) ?></dd></div><?php } ?>
        </dl>
      </div>
    </details>
  </aside>
</div>
