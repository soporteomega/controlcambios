<?php
/*
  Pie del sitio. Todo lo que muestra sale del administrador:

    marca       el logo y "Informacion Contacto Footer" (Informacion de la
                pagina), un texto corto sobre la empresa
    redes       las de Informacion de la pagina; una vacia no se pinta
    navegacion  las mismas opciones del menu del header (Page_Model_Menu), asi
                que un ancla nueva aparece en los dos lugares
    enlaces     la tabla `enlaces` del administrador. La columna solo aparece
                si hay alguno cargado
    contacto    telefono, WhatsApp, correo y direccion de Informacion de la
                pagina, los mismos que acompañan al formulario de contacto

  Ya no es fixed-bottom. Fijo ocupaba 130-210px de cada pantalla para repetir
  dos telefonos; un pie va al final de la pagina, donde lo busca quien llego
  hasta abajo.
*/
$info = $this->infopage;

$redes = array(
  array('info_pagina_facebook', 'fa-facebook-f', 'Facebook'),
  array('info_pagina_instagram', 'fa-instagram', 'Instagram'),
  array('info_pagina_linkedin', 'fa-linkedin-in', 'LinkedIn'),
  array('info_pagina_x', 'fa-x-twitter', 'X'),
  array('info_pagina_youtube', 'fa-youtube', 'YouTube'),
  array('info_pagina_tiktok', 'fa-tiktok', 'TikTok'),
  array('info_pagina_pinterest', 'fa-pinterest-p', 'Pinterest'),
);

$telefono = preg_replace('/[^0-9+]+/', '', (string) $info->info_pagina_telefono);
$whatsapp = preg_replace('/[^0-9]+/', '', (string) $info->info_pagina_whatsapp);

// El campo admite varios correos (es tambien a donde llegan los mensajes del
// formulario): el pie muestra el primero.
$correos = preg_split('/[\s,;]+/', trim((string) $info->info_pagina_correos_contacto));
$correo = filter_var($correos[0] ?? '', FILTER_VALIDATE_EMAIL) ? $correos[0] : '';

$enlaces = is_array($this->enlaces) ? $this->enlaces : array();
$menuPie = is_array($this->menu) ? $this->menu : array();

// Anchos de columna: sin enlaces cargados, navegacion y contacto se reparten
// ese lugar en vez de dejar un hueco.
$hayEnlaces = count($enlaces) > 0;
?>

<?php // hx-boost="false": el pie enlaza anclas del home, que con la navegacion
      // sin recarga perderian el salto, y sitios externos. ?>
<footer class="auth-footer sitio-pie" hx-boost="false">
  <div class="container">
    <div class="row g-5 pie-cuerpo">

      <div class="col-12 col-lg-<?= $hayEnlaces ? '4' : '5' ?> pie-marca">
        <a href="/" class="pie-logo">
          <img src="/skins/page/images/logo-omega.png?v=<?= filemtime(PUBLIC_PATH . 'skins/page/images/logo-omega.png') ?>"
            alt="Inicio" width="217" height="73" loading="lazy">
        </a>

        <?php if (trim(strip_tags((string) $info->info_pagina_informacion_contacto_footer)) !== '') { ?>
          <div class="pie-descripcion"><?= $this->richText($info->info_pagina_informacion_contacto_footer) ?></div>
        <?php } ?>

        <ul class="pie-redes">
          <?php foreach ($redes as $red) { ?>
            <?php $url = $this->href($info->{$red[0]} ?? ''); ?>
            <?php if ($url) { ?>
              <li>
                <a href="<?= $url ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= $this->e($red[2]) ?>">
                  <i class="fab <?= $red[1] ?>" aria-hidden="true"></i>
                </a>
              </li>
            <?php } ?>
          <?php } ?>
        </ul>
      </div>

      <?php if ($menuPie) { ?>
        <nav class="col-6 col-lg-<?= $hayEnlaces ? '2' : '3' ?> pie-columna" aria-labelledby="pie-titulo-navegacion">
          <h2 class="pie-titulo" id="pie-titulo-navegacion">Navegación</h2>
          <ul class="pie-lista">
            <?php foreach ($menuPie as $opcion) { ?>
              <li><a href="<?= $this->href($opcion->url) ?>"><?= $this->e($opcion->pagina_titulo) ?></a></li>
            <?php } ?>
          </ul>
        </nav>
      <?php } ?>

      <?php if ($hayEnlaces) { ?>
        <div class="col-6 col-lg-2 pie-columna">
          <h2 class="pie-titulo">Enlaces</h2>
          <ul class="pie-lista">
            <?php foreach ($enlaces as $enlace) { ?>
              <?php $url = $this->href($enlace->enlaces_link); ?>
              <?php if ($url) { ?>
                <li><a href="<?= $url ?>"><?= $this->e($enlace->enlaces_titulo) ?></a></li>
              <?php } ?>
            <?php } ?>
          </ul>
        </div>
      <?php } ?>

      <div class="col-12 col-sm-6 col-lg-4 pie-columna">
        <h2 class="pie-titulo">Contacto</h2>
        <ul class="pie-lista pie-contacto">
          <?php if ($telefono) { ?>
            <li>
              <i class="fas fa-phone" aria-hidden="true"></i>
              <a href="tel:<?= $this->e($telefono) ?>"><?= $this->e($info->info_pagina_telefono) ?></a>
            </li>
          <?php } ?>
          <?php if ($whatsapp) { ?>
            <li>
              <i class="fab fa-whatsapp" aria-hidden="true"></i>
              <a href="https://api.whatsapp.com/send?phone=<?= $this->e($whatsapp) ?>" target="_blank"
                rel="noopener noreferrer"><?= $this->e($info->info_pagina_whatsapp) ?></a>
            </li>
          <?php } ?>
          <?php if ($correo) { ?>
            <li>
              <i class="fas fa-envelope" aria-hidden="true"></i>
              <a href="mailto:<?= $this->e($correo) ?>"><?= $this->e($correo) ?></a>
            </li>
          <?php } ?>
          <?php if (trim((string) $info->info_pagina_direccion_contacto) !== '') { ?>
            <li>
              <i class="fas fa-location-dot" aria-hidden="true"></i>
              <span><?= $this->e($info->info_pagina_direccion_contacto) ?></span>
            </li>
          <?php } ?>
        </ul>
      </div>

    </div>

    <div class="pie-base">
      <p>&copy; <?= date('Y') ?> Todos los derechos reservados.</p>
      <p>Diseñado por
        <a href="https://omegasolucionesweb.com" target="_blank" rel="noopener noreferrer">Omega Soluciones Web</a>
      </p>
    </div>
  </div>
</footer>
