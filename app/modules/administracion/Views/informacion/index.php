<?php
/**
 * Correo y datos generales. Primero lo que usa la plataforma (envío de correos
 * y contacto); lo del sitio web va en secciones cerradas. Todos los campos
 * viajan siempre: informacionController::getData() guarda vacío el que falte.
 */
use Core_Model_Ui as Ui;

$x = $this->content;
$v = fn($c) => $this->e($x->$c ?? '');
$req = ' <span class="obligatorio" aria-hidden="true">*</span>';
$campo = function ($nombre, $etiqueta, $ancho, $tipo = 'text', $extra = '') use ($v) { ?>
  <div class="campo campo--<?= $ancho ?>"><label class="campo__etiqueta" for="<?= $nombre ?>"><?= $etiqueta ?></label><input class="control" type="<?= $tipo ?>" id="<?= $nombre ?>" name="<?= $nombre ?>" value="<?= $v($nombre) ?>" <?= $extra ?>></div>
<?php };
$area = function ($nombre, $etiqueta, $ancho, $filas, $clase = '') use ($v) { ?>
  <div class="campo campo--<?= $ancho ?>"><label class="campo__etiqueta" for="<?= $nombre ?>"><?= $etiqueta ?></label><textarea class="control <?= $clase ?>" id="<?= $nombre ?>" name="<?= $nombre ?>" rows="<?= $filas ?>"><?= $v($nombre) ?></textarea></div>
<?php };
$hayClave = !empty($x->info_pagina_password);
$favicon = (string) ($x->info_pagina_favicon ?? '');
$hayFavicon = $favicon !== '' && is_file(IMAGE_PATH . basename($favicon));

echo Ui::parcial('page-header', array(
	'titulo' => 'Correo y datos generales',
	'subtitulo' => 'La cuenta que envía los correos de la plataforma y los datos del sitio.',
));
?>
<form class="stack" enctype="multipart/form-data" method="post" action="<?= $this->e($this->routeform) ?>">
  <input type="hidden" name="csrf" id="csrf" value="<?= $this->e($this->csrf) ?>">
  <input type="hidden" name="csrf_section" id="csrf_section" value="<?= $this->e($this->csrf_section) ?>">
  <?php if (!empty($x->info_pagina_id)) { ?><input type="hidden" name="id" id="id" value="<?= Core_Model_IdCrypt::encrypt($x->info_pagina_id) ?>"><?php } ?>

  <section class="card form-card" id="configcorreo" aria-labelledby="t-correo">
    <div class="section-title"><h2 id="t-correo">Envío de correos</h2><p>Con esta cuenta salen las invitaciones y los avisos de las solicitudes.</p></div>
    <div class="campos">
      <?php
      $campo('info_pagina_host', 'Servidor (SMTP)' . $req, 8, 'text', 'required autocomplete="off" spellcheck="false"');
      $campo('info_pagina_port', 'Puerto' . $req, 4, 'number', 'required min="1" max="65535"');
      $campo('info_pagina_username', 'Usuario' . $req, 6, 'text', 'required autocomplete="off" spellcheck="false"');
      ?>
      <div class="campo campo--6">
        <label class="campo__etiqueta" for="info_pagina_password">Contraseña<?= $hayClave ? '' : $req ?></label>
        <div class="pass">
          <input class="control" type="password" id="info_pagina_password" name="info_pagina_password" autocomplete="new-password" <?= $hayClave ? 'aria-describedby="clave-ayuda"' : 'required' ?>>
          <button class="pass__ver" type="button" data-ver-clave="info_pagina_password" aria-label="Mostrar contraseña" aria-pressed="false"><?= Ui::icono('ojo') ?><?= Ui::icono('ojo-no') ?></button>
        </div>
        <?php if ($hayClave) { ?><span class="campo__ayuda" id="clave-ayuda">Ya hay una guardada. Déjelo vacío para conservarla.</span><?php } ?>
      </div>
      <?php
      $campo('info_pagina_nombre_remitente', 'Nombre del remitente' . $req, 4, 'text', 'required');
      $campo('info_pagina_correo_remitente', 'Correo del remitente' . $req, 4, 'text', 'required inputmode="email"');
      $campo('info_pagina_correo_oculto', 'Copia oculta', 4, 'text', 'inputmode="email"');
      ?>
    </div>
  </section>

  <section class="card form-card" id="contactenos" aria-labelledby="t-contacto">
    <div class="section-title"><h2 id="t-contacto">Datos de contacto</h2></div>
    <div class="campos">
      <?php
      $area('info_pagina_telefono', 'Teléfonos', 4, 2, 'control--short');
      $area('info_pagina_correos_contacto', 'Correos de contacto', 4, 2, 'control--short');
      $area('info_pagina_direccion_contacto', 'Dirección', 4, 2, 'control--short');
      $area('info_pagina_informacion_contacto', 'Texto de contacto', 6, 6, 'tinyeditor');
      $area('info_pagina_informacion_contacto_footer', 'Texto del pie de página', 6, 6, 'tinyeditor');
      ?>
    </div>
  </section>

  <div class="acc-group">
    <details class="acc" id="politicadatos">
      <summary>Política de manejo de datos</summary>
      <div class="campos">
        <?php
        $campo('info_pagina_titulo_legal', 'Título', 12);
        $area('info_pagina_descripcion_legal', 'Contenido', 12, 8, 'tinyeditor');
        ?>
      </div>
    </details>
    <details class="acc" id="redes">
      <summary>Redes sociales</summary>
      <div class="campos">
        <?php
        $campo('info_pagina_facebook', 'Facebook', 6, 'url', 'placeholder="https://"');
        $campo('info_pagina_instagram', 'Instagram', 6, 'url', 'placeholder="https://"');
        $campo('info_pagina_x', 'X', 6, 'url', 'placeholder="https://"');
        $campo('info_pagina_linkedin', 'LinkedIn', 6, 'text', 'inputmode="url" placeholder="https://"');
        $campo('info_pagina_youtube', 'YouTube', 6, 'url', 'placeholder="https://"');
        $campo('info_pagina_tiktok', 'TikTok', 6, 'text', 'inputmode="url" placeholder="https://"');
        $campo('info_pagina_pinterest', 'Pinterest', 6, 'url', 'placeholder="https://"');
        $campo('info_pagina_whatsapp', 'WhatsApp', 6, 'number', 'placeholder="573001234567"');
        ?>
      </div>
    </details>
    <details class="acc" id="seo">
      <summary>Ícono y buscadores</summary>
      <div class="campos">
        <?php
        $area('info_pagina_descripcion', 'Descripción para buscadores', 6, 4);
        $area('info_pagina_tags', 'Palabras clave', 6, 4);
        ?>
        <div class="campo campo--4" id="favicon">
          <label class="campo__etiqueta" for="info_pagina_favicon">Ícono del sitio (favicon)</label>
          <input class="control" type="file" id="info_pagina_favicon" name="info_pagina_favicon" accept=".ico,.png,.jpg,.jpeg,.gif" aria-describedby="favicon-ayuda">
          <span class="campo__ayuda" id="favicon-ayuda">32 × 32 px, en ICO o PNG.</span>
          <?php if ($favicon !== '') { ?>
            <div class="row" id="imagen_info_pagina_favicon">
              <?php if ($hayFavicon) { ?><img src="/images/<?= $this->mediaFile($favicon) ?>" width="32" height="32" alt="Ícono actual"><?php } else { ?><span class="meta">El ícono guardado ya no está en el servidor.</span><?php } ?>
              <button class="btn btn--ghost btn--danger btn--sm" type="button" onclick="eliminarImagen('info_pagina_favicon','<?= $this->e($this->route) ?>/deleteimage')"><?= Ui::icono('basura') ?>Quitar</button>
            </div>
          <?php } ?>
        </div>
        <?php foreach (array('robot' => array('robots.txt', 'text/plain,.txt'), 'sitemap' => array('sitemap.xml', 'text/xml,.xml')) as $k => list($archivo, $acepta)) { ?>
          <div class="campo campo--4">
            <label class="campo__etiqueta" for="info_pagina_<?= $k ?>"><?= $archivo ?></label>
            <input class="control" type="file" id="info_pagina_<?= $k ?>" name="info_pagina_<?= $k ?>" accept="<?= $acepta ?>">
            <?php if (is_file(PUBLIC_PATH . $archivo)) { ?><span class="campo__ayuda"><a href="/<?= $archivo ?>" target="_blank" rel="noopener">Ver el archivo actual</a></span><?php } ?>
          </div>
        <?php } ?>
      </div>
    </details>
    <details class="acc" id="scripts">
      <summary>Scripts del sitio</summary>
      <div class="campos">
        <div class="campo">
          <label class="campo__etiqueta" for="info_pagina_scripts">Código para el &lt;head&gt;</label>
          <textarea class="control control--code" id="info_pagina_scripts" name="info_pagina_scripts" rows="8" spellcheck="false" aria-describedby="scripts-ayuda"><?= $v('info_pagina_scripts') ?></textarea>
          <span class="campo__ayuda" id="scripts-ayuda">Se ejecuta en todas las páginas del sitio web. Pegue solo código de confianza.</span>
        </div>
      </div>
    </details>
  </div>

  <div class="sticky-actions form-actions form-actions--end">
    <a class="btn btn--ghost" href="/administracion/inicio">Cancelar</a>
    <button class="btn btn--main"><?= Ui::icono('guardar') ?>Guardar cambios</button>
  </div>
</form>
<script src="/components/ckeditor5/ckeditor.js"></script>
