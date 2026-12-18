<?php
/*
  Las redes sociales viven solo en el footer ahora (ver footer.php); el header
  se queda con el menu y los dos botones de la derecha.

  Para marcar la opcion activa: el header no se vuelve a pedir al navegar sin
  recarga (page.php solo reemplaza <main>), asi que esta clase "active" es
  nada mas el estado inicial — /skins/page/js/menu-indicador.js la recalcula
  en cada navegacion htmx comparando contra location.pathname.
*/
$rutaActual = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$rutaActual = rtrim($rutaActual, '/');
if ($rutaActual === '') {
  $rutaActual = '/';
}
$esActiva = function ($url) use ($rutaActual) {
  $url = rtrim($url, '/');
  if ($url === '') {
    $url = '/';
  }
  return $url === $rutaActual;
};
?>

<?php // Sin bg-white: el fondo del header sale de la paleta (--header-fondo en
      // global.css). La clase de Bootstrap ganaba por especificidad y dejaba el
      // header afuera de lo que se administra. Sin shadow-sm: el header se
      // separa del contenido con su borde inferior (DESIGN.md, 5.1). ?>
<nav class="navbar navbar-expand-lg fixed-top global-navbar">
  <div class="container">
    <a class="navbar-brand" href="/">
      <img class="navbar-logo"
        src="/skins/page/images/logo-omega.png?v=<?= filemtime(PUBLIC_PATH . 'skins/page/images/logo-omega.png') ?>"
        alt="Sitio Web">
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#globalNavbar"
      aria-controls="globalNavbar" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="globalNavbar">
      <?php // Las paginas programadas a mano van fijas; detras se agregan las
      // que se crean desde el administrador. ?>
      <ul class="navbar-nav mx-auto mb-2 mb-lg-0 nav-menu" data-nav-menu>
        <span class="nav-menu-indicador" data-nav-indicador aria-hidden="true"></span>
        <?php foreach ($this->menu as $pagina) { ?>
          <?php if ($pagina->hijos) { ?>
            <?php
            $hijoActivo = false;
            foreach ($pagina->hijos as $hijo) {
              if ($esActiva($hijo->url)) {
                $hijoActivo = true;
                break;
              }
            }
            $activa = $hijoActivo || $esActiva($pagina->url);
            ?>
            <li class="nav-item dropdown">
              <a class="nav-link dropdown-toggle<?= $activa ? ' active' : '' ?>" href="#" role="button"
                data-bs-toggle="dropdown" hx-boost="false"<?= $activa ? ' aria-current="page"' : '' ?>>
                <?= $this->e($pagina->pagina_titulo) ?>
              </a>
              <ul class="dropdown-menu">
                <li><a class="dropdown-item<?= $esActiva($pagina->url) ? ' active' : '' ?>"
                    href="<?= $this->href($pagina->url) ?>"><?= $this->e($pagina->pagina_titulo) ?></a></li>
                <?php foreach ($pagina->hijos as $hijo) { ?>
                  <li><a class="dropdown-item<?= $esActiva($hijo->url) ? ' active' : '' ?>"
                      href="<?= $this->href($hijo->url) ?>"><?= $this->e($hijo->pagina_titulo) ?></a>
                  </li>
                <?php } ?>
              </ul>
            </li>
          <?php } else if (!empty($pagina->ancla)) { ?>
            <?php /*
             Ancla a una seccion. Sin htmx a proposito: la navegacion sin
             recarga reemplaza el <main> y se lleva la pagina al tope, asi que
             el salto no llegaria a ningun lado.

             Y sin clase "active" calculada en PHP: un ancla no se compara
             contra location.pathname. De marcarla se ocupa el scroll-spy de
             menu-indicador.js, que la reconoce por el "#" del href y sabe cual
             seccion se esta viendo.
           */ ?>
            <li class="nav-item">
              <a class="nav-link" href="<?= $this->href($pagina->url) ?>"
                hx-boost="false"><?= $this->e($pagina->pagina_titulo) ?></a>
            </li>
          <?php } else { ?>
            <li class="nav-item">
              <a class="nav-link<?= $esActiva($pagina->url) ? ' active' : '' ?>"
                href="<?= $this->href($pagina->url) ?>"<?= $esActiva($pagina->url) ? ' aria-current="page"' : '' ?>><?= $this->e($pagina->pagina_titulo) ?></a>
            </li>
          <?php } ?>
        <?php } ?>
        <?php /*
          Ya no hay opciones fijas para /page/servicios y /page/contacto: el
          sitio es de una sola pagina y "Servicios" y "Contáctenos" son
          secciones del home marcadas como ancla en el administrador de
          contenidos (ver MENU_MODO en bootstrap.php). Las dos paginas siguen
          existiendo y respondiendo en su direccion; solo no estan en el menu.
        */ ?>
      </ul>

      <!-- A la derecha: el cambio de tema y el CTA de contacto, en ese orden.
           El CTA va ultimo porque es la accion; el boton de tema es un
           control y se queda al lado, sin competir (DESIGN.md, 5.1). -->
      <div class="header-derecha d-flex align-items-center gap-2">
        <?php
        /*
          Modo claro / oscuro. El texto y el icono los pone /skins/tema.js segun
          el modo que se este viendo: el markup arranca con los dos iconos y el
          CSS muestra el que corresponde, asi no hay un instante con el icono
          equivocado si el script tarda.

          Sin href ni formulario: no navega a ningun lado, solo escribe la
          eleccion en localStorage.
        */
        ?>
        <button type="button" class="boton-tema" data-boton-tema aria-pressed="false"
          aria-label="Cambiar a modo oscuro" title="Cambiar a modo oscuro">
          <i class="fas fa-moon icono-tema icono-tema-oscuro"></i>
          <i class="fas fa-sun icono-tema icono-tema-claro"></i>
        </button>

        <?php // A la seccion de contacto del home, con el formulario (diseño
              // 17). Sin htmx por lo mismo que las anclas del menu: el cambio
              // sin recarga lleva la pagina al tope y el salto se pierde. ?>
        <a class="btn-header-cta" href="/#contacto" hx-boost="false">Cotizar proyecto</a>
      </div>
    </div>
  </div>
</nav>