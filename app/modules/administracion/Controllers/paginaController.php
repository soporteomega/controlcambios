<?php

/**
 * Controlador de Paginas que permite la creacion, edicion y eliminacion de las
 * Paginas del sitio publico.
 *
 * Una pagina es una URL (/page/about, /page/about/vision) mas su seccion de
 * contenido: el
 * pagina_id es el numero de seccion con el que se cargan los contenidos y los
 * banners desde sus propios administradores.
 */
class Administracion_paginaController extends Administracion_mainController
{
  public $botonpanel = 5;

  public $mainModel;

  protected $route;

  protected $pages;

  protected $namefilter;

  protected $_csrf_section = "administracion_pagina";

  protected $namepages;

  public function init()
  {
    $this->mainModel = new Administracion_Model_DbTable_Pagina();
    $this->namefilter = "parametersfilterpagina";
    $this->route = "/administracion/pagina";
    $this->namepages = "pages_pagina";
    $this->namepageactual = "page_actual_pagina";
    $this->_view->route = $this->route;
    if (Session::getInstance()->get($this->namepages)) {
      $this->pages = Session::getInstance()->get($this->namepages);
    } else {
      $this->pages = 20;
    }
    parent::init();
  }

  public function indexAction()
  {
    $title = "Administración de Páginas";
    $this->getLayout()->setTitle($title);
    $this->_view->titlesection = $title;
    $this->filters();
    $this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];
    $filters = (object) Session::getInstance()->get($this->namefilter);
    $this->_view->filters = $filters;
    list($filters, $filterParams) = $this->getFilter();
    $order = "orden ASC";
    $list = $this->mainModel->getList($filters, $order, $filterParams);
    $amount = $this->pages;
    $page = $this->_getSanitizedParam("page");
    if (!$page && Session::getInstance()->get($this->namepageactual)) {
      $page = Session::getInstance()->get($this->namepageactual);
      $start = ($page - 1) * $amount;
    } else if (!$page) {
      $start = 0;
      $page = 1;
      Session::getInstance()->set($this->namepageactual, $page);
    } else {
      Session::getInstance()->set($this->namepageactual, $page);
      $start = ($page - 1) * $amount;
    }
    $this->_view->register_number = count($list);
    $this->_view->pages = $this->pages;
    $this->_view->totalpages = ceil(count($list) / $amount);
    $this->_view->page = $page;
    $this->_view->lists = $this->mainModel->getListPages($filters, $order, $start, $amount, $filterParams);
    $this->_view->csrf_section = $this->_csrf_section;
    $this->_view->list_pagina_padre = $this->getPaginapadre();
  }

  public function manageAction()
  {
    $this->_view->route = $this->route;
    $this->_csrf_section = "manage_pagina";
    $this->_csrf->generateCode($this->_csrf_section);
    $this->_view->csrf_section = $this->_csrf_section;
    $this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];
    $this->_view->list_pagina_banner_tipo = $this->getPaginabannertipo();

    $id = $this->_getDecryptedIdParam("id");
    $content = $id > 0 ? $this->mainModel->getById($id) : false;
    if ($content && $content->pagina_id) {
      $this->_view->content = $content;
      $this->_view->routeform = $this->route . "/update";
      $title = "Actualizar Página";
    } else {
      $this->_view->routeform = $this->route . "/insert";
      $title = "Crear Página";
    }
    $this->getLayout()->setTitle($title);
    $this->_view->titlesection = $title;

    // Una pagina no puede colgar de si misma: eso la sacaria del arbol.
    $this->_view->list_padres = $this->mainModel->posiblesPadres($id);
  }

  public function insertAction()
  {
    $this->setLayout('blanco');
    if ($this->_isValidCsrf()) {
      $data = $this->getData();
      if ($this->_esValida($data, 0)) {
        $id = $this->mainModel->insert($data);
        $this->mainModel->changeOrder($id, $id);
        $data['pagina_id'] = $id;
        $this->registrarLog($data, 'CREAR PAGINA');
      }
    }
    header('Location: ' . $this->route);
  }

  public function updateAction()
  {
    $this->setLayout('blanco');
    if ($this->_isValidCsrf()) {
      $id = $this->_getDecryptedIdParam("id");
      $content = $this->mainModel->getById($id);
      if ($content && $content->pagina_id) {
        $data = $this->getData();
        if ($this->_esValida($data, $id)) {
          if ($id == Page_Model_DbTable_Pagina::HOME_ID) {
            $data['pagina_slug'] = '';
          }
          $this->mainModel->update($data, $id);
          $data['pagina_id'] = $id;
          $this->registrarLog($data, 'EDITAR PAGINA');
        }
      }
    }
    header('Location: ' . $this->route);
  }

  /**
   * Borra la pagina y todo lo que colgaba de su URL: sus paginas hijas y el
   * contenido y los banners de sus secciones. Dejarlos seria dejar registros
   * inalcanzables ocupando numeros de seccion.
   */
  public function deleteAction()
  {
    $this->setLayout('blanco');
    if ($this->_isValidCsrf($this->_csrf_section)) {
      $id = $this->_getDecryptedIdParam("id");
      $content = $id > 0 && $id != Page_Model_DbTable_Pagina::HOME_ID ? $this->mainModel->getById($id) : false;
      if ($content && $content->pagina_id) {
        foreach ($this->mainModel->getList("pagina_padre = ?", "", array($id)) as $hija) {
          $this->borrarSeccion($hija->pagina_id);
          $this->mainModel->deleteRegister($hija->pagina_id);
        }
        $this->borrarSeccion($id);
        $this->mainModel->deleteRegister($id);
        $this->registrarLog((array) $content, 'BORRAR PAGINA');
      }
    }
    header('Location: ' . $this->route);
  }

  private function borrarSeccion($seccion)
  {
    Db_Connection::getInstance()->execute("DELETE FROM contenido WHERE contenido_seccion = ?", array($seccion));
    Db_Connection::getInstance()->execute("DELETE FROM publicidad WHERE publicidad_seccion = ?", array($seccion));
  }

  private function registrarLog($data, $tipo)
  {
    $data['log_log'] = print_r($data, true);
    $data['log_tipo'] = $tipo;
    $logModel = new Administracion_Model_DbTable_Log();
    $logModel->insert($data);
  }

  private function getData()
  {
    $data = array();
    $data['pagina_padre'] = (int) $this->_getSanitizedParam("pagina_padre");
    $data['pagina_titulo'] = $this->_getSanitizedParam("pagina_titulo");
    $data['pagina_descripcion'] = $this->_getSanitizedParam("pagina_descripcion");
    $data['pagina_banner_tipo'] = (int) $this->_getSanitizedParam("pagina_banner_tipo");
    $data['pagina_menu'] = $this->_getSanitizedParam("pagina_menu") ? 1 : 0;
    $data['pagina_estado'] = $this->_getSanitizedParam("pagina_estado") ? 1 : 0;

    $slug = $this->_getSanitizedParam("pagina_slug");
    $data['pagina_slug'] = $this->_slug($slug !== '' ? $slug : $data['pagina_titulo']);
    return $data;
  }

  /**
   * Convierte un texto en un slug de URL: minusculas, sin acentos y con
   * guiones. El texto llega con las tildes como entidades, por eso se decodifica
   * primero.
   *
   * Las tildes se cambian con una tabla y no con iconv //TRANSLIT: esa
   * conversion depende de la libreria del sistema y en macOS devuelve "T'ecnicos",
   * que termina como "t-ecnicos".
   */
  private function _slug($valor)
  {
    static $acentos = array(
    'á' => 'a',
    'à' => 'a',
    'ä' => 'a',
    'â' => 'a',
    'ã' => 'a',
    'å' => 'a',
    'é' => 'e',
    'è' => 'e',
    'ë' => 'e',
    'ê' => 'e',
    'í' => 'i',
    'ì' => 'i',
    'ï' => 'i',
    'î' => 'i',
    'ó' => 'o',
    'ò' => 'o',
    'ö' => 'o',
    'ô' => 'o',
    'õ' => 'o',
    'ú' => 'u',
    'ù' => 'u',
    'ü' => 'u',
    'û' => 'u',
    'ñ' => 'n',
    'ç' => 'c',
    );

    $valor = html_entity_decode((string) $valor, ENT_QUOTES, 'UTF-8');
    $valor = strtr(mb_strtolower($valor, 'UTF-8'), $acentos);
    $valor = preg_replace('/[^a-z0-9]+/', '-', $valor);
    return trim($valor, '-');
  }

  /**
   * Guarda el motivo del rechazo en el mensaje del panel y devuelve false, para
   * que el formulario no se pierda en silencio.
   */
  private function _esValida($data, $id)
  {
    $slug = $data['pagina_slug'];

    $error = '';
    if ($data['pagina_titulo'] === '' || $slug === '') {
      $error = 'La página necesita un título.';
    } else if ($id == Page_Model_DbTable_Pagina::HOME_ID) {
      // El home no se valida por direccion: la suya es la raiz del sitio.
    } else if ($data['pagina_padre'] == 0 && class_exists('Page_' . $slug . 'Controller')) {
      // Un controlador con ese nombre se despacha antes que la tabla, asi que la
      // pagina quedaria creada pero nunca se veria.
      $error = 'Ya existe una página programada en "/page/' . $slug . '". Usá otra dirección.';
    } else if ($data['pagina_padre'] != 0 && !$this->_esPadreValido($data['pagina_padre'], $id)) {
      // El select ya solo ofrece raices validas, pero el valor llega en la
      // request y hay que comprobarlo aca.
      $error = 'La página de la que quiere depender no es válida.';
    }

    if ($error === '' && $this->mainModel->slugOcupado($slug, $data['pagina_padre'], $id)) {
      $error = 'Ya existe una página con la dirección "' . $slug . '" en ese nivel.';
    }

    if ($error !== '') {
      Session::getInstance()->set('admin_flash_error', $error);
      return false;
    }
    return true;
  }

  private function _esPadreValido($padre, $id)
  {
    foreach ($this->mainModel->posiblesPadres($id) as $posible) {
      if ($posible->pagina_id == $padre) {
        return true;
      }
    }
    return false;
  }

  private function getPaginabannertipo()
  {
    $array = array();
    $array['0'] = 'Sin Banner';
    $array['1'] = 'Banner Principal';
    $array['2'] = 'Banner Interno';
    return $array;
  }

  /**
   * Paginas raiz indexadas por id: el listado las necesita para mostrar de cual
   * cuelga cada hija y para armar su direccion completa.
   */
  private function getPaginapadre()
  {
    $array = array();
    foreach ($this->mainModel->raices() as $raiz) {
      $array[$raiz->pagina_id] = $raiz;
    }
    return $array;
  }

  protected function getFilter()
  {
    $filtros = " 1 = 1 ";
    $params = array();
    if (Session::getInstance()->get($this->namefilter) != "") {
      $filters = (object) Session::getInstance()->get($this->namefilter);
      if ($filters->pagina_titulo != '') {
        $filtros = $filtros . " AND pagina_titulo LIKE ?";
        $params[] = '%' . $filters->pagina_titulo . '%';
      }
    }
    return array($filtros, $params);
  }

  protected function filters()
  {
    if ($this->getRequest()->isPost() == true) {
      Session::getInstance()->set($this->namepageactual, 1);
      $parramsfilter = array();
      $parramsfilter['pagina_titulo'] = $this->_getSanitizedParam("pagina_titulo");
      Session::getInstance()->set($this->namefilter, $parramsfilter);
    }
    if ($this->_getSanitizedParam("cleanfilter") == 1) {
      Session::getInstance()->set($this->namefilter, '');
      Session::getInstance()->set($this->namepageactual, 1);
    }
  }
}
