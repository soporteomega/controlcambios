<?php
/**
 * Shell de /administracion con el sistema visual de la app (README §8): mismo
 * sidebar, topbar y componentes que /page. Las diferencias entre roles son de
 * navegación y permisos, no de estilo. Lo incluye panel.php.
 */
use Core_Model_Ui as Ui;

$u = Core_Model_Sesion::usuario();
$ruta = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$grupos = array();
foreach (include APP_PATH . 'modules/administracion/Views/partials/menu.php' as $etiqueta => $items) {
  foreach ($items as list($id, $url, $icono, $texto, $visible)) {
    if ($visible) {
      $grupos[$etiqueta][] = array($url, $icono, $texto, $ruta === $url || str_starts_with($ruta, $url . '/'));
    }
  }
}
$aviso = Session::getInstance()->get('app_aviso');
Session::getInstance()->set('app_aviso', null);
$flashOk = Session::getInstance()->get('admin_flash_ok');
$flashError = Session::getInstance()->get('admin_flash_error');
Session::getInstance()->set('admin_flash_ok', '');
Session::getInstance()->set('admin_flash_error', '');
$sinLeer = (new Core_Model_DbTable_Notificacion())->sinLeer($u->user_id);
$salir = '<a class="nav__item" href="/administracion/loginuser/logout" title="Salir">' . Ui::icono('salir') . '<span>Salir</span></a>';
$menuUsuario = '<a href="/administracion/inicio/avisos">' . Ui::icono('campana') . 'Avisos</a>';
if (Core_Model_Permisos::puede('sitio.administrar')) {
  $tokenCache = (new Core_Model_Csrf('administracion_cache'))->generateCode('administracion_cache');
  $menuUsuario .= '<form method="post" action="/administracion/cache/vaciar"><input type="hidden" name="csrf" value="' . Ui::e($tokenCache) . '"><input type="hidden" name="csrf_section" value="administracion_cache"><button type="submit">' . Ui::icono('refrescar') . 'Vaciar caché del sitio</button></form>';
}
$menuUsuario .= '<a href="/administracion/loginuser/logout">' . Ui::icono('salir') . 'Salir</a>';
?>
<!doctype html>
<html lang="es">
<head>
  <?php
  // Módulos heredados (ver panel.php): Bootstrap y plugins en la capa "vendor".
  $vendor = empty($panelHeredado) ? array() : array(
    'components/bootstrap/css/bootstrap.min.css', 'components/bootstrap-toggle/bootstrap5-toggle.min.css',
    'components/bootstrap-datepicker/css/bootstrap-datepicker3.standalone.min.css', 'components/bootstrap-fileinput/css/fileinput.css',
    'components/Font-Awesome/css/all.min.css', 'components/bootstrap-colorpicker/dist/css/bootstrap-colorpicker.min.css',
  );
  echo Ui::parcial('head', array('titulo' => $this->getTitle() ?: 'Administración', 'csrf' => $this->_data['csrf'] ?? '', 'vendor' => $vendor, 'hojas' => $vendor ? array('pages/heredado') : (!empty($panelScripts) ? array('pages/editor') : array())));
  if (!empty($panelScripts)) { ?>
  <?php // jQuery arriba: las vistas heredadas imprimen sus plugins antes del final del body. ?>
  <script src="/components/jquery/jquery-4.0.0.min.js"></script>
  <script>
    // jQuery 4 quitó estas funciones; bootstrap-datepicker 1.9 todavía las usa.
    jQuery.isArray = Array.isArray;
    jQuery.isFunction = function (o) { return typeof o === "function" && typeof o.nodeType !== "number"; };
    jQuery.isNumeric = function (o) { return (typeof o === "number" || typeof o === "string") && !isNaN(o - parseFloat(o)); };
    jQuery.trim = function (s) { return s == null ? "" : String(s).trim(); };
  </script>
  <script src="/components/bootstrap/js/bootstrap.bundle.min.js"></script>
  <?php } ?>
</head>
<body>
  <a class="saltar" href="#principal">Saltar al contenido</a>
  <div class="app">
    <?= Ui::parcial('sidebar', array('inicio' => '/administracion/inicio', 'grupos' => $grupos, 'nombre' => $u->user_names, 'empresa' => $u->empresa_nombre, 'salir' => $salir)) ?>
    <div class="app__main">
      <?php
      $zona = '/administracion';
      $buscar = Core_Model_Permisos::puedeAlguno(array('solicitud.ver', 'solicitud.ver_todas'));
      $nombre = $u->user_names;
      $empresa = $u->empresa_nombre;
      include APP_PATH . 'layout/partials/ui/topbar.php';
      ?>
      <main class="content<?= empty($panelHeredado) ? '' : ' heredado' ?>" id="principal" tabindex="-1">
        <?php if ($flashError) { echo Ui::aviso($flashError, 'error', 'alerta'); } ?>
        <?php if ($flashOk) { echo '<div data-flash="' . Ui::e($flashOk) . '" data-tipo="ok">' . Ui::aviso($flashOk, 'ok', 'check') . '</div>'; } ?>
        <?php if ($aviso) {
          // Éxito: toast (README §5). Sin JS se queda como aviso en línea.
          $html = Ui::aviso($aviso['texto'], $aviso['tipo'], $aviso['tipo'] === 'ok' ? 'check' : 'alerta');
          echo $aviso['tipo'] === 'ok' ? '<div data-flash="' . Ui::e($aviso['texto']) . '" data-tipo="ok">' . $html . '</div>' : $html;
        } ?>
        <?= $this->raw($this->_content) ?>
      </main>
    </div>
  </div>
  <?php if (!empty($panelScripts)) {
    // Clave por registro para las preferencias del editor (ver skins/administracion/js/main.js).
    $rutaEditor = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $idEditor = isset($_GET['id']) ? Core_Model_IdCrypt::decrypt($_GET['id']) : null; ?>
    <script>
      window.PROYECTO_EDITOR = <?= $this->js(DEFAULT_TITLE) ?>;
      window.REGISTRO_EDITOR = <?= $this->js(substr(hash_hmac('sha256', $rutaEditor . '|' . (string) $idEditor, SECRET_KEY), 0, 16)) ?>;
    </script>
    <script src="/skins/administracion/js/form-validator.js"></script>
    <script src="/skins/administracion/js/main.js?v=<?= filemtime(PUBLIC_PATH . 'skins/administracion/js/main.js') ?>"></script>
  <?php } ?>
  <?php include APP_PATH . 'layout/partials/cookies-consent.php'; ?>
</body>
</html>
