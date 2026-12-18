<?php
use Core_Model_Ui as Ui;

$d = $this->d;
$er = $this->errores;
$err = fn($k) => '<p class="campo__error" id="e_' . $k . '"' . (isset($er[$k]) ? '' : ' hidden') . '>' . $this->e($er[$k] ?? '') . '</p>';
$inv = fn($k) => 'aria-describedby="e_' . $k . '"' . (isset($er[$k]) ? ' aria-invalid="true"' : '');
$req = ' <span class="obligatorio" aria-hidden="true">*</span>';

echo Ui::parcial('page-header', array(
	'titulo' => 'Nueva solicitud',
	'subtitulo' => 'Elija a la empresa que hará el cambio. Cualquier persona de su equipo la podrá tomar.',
	'migas' => array(array('Solicitudes', $this->zona . '/solicitud'), array('Nueva solicitud', null)),
));
?>
<?php if (isset($er['general'])) { echo Ui::aviso($er['general'], 'error', 'alerta'); } ?>
<div class="grid">
  <section class="card col-8">
    <form class="form-card" method="post" action="<?= Ui::e($this->zona) ?>/solicitud/nueva">
      <?= Ui::csrf() ?>
      <section aria-labelledby="t-encargo">
        <div class="section-title"><h2 id="t-encargo">El encargo</h2><p>Lo que el proveedor ve al recibir la solicitud.</p></div>
        <div class="campos">
          <div class="campo"><label class="campo__etiqueta" for="titulo">Título<?= $req ?></label><input class="control" id="titulo" name="titulo" required maxlength="255" placeholder="Ej.: Cambio de enlace de respaldo" value="<?= $this->e($d['titulo']) ?>" <?= $inv('titulo') ?>><?= $err('titulo') ?></div>
          <div class="campo"><label class="campo__etiqueta" for="encargo">Qué se necesita<?= $req ?></label><textarea class="control" id="encargo" name="encargo" required maxlength="5000" <?= $inv('encargo') ?>><?= $this->e($d['encargo']) ?></textarea><p class="campo__ayuda">No hace parte del formato oficial.</p><?= $err('encargo') ?></div>
        </div>
      </section>
      <section aria-labelledby="t-quien">
        <div class="section-title"><h2 id="t-quien">Quién y con qué formato</h2></div>
        <div class="campos">
          <div class="campo campo--6"><label class="campo__etiqueta" for="empresa">Empresa proveedora<?= $req ?></label>
            <select class="control" id="empresa" name="empresa" data-selector="Elija una empresa" required <?= $inv('empresa') ?>><option value="">Elija una empresa</option><?php foreach ($this->empresas as $e) { ?><option value="<?= Core_Model_IdCrypt::encrypt($e->empresa_id) ?>" <?= $d['empresa'] == $e->empresa_id ? 'selected' : '' ?>><?= $this->e($e->empresa_nombre . ($e->empresa_nit ? ' · ' . $e->empresa_nit : '')) ?></option><?php } ?></select><?= $err('empresa') ?></div>
          <div class="campo campo--6"><label class="campo__etiqueta" for="version">Formato<?= $req ?></label><select class="control" id="version" name="version" required <?= $inv('version') ?>><?php foreach ($this->formatos as $x) { ?><option value="<?= Core_Model_IdCrypt::encrypt($x->version_id) ?>" <?= $d['version'] == $x->version_id ? 'selected' : '' ?>><?= $this->e("{$x->formato_nombre} ({$x->formato_codigo} v{$x->version_numero})") ?></option><?php } ?></select><?= $err('version') ?></div>
          <div class="campo campo--6"><label class="campo__etiqueta" for="ticket">Ticket de la mesa de ayuda</label><input class="control" id="ticket" name="ticket" maxlength="60" placeholder="Opcional" value="<?= $this->e($d['ticket']) ?>"></div>
        </div>
      </section>
      <div class="form-actions form-actions--end">
        <a class="btn btn--ghost" href="<?= Ui::e($this->zona) ?>/inicio">Cancelar</a>
        <button class="btn btn--main">Crear y continuar</button>
      </div>
    </form>
  </section>
  <aside class="col-4" data-panel aria-label="Qué pasa después">
    <section class="card" aria-labelledby="t-luego">
      <div class="card__head"><h2 id="t-luego">Qué pasa después</h2></div>
      <ol class="feed">
        <li><div class="feed__item"><span class="feed__icon"><?= Ui::icono('lapiz', 'icono--16') ?></span><span class="feed__body"><span class="feed__title">Usted completa la parte de OPAIN</span><span class="feed__text feed__text--wrap">Se abre el formulario en el primer paso.</span></span></div></li>
        <li><div class="feed__item"><span class="feed__icon"><?= Ui::icono('enviar', 'icono--16') ?></span><span class="feed__body"><span class="feed__title">La asigna al proveedor</span><span class="feed__text feed__text--wrap">La empresa recibe un aviso y la diligencia.</span></span></div></li>
        <li><div class="feed__item"><span class="feed__icon"><?= Ui::icono('comite', 'icono--16') ?></span><span class="feed__body"><span class="feed__title">Revisión y comité</span><span class="feed__text feed__text--wrap">OPAIN la revisa y el comité decide.</span></span></div></li>
      </ol>
    </section>
  </aside>
</div>
