<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <title><?= $this->eText($this->_titlepage) ?></title>
  <?php
  /*
    Datos generales del sitio (favicon). Los pone Page_mainController::init(),
    que ya los tiene cargados: antes el layout los volvia a pedir a la base de
    datos, asi que info_pagina se consultaba dos veces en cada pagina.
  */
  $infopage = $this->_data['infopage'];
  ?>
  <?php
  /*
    Modo claro / oscuro. Primero de todo y sin defer a proposito: escribe
    data-tema en el <html> antes del primer pintado, asi un visitante en modo
    oscuro no ve el destello blanco de la version clara. Si nunca eligio, no
    escribe nada y el modo lo decide el @media (prefers-color-scheme) que emite
    la paleta unas lineas mas abajo.
  */
  ?>
  <script src="/skins/tema.js?v=<?= filemtime(PUBLIC_PATH . 'skins/tema.js') ?>"></script>

  <?php
  /*
    Todos los <script> de aca abajo llevan defer, menos tema.js.

    defer significa: descargalo en paralelo, pero ejecutalo recien cuando el
    HTML termine de parsearse, y respetando el orden en que estan escritos. Es
    lo que hace falta aca: sin el, cada archivo frenaba el pintado de la pagina
    (eran ~370 KB de javascript antes del primer pixel), y como el orden se
    respeta, jquery sigue estando cargado cuando corre slick, y slick cuando
    corre main.js.

    Los scripts inline de las vistas se enganchan a DOMContentLoaded, que
    dispara DESPUES de los defer, asi que siguen encontrando todo cargado.

    tema.js es la excepcion y no lleva defer a proposito: tiene que escribir
    data-tema en el <html> antes del primer pintado o el modo oscuro entra con
    un destello blanco.
  */
  ?>

  <!-- Jquery -->
  <script defer src="/components/jquery/jquery-4.0.0.min.js"></script>

  <!-- Bootstrap CSS -->
  <link rel="stylesheet" href="/components/bootstrap/css/bootstrap.min.css">

  <?php // Escala de forma, espacio, tipografia y movimiento. Va antes que
        // cualquier otra hoja: la usan tanto el sitio como el administrador,
        // y todas escriben var(--space-4) sin saber quien la declaro. ?>
  <link rel="stylesheet" href="/skins/tokens.css?v=<?= filemtime(PUBLIC_PATH . 'skins/tokens.css') ?>">
  <?php // Transicion entre paginas. La regla @view-transition cubre la
        // navegacion normal; para la navegacion sin recarga la pide
        // navegacion.js. Ver /skins/transiciones.css. ?>
  <link rel="stylesheet" href="/skins/transiciones.css?v=<?= filemtime(PUBLIC_PATH . 'skins/transiciones.css') ?>">

  <!-- Global CSS -->
  <link rel="stylesheet" href="/skins/page/css/global.css?v=<?= filemtime(PUBLIC_PATH . 'skins/page/css/global.css') ?>">
  <link rel="stylesheet" href="/skins/page/css/disenios.css?v=<?= filemtime(PUBLIC_PATH . 'skins/page/css/disenios.css') ?>">
  <?php // Revelado de las secciones al entrar en pantalla. Nada se oculta hasta
        // que revelado.js escribe data-revelado en el <html>. ?>
  <link rel="stylesheet" href="/skins/page/css/revelado.css?v=<?= filemtime(PUBLIC_PATH . 'skins/page/css/revelado.css') ?>">

  <?php
  /*
    Paleta de colores cargada en /administracion/paleta.

    Va inline y despues de las hojas de estilo, no en un archivo aparte, por
    tres razones: pisa el :root que traen los CSS sin depender del orden de
    descarga, llega en el mismo documento (asi no hay un momento con los
    colores viejos antes de que baje otro archivo) y no hay ningun CSS
    generado que pueda quedar viejo o sin permisos de escritura al deployar.

    Son tres bloques y no uno: el :root del modo claro, el modo oscuro para
    quien tiene el sistema en oscuro, y el modo oscuro para quien lo eligio a
    mano con el boton del header (data-tema="oscuro" en el <html>). Las hojas de
    estilo no saben nada de eso: siguen escribiendo var(--color-fondo) y les
    llega el valor del modo activo.

    Los valores salen de Page_Model_Paleta_Registry, que solo emite lo que
    coincide con /^#([0-9a-f]{3}|[0-9a-f]{6})$/ y cae al color por defecto en
    cualquier otro caso: por eso se imprime con raw().
  */
  $paletaModel = new Page_Model_DbTable_Paleta();
  ?>
  <style><?= $this->raw($paletaModel->css()) ?></style>
  <?php if (NAVEGACION_SIN_RECARGA) { ?>
    <!-- Indicador de carga de la navegacion sin recarga -->
    <link rel="stylesheet" href="/skins/page/css/navegacion.css?v=<?= filemtime(PUBLIC_PATH . 'skins/page/css/navegacion.css') ?>">
  <?php } ?>

  <!-- FontAwesome -->
  <link rel="stylesheet" href="/components/Font-Awesome/css/all.min.css">

  <link rel="shortcut icon" href="/images/<?= $this->mediaFile($infopage->info_pagina_favicon) ?>">

  <link rel="stylesheet" type="text/css" href="/components/slick/slick.css" />
  <link rel="stylesheet" type="text/css" href="/components/slick/slick-theme.css"/>

  <script defer type="text/javascript" src="/components/slick/slick.min.js"></script>

  <?php // API de YouTube: la usa main.js (window.YT.Player) para los videos de
        // los diseños de contenido. Ya viene async, asi que no bloquea. ?>
  <script type="text/javascript" id="www-widgetapi-script"
    src="https://s.ytimg.com/yts/jsbin/www-widgetapi-vflS50iB-/www-widgetapi.js" async=""></script>


  <!-- Bootstrap Js -->
  <script defer src="/components/bootstrap/js/bootstrap.bundle.min.js"></script>

  <?php if (NAVEGACION_SIN_RECARGA) { ?>
    <!-- Navegacion sin recarga: htmx primero, porque navegacion.js se sale sin
         hacer nada si no lo encuentra ya cargado. -->
    <script defer src="/components/htmx/htmx.min.js"></script>
  <?php } ?>

  <!-- Main Js -->
  <script defer src="/skins/page/js/main.js?v=<?= filemtime(PUBLIC_PATH . 'skins/page/js/main.js') ?>"></script>
  <!-- Comportamiento de los diseños de contenido: contador, slider, carrusel -->
  <script defer src="/skins/page/js/disenios.js?v=<?= filemtime(PUBLIC_PATH . 'skins/page/js/disenios.js') ?>"></script>
  <!-- Revelado de las secciones al entrar en pantalla -->
  <script defer src="/skins/page/js/revelado.js?v=<?= filemtime(PUBLIC_PATH . 'skins/page/js/revelado.js') ?>"></script>
  <?php if (NAVEGACION_SIN_RECARGA) { ?>
    <!-- Re-arranque de componentes tras cada navegacion htmx -->
    <script defer src="/skins/page/js/navegacion.js?v=<?= filemtime(PUBLIC_PATH . 'skins/page/js/navegacion.js') ?>"></script>
  <?php } ?>
  <!-- Indicador deslizante del menu del header. No depende de NAVEGACION_SIN_RECARGA:
       el hover/foco funciona siempre, htmx:afterSettle solo se dispara si htmx esta. -->
  <script defer src="/skins/page/js/menu-indicador.js?v=<?= filemtime(PUBLIC_PATH . 'skins/page/js/menu-indicador.js') ?>"></script>

  <?php // eText y no e(): estos campos vienen del editor, asi que pueden traer
        // etiquetas y entidades, y en una meta el valor tiene que ser texto plano. ?>
  <meta name="description" content="<?= $this->eText($this->_data['meta_description']) ?>" />
  <meta name="keywords" content="<?= $this->eText($this->_data['meta_keywords']) ?>" />
  <?php // Scripts de terceros (analytics, pixel) que el administrador pega tal
        // cual en el panel: es HTML a proposito y por eso no se escapa. ?>
  <?= $this->raw($this->_data['scripts']) ?>
  <script src="https://www.google.com/recaptcha/api.js" async defer></script>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">

</head>

<?php
/*
  Navegacion sin recarga de pestaña. Comentario PHP y no HTML a proposito: con
  la constante en 0 no tiene sentido mandarle al visitante veinte lineas
  explicando unos atributos que no estan.

  hx-boost="true"  htmx intercepta los clics de todos los enlaces internos que
                   cuelgan de aca, sin tener que tocar ni un <a>. Los enlaces
                   externos, los mailto:/tel: y los que llevan target los deja
                   pasar solos; aun asi, los bloques que son puro enlace
                   externo (redes sociales del header, botones flotantes)
                   llevan hx-boost="false" explicito.
  hx-target        solo se reemplaza el <main>. El header y el footer no se
                   vuelven a pedir ni a repintar, que es medio punto de la
                   gracia: el menu no parpadea al cambiar de pagina.
  hx-swap          show:window:top deja la pagina nueva arriba, como haria una
                   recarga de verdad.
  hx-indicator     mientras se espera la respuesta, el <main> saliente se
                   atenua (ver navegacion.css).
*/
?>
<body<?= NAVEGACION_SIN_RECARGA ? ' hx-boost="true" hx-target="main.main-general" hx-swap="innerHTML show:window:top" hx-indicator="main.main-general"' : '' ?>>
  <?php // Parciales y vista ya renderizados: son HTML armado por el propio
        // framework, no datos sueltos. Cada uno escapa lo suyo por dentro. ?>
  <?= $this->raw($this->_data['header']) ?>
  <main class="main-general"><?= $this->raw($this->_content) ?></main>
  <?= $this->raw($this->_data['footer']) ?>
  <?= $this->raw($this->_data['adicionales']) ?>
  <?php include APP_PATH . 'layout/partials/cookies-consent.php'; ?>

</body>

</html>