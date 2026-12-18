<?php

/**
 * Controlador de la paleta de colores del sitio publico.
 *
 * Es un formulario de una sola pantalla, sin listado ni paginacion: la paleta
 * es una sola y siempre existe, porque lo que no esta guardado cae al valor por
 * defecto de Page_Model_Paleta_Registry.
 *
 * Guardar no toca ningun CSS: los colores se emiten como variables en el <head>
 * del sitio (ver app/layout/page/page.php) y las hojas de estilo ya estan
 * escritas contra esas variables.
 */
class Administracion_paletaController extends Administracion_mainController
{
  public $botonpanel = 6;

  public $mainModel;

  protected $route;

  protected $_csrf_section = "administracion_paleta";

  public function init()
  {
    $this->mainModel = new Administracion_Model_DbTable_Paleta();
    $this->route = "/administracion/paleta";
    $this->_view->route = $this->route;
    parent::init();

    // El item del menu solo se le muestra al nivel 1 (botoneralateral.php).
    // Esconder el enlace no alcanza: sin esto, cualquier usuario logueado que
    // escriba la direccion repinta el sitio entero.
    if (Session::getInstance()->get('kt_login_level') != '1') {
      header('Location: /administracion/panel');
      exit;
    }
  }

  public function indexAction()
  {
    $title = "Paleta de Colores";
    $this->getLayout()->setTitle($title);
    $this->_view->titlesection = $title;

    $this->_csrf_section = "manage_paleta";
    $this->_csrf->generateCode($this->_csrf_section);
    $this->_view->csrf_section = $this->_csrf_section;
    $this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];

    $this->_view->routeform = $this->route . "/update";
    $this->_view->grupos = Page_Model_Paleta_Registry::porGrupo();
    $this->_view->modos = Page_Model_Paleta_Registry::modos();
    // modo => (clave => color). La vista dibuja un juego de campos por modo.
    $this->_view->valores = $this->mainModel->valores();
  }

  /**
   * Guarda la paleta, o la restaura a los valores de fabrica si se apreto ese
   * boton. Las dos cosas viven en la misma accion a proposito: `update` esta en
   * la lista de acciones que vacian el cache del sitio publico
   * (Administracion_mainController::_invalidarCacheSiEscribe), y sin ese vaciado
   * el visitante seguiria viendo los colores viejos.
   */
  public function updateAction()
  {
    $this->setLayout('blanco');

    if ($this->_isValidCsrf()) {
      if ($this->_getSanitizedParam("accion") === "restaurar") {
        $this->mainModel->restaurar();
        $this->registrarLog(array('paleta' => 'restaurada'), 'RESTAURAR PALETA');
      } else {
        $valores = $this->getData();
        $this->mainModel->guardar($valores);
        $this->registrarLog($valores, 'ACTUALIZAR PALETA');
      }
    }

    header('Location: ' . $this->route);
  }

  /**
   * Los colores del formulario, los dos modos: modo => (clave => color).
   *
   * Se leen crudos y no con _getSanitizedParam: ese normalizador codifica
   * acentos y quita etiquetas, cosas que no aplican a un "#4f46e5" y que solo
   * podrian romperlo. La defensa aca es el formato: el modelo descarta todo lo
   * que no sea un hexadecimal (Page_Model_Paleta_Registry::esValido).
   */
  private function getData()
  {
    $porModo = array();

    foreach (array_keys(Page_Model_Paleta_Registry::modos()) as $modo) {
      foreach (array_keys(Page_Model_Paleta_Registry::todos()) as $clave) {
        $campo = Page_Model_Paleta_Registry::campo($clave, $modo);
        $porModo[$modo][$clave] = $this->_getRawParam($campo, '');
      }
    }

    return $porModo;
  }

  private function registrarLog($data, $tipo)
  {
    $data['log_log'] = print_r($data, true);
    $data['log_tipo'] = $tipo;
    $logModel = new Administracion_Model_DbTable_Log();
    $logModel->insert($data);
  }
}
