<?php
use Core_Model_Ui as Ui;

$u = $this->_data['usuario'];
$puede = fn(...$p) => Core_Model_Permisos::puedeAlguno($p);
$actual = $this->_data['menu'];
$verSolicitudes = $puede('solicitud.ver', 'solicitud.ver_todas', 'solicitud.completar');
$grupos = array(
  'Trabajo' => array_values(array_filter(array(
    array('/page/inicio', 'inicio', 'Inicio', $actual === 'inicio'),
    $verSolicitudes ? array('/page/solicitud', 'lista', 'Solicitudes', $actual === 'solicitudes') : null,
  ))),
  'Gestión' => $puede('usuarios.administrar') ? array(array('/page/equipo', 'equipo', 'Mi equipo', $actual === 'equipo')) : array(),
);
$aviso = Session::getInstance()->get('app_aviso');
Session::getInstance()->set('app_aviso', null);
$sinLeer = (new Core_Model_DbTable_Notificacion())->sinLeer($u->user_id);
$salir = '<form method="post" action="/page/acceso/salir">' . Ui::csrf() . '<button class="nav__item" type="submit" title="Salir">' . Ui::icono('salir') . '<span>Salir</span></button></form>';
?>
<!doctype html>
<html lang="es">
<head>
  <?= Ui::parcial('head', array('titulo' => $this->getTitle(), 'csrf' => $this->_data['csrf'])) ?>
</head>
<body>
  <a class="saltar" href="#principal">Saltar al contenido</a>
  <div class="app">
    <?= Ui::parcial('sidebar', array('inicio' => '/page/inicio', 'grupos' => $grupos, 'nombre' => $u->user_names, 'empresa' => $u->empresa_nombre, 'salir' => $salir)) ?>
    <div class="app__main">
      <?php
      $zona = '/page';
      $buscar = $verSolicitudes;
      $nombre = $u->user_names;
      $empresa = $u->empresa_nombre;
      $menuUsuario = '<a href="/page/inicio/avisos">' . Ui::icono('campana') . 'Avisos</a>' . $salir;
      include APP_PATH . 'layout/partials/ui/topbar.php';
      ?>
      <main class="content" id="principal" tabindex="-1">
        <?php if ($aviso) {
          // Éxito: toast (README §5). Sin JS se queda como aviso en línea.
          $html = Ui::aviso($aviso['texto'], $aviso['tipo'], $aviso['tipo'] === 'ok' ? 'check' : 'alerta');
          echo $aviso['tipo'] === 'ok' ? '<div data-flash="' . Ui::e($aviso['texto']) . '" data-tipo="ok">' . $html . '</div>' : $html;
        } ?>
        <?= $this->raw($this->_content) ?>
      </main>
    </div>
  </div>
</body>
</html>
