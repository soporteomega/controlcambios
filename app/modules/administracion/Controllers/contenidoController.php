<?php

/**
 * Controlador de Contenido que permite la  creacion, edicion  y eliminacion de los Contenidos del Sistema
 */
class Administracion_contenidoController extends Administracion_mainController
{
  public $botonpanel = 3;
  /**
   * $mainModel  instancia del modelo de  base de datos Contenidos
   * @var modeloContenidos
   */
  public $mainModel;

  /**
   * $route  url del controlador base
   * @var string
   */
  protected $route;

  /**
   * $pages cantidad de registros a mostrar por pagina]
   * @var integer
   */
  protected $pages;

  /**
   * $namefilter nombre de la variable a la fual se le van a guardar los filtros
   * @var string
   */
  protected $namefilter;

  /**
   * $_csrf_section  nombre de la variable general csrf  que se va a almacenar en la session
   * @var string
   */
  protected $_csrf_section = "administracion_contenido";

  /**
   * $namepages nombre de la pvariable en la cual se va a guardar  el numero de seccion en la paginacion del controlador
   * @var string
   */
  protected $namepages;



  /**
   * Inicializa las variables principales del controlador contenido .
   *
   * @return void.
   */
  public function init()
  {
    $this->mainModel = new Administracion_Model_DbTable_Contenido();
    $this->namefilter = "parametersfiltercontenido";
    $this->route = "/administracion/contenido";
    $this->namepages = "pages_contenido";
    $this->namepageactual = "page_actual_contenido";
    $this->_view->route = $this->route;
    if (Session::getInstance()->get($this->namepages)) {
      $this->pages = Session::getInstance()->get($this->namepages);
    } else {
      $this->pages = 20;
    }
    parent::init();
  }


  /**
   * Recibe la informacion y  muestra un listado de  Contenidos con sus respectivos filtros.
   *
   * @return void.
   */
  public function indexAction()
  {
    $title = "Administración de Contenidos";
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
    $lists = $this->mainModel->getListPages($filters, $order, $start, $amount, $filterParams);
    $this->_view->lists = $lists;
    // Cuantos hijos cuelgan de cada fila: con eso el listado decide si ofrecer
    // el borrado con contenido, que solo tiene sentido cuando hay algo adentro.
    $ids = array();
    foreach ($lists as $content) {
      $ids[] = $content->contenido_id;
    }
    $this->_view->hijos = $this->mainModel->contarHijos($ids);
    $this->_view->csrf_section = $this->_csrf_section;
    $this->_view->list_contenido_seccion = $this->getContenidoseccion();
    $padre = $this->_getDecryptedIdParam("padre");
    $this->_view->padre = $padre > 0 ? $this->encryptId($padre) : '';
    $this->_view->list_contenido_tipo = $this->getContenidotipo($padre);
  }

  /**
   * Genera la Informacion necesaria para editar o crear un  Contenido  y muestra su formulario
   *
   * @return void.
   */
  public function manageAction()
  {
    $this->_view->route = $this->route;
    $this->_csrf_section = "manage_contenido";
    $this->_csrf->generateCode($this->_csrf_section);
    $this->_view->csrf_section = $this->_csrf_section;
    $this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];
    $this->_view->list_contenido_seccion = $this->getContenidoseccion();
    $this->_view->list_contenido_fondo_imagen_tipo = $this->getContenidofondoimagentipo();
    $this->_view->list_contenido_columna_espacios = $this->getContenidocolumnaespacios();
    $this->_view->list_contenido_columna_alineacion = $this->getContenidocolumnaalineacion();
    $this->_view->list_contenido_enlace_abrir = $this->getContenidoenlaceabrir();
    $this->_view->list_contenido_disenio = Page_Model_Disenio_Registry::todos();
    // Los sliders tienen su propia lista de disenios: se guardan en la misma
    // columna que los de contenido pero no se mezclan (ver _getData()).
    $this->_view->list_contenido_disenio_slider = Page_Model_Slider_Registry::todos();
    $padre = $this->_getDecryptedIdParam("padre");
    $id = $this->_getDecryptedIdParam("id");
    if ($id > 0) {
      $content = $this->mainModel->getById($id);
      if ($content->contenido_id) {
        $this->_view->content = $content;
        $this->_view->routeform = $this->route . "/update";
        $title = "Actualizar Contenido";
        $this->getLayout()->setTitle($title);
        $this->_view->titlesection = $title;
        $padre = $content->contenido_padre;
      } else {
        $this->_view->routeform = $this->route . "/insert";
        $title = "Crear Contenido";
        $this->getLayout()->setTitle($title);
        $this->_view->titlesection = $title;
      }
    } else {
      $this->_view->routeform = $this->route . "/insert";
      $title = "Crear Contenido";
      $this->getLayout()->setTitle($title);
      $this->_view->titlesection = $title;
    }
    $contentpadre = $this->mainModel->getById($padre);
    // Tipo que se le impone al hijo segun el tipo del padre. Los casos 15 a 18
    // que habia aca mapeaban a tipos 16-19 que ni getContenidotipo() ofrece ni
    // ningun template renderiza: eran restos de un sitio anterior.
    if ($contentpadre->contenido_tipo == 1) {
      $this->_view->tipo = 4;
    } else if ($contentpadre->contenido_tipo == 2) {
      $this->_view->mostrartipos = 1;
    } else if ($contentpadre->contenido_tipo == 8) {
      $this->_view->tipo = 10;
    } else if ($contentpadre->contenido_tipo == 7) {
      $this->_view->tipo = 9;
    }
    if ($contentpadre->contenido_seccion) {
      $this->_view->seccion = $contentpadre->contenido_seccion;
    }
    $this->_view->padre = $padre > 0 ? $this->encryptId($padre) : '';
    $this->_view->contentpadre = $contentpadre;
    $this->_view->list_contenido_tipo = $this->getContenidotipo($padre);
  }

  /**
   * Inserta la informacion de un Contenido  y redirecciona al listado de Contenidos.
   *
   * @return void.
   */
  public function insertAction()
  {
    $this->setLayout('blanco');
    $csrf = $this->_getSanitizedParam("csrf");
    if ($this->_isValidCsrf()) {
      $data = $this->getData();
      $uploadImage = new Core_Model_Upload_Image();
      $uploadDocument = new Core_Model_Upload_Document();

      // Se comprueba con _hayArchivo() en vez de leer $_FILES a ciegas: si el
      // POST supera post_max_size PHP entrega $_FILES vacio y el acceso directo
      // al indice tiraba un warning.
      if ($this->_hayArchivo('contenido_imagen')) {
        $data['contenido_imagen'] = $uploadImage->upload("contenido_imagen");
      }
      if ($this->_hayArchivo('contenido_imagen_responsive')) {
        $data['contenido_imagen_responsive'] = $uploadImage->upload("contenido_imagen_responsive");
      }
      if ($this->_hayArchivo('contenido_archivo')) {
        $data['contenido_archivo'] = $uploadDocument->upload("contenido_archivo");
      }
      if ($this->_hayArchivo('contenido_fondo_imagen')) {
        $data['contenido_fondo_imagen'] = $uploadImage->upload("contenido_fondo_imagen");
      }

      $id = $this->mainModel->insert($data);
      $this->mainModel->changeOrder($id, $id);
      $data['contenido_id'] = $id;
      $data['log_log'] = print_r($data, true);
      $data['log_tipo'] = 'CREAR CONTENIDO';
      $logModel = new Administracion_Model_DbTable_Log();
      $logModel->insert($data);
    }
    $rutaadicional = "";
    $padre = $this->_getDecryptedIdParam("contenido_padre");
    if ($padre > 0) {
      $rutaadicional = "?padre=" . $this->encryptId($padre);
    }
    header('Location: ' . $this->route . $rutaadicional);
  }

  /**
   * Recibe un identificador  y Actualiza la informacion de un Contenido  y redirecciona al listado de Contenidos.
   *
   * @return void.
   */
  public function updateAction()
  {
    $this->setLayout('blanco');
    $csrf = $this->_getSanitizedParam("csrf");
    if ($this->_isValidCsrf()) {
      $id = $this->_getDecryptedIdParam("id");
      $content = $this->mainModel->getById($id);
      if ($content->contenido_id) {
        // Con el id: el ancla se comprueba contra el resto de la tabla y este
        // registro no puede chocar consigo mismo.
        $data = $this->getData($id);
        $uploadImage = new Core_Model_Upload_Image();
        if ($this->_hayArchivo('contenido_imagen')) {
          if ($content->contenido_imagen) {
            $uploadImage->delete($content->contenido_imagen);
          }
          $data['contenido_imagen'] = $uploadImage->upload("contenido_imagen");
        } else {
          $data['contenido_imagen'] = $content->contenido_imagen;
        }
        if ($this->_hayArchivo('contenido_imagen_responsive')) {
          if ($content->contenido_imagen_responsive) {
            $uploadImage->delete($content->contenido_imagen_responsive);
          }
          $data['contenido_imagen_responsive'] = $uploadImage->upload("contenido_imagen_responsive");
        } else {
          $data['contenido_imagen_responsive'] = $content->contenido_imagen_responsive;
        }
        $uploadDocument = new Core_Model_Upload_Document();
        if ($this->_hayArchivo('contenido_archivo')) {
          if ($content->contenido_archivo) {
            $uploadDocument->delete($content->contenido_archivo);
          }
          $data['contenido_archivo'] = $uploadDocument->upload("contenido_archivo");
        } else {
          $data['contenido_archivo'] = $content->contenido_archivo;
        }
        if ($this->_hayArchivo('contenido_fondo_imagen')) {
          if ($content->contenido_fondo_imagen) {
            $uploadImage->delete($content->contenido_fondo_imagen);
          }
          $data['contenido_fondo_imagen'] = $uploadImage->upload("contenido_fondo_imagen");
        } else {
          $data['contenido_fondo_imagen'] = $content->contenido_fondo_imagen;
        }
        $this->mainModel->update($data, $id);
      }
      $data['contenido_id'] = $id;
      $data['log_log'] = print_r($data, true);
      $data['log_tipo'] = 'EDITAR CONTENIDO';
      $logModel = new Administracion_Model_DbTable_Log();
      $logModel->insert($data);
    }
    $rutaadicional = "";
    $padre = $this->_getDecryptedIdParam("contenido_padre");
    if ($padre > 0) {
      $rutaadicional = "?padre=" . $this->encryptId($padre);
    }
    header('Location: ' . $this->route . $rutaadicional);
  }

  /**
   * Recibe un identificador  y elimina un Contenido  y redirecciona al listado de Contenidos.
   *
   * Con "hijos=1" se borra tambien todo lo que cuelga de el. Borrar solo el
   * padre deja a los hijos apuntando a un contenido que ya no existe: no se
   * ven en ningun lado y no hay como volver a alcanzarlos desde el panel.
   *
   * @return void.
   */
  public function deleteAction()
  {
    $this->setLayout('blanco');
    $csrf = $this->_getSanitizedParam("csrf");
    if ($this->_isValidCsrf($this->_csrf_section)) {
      $id = $this->_getDecryptedIdParam("id");
      if (isset($id) && $id > 0) {
        $content = $this->mainModel->getById($id);
        // getById() devuelve false cuando el id no existe, y isset(false) es
        // verdadero: sin esta comprobacion se seguia de largo sobre un booleano.
        if ($content && isset($content->contenido_id)) {
          $registros = array($content);
          if ($this->_getSanitizedParam("hijos") == '1') {
            // La descendencia viene de la hoja hacia la raiz, asi que si el
            // borrado se corta a la mitad nunca queda un hijo huerfano: lo que
            // sobrevive sigue colgando de un padre que existe.
            $registros = array_merge($this->mainModel->descendientes($id), $registros);
          }
          $logModel = new Administracion_Model_DbTable_Log();
          foreach ($registros as $registro) {
            $this->_borrarContenido($registro);
            $data = (array) $registro;
            $data['log_log'] = print_r($data, true);
            $data['log_tipo'] = 'BORRAR CONTENIDO';
            $logModel->insert($data);
          }
        }
      }
    }
    $rutaadicional = "";
    $padre = $this->_getDecryptedIdParam("padre");
    if ($padre > 0) {
      $rutaadicional = "?padre=" . $this->encryptId($padre);
    }
    header('Location: ' . $this->route . $rutaadicional);
  }

  /**
   * Borra un contenido y los archivos que tenia subidos.
   *
   * @param object $content fila de contenido
   * @return void
   */
  private function _borrarContenido($content)
  {
    $uploadImage = new Core_Model_Upload_Image();
    if (isset($content->contenido_imagen) && $content->contenido_imagen != '') {
      $uploadImage->delete($content->contenido_imagen);
    }
    if (isset($content->contenido_imagen_responsive) && $content->contenido_imagen_responsive != '') {
      $uploadImage->delete($content->contenido_imagen_responsive);
    }
    $uploadDocument = new Core_Model_Upload_Document();
    if (isset($content->contenido_archivo) && $content->contenido_archivo != '') {
      $uploadDocument->delete($content->contenido_archivo);
    }
    if (isset($content->contenido_fondo_imagen) && $content->contenido_fondo_imagen != '') {
      $uploadImage->delete($content->contenido_fondo_imagen);
    }
    $this->mainModel->deleteRegister($content->contenido_id);
  }

  /**
   * ¿Llego un archivo en este campo del formulario?
   *
   * $_FILES puede no traer el indice: si el POST supera post_max_size PHP
   * entrega $_FILES vacio sin avisar, y leer el indice a ciegas disparaba un
   * warning en medio del guardado.
   */
  private function _hayArchivo($campo)
  {
    return isset($_FILES[$campo])
      && isset($_FILES[$campo]['name'])
      && $_FILES[$campo]['name'] !== ''
      && $_FILES[$campo]['error'] === UPLOAD_ERR_OK;
  }

  /**
   * Recibe la informacion del formulario y la retorna en forma de array para la edicion y creacion de Contenido.
   *
   * @return array con toda la informacion recibida del formulario.
   */
  private function getData($id = 0)
  {
    $data = array();
    if ($this->_getSanitizedParam("contenido_seccion") == '') {
      $data['contenido_seccion'] = '0';
    } else {
      $data['contenido_seccion'] = $this->_getSanitizedParam("contenido_seccion");
    }
    if ($this->_getSanitizedParam("contenido_tipo") == '') {
      $data['contenido_tipo'] = '0';
    } else {
      $data['contenido_tipo'] = $this->_getSanitizedParam("contenido_tipo");
    }
    $data['contenido_padre'] = $this->_getDecryptedIdParam("contenido_padre");
    $data['contenido_columna'] = $this->_getSanitizedParam("contenido_columna");
    if ($this->_getSanitizedParam("contenido_columna_espacios") == '') {
      $data['contenido_columna_espacios'] = '0';
    } else {
      $data['contenido_columna_espacios'] = $this->_getSanitizedParam("contenido_columna_espacios");
    }
    if ($this->_getSanitizedParam("contenido_columna_alineacion") == '') {
      $data['contenido_columna_alineacion'] = '0';
    } else {
      $data['contenido_columna_alineacion'] = $this->_getSanitizedParam("contenido_columna_alineacion");
    }
    // El disenio se guarda siempre en contenido_disenio, pero el formulario
    // tiene dos grupos de radios: el de los contenidos y el de los sliders. Van
    // en campos distintos —contenido_disenio y contenido_disenio_slider— y aca
    // se elige cual leer segun el tipo. No pueden compartir el name: el
    // navegador admite un solo marcado por grupo y el ultimo checked del
    // documento le gana al anterior, asi que elegir el disenio del slider
    // quedaria a merced del orden del HTML.
    //
    // En los dos casos el valor se valida contra su registro: si llega un id
    // que no existe, el de contenido guarda 0 —y el front no pinta nada en vez
    // de incluir un template inexistente— y el de slider cae en su disenio por
    // defecto, porque un slider sin disenio valido no tendria con que pintarse.
    if ($data['contenido_tipo'] == 8) {
      $disenio = $this->_getSanitizedParam("contenido_disenio_slider");
      $data['contenido_disenio'] = (string) Page_Model_Slider_Registry::normalizar($disenio);
    } else {
      $disenio = $this->_getSanitizedParam("contenido_disenio");
      $data['contenido_disenio'] = Page_Model_Disenio_Registry::existe($disenio)
        ? (string) (int) $disenio
        : '0';
    }
    if ($this->_getSanitizedParam("contenido_borde") == '') {
      $data['contenido_borde'] = '0';
    } else {
      $data['contenido_borde'] = $this->_getSanitizedParam("contenido_borde");
    }
    if ($this->_getSanitizedParam("contenido_estado") == '') {
      $data['contenido_estado'] = '0';
    } else {
      $data['contenido_estado'] = $this->_getSanitizedParam("contenido_estado");
    }
    /*
      Opcion del menu del header.

      Solo se guarda encendida en un contenedor de nivel raiz de tipo 2 o 3:
      son los unicos que se pintan dentro de un <section id="..."> (ver
      Views/template/contenedor.php), y sin ese id el ancla no tiene destino.
      En cualquier otro caso se guarda apagada, asi un contenido que cambia de
      tipo o de padre no deja una opcion de menu apuntando a la nada.

      El titulo corto se guarda igual aunque el check este apagado: quien lo
      vuelve a encender recupera el texto que ya habia escrito.
    */
    $esSeccion = $data['contenido_padre'] == 0
      && ($data['contenido_tipo'] == 2 || $data['contenido_tipo'] == 3);
    $data['contenido_menu'] = ($esSeccion && $this->_getSanitizedParam("contenido_menu")) ? '1' : '0';
    // 60 es el largo de la columna: recortar aca y no dejar que MySQL lo haga
    // en silencio (o falle, segun el modo estricto del servidor).
    $data['contenido_menu_titulo'] = mb_substr(
      trim((string) $this->_getSanitizedParam("contenido_menu_titulo")),
      0,
      60,
      'UTF-8'
    );
    $data['contenido_ancla'] = $esSeccion
      ? $this->_anclaLibre($this->_getSanitizedParam("contenido_ancla"), $id)
      : '';
    $data['contenido_fecha'] = $this->_getSanitizedParam("contenido_fecha");
    // Se quitaron contenido_caja, contenido_top, contenido_bottom,
    // contenido_left, contenido_right y contenido_icono: no existen en el
    // formulario ni en la lista de columnas del modelo, asi que se leian
    // siempre vacios y no llegaban a la consulta.
    $data['contenido_titulo'] = $this->_getSanitizedParamHtml("contenido_titulo");
    $data['contenido_subtitulo'] = $this->_getSanitizedParamHtml("contenido_subtitulo");
    if ($this->_getSanitizedParam("contenido_titulo_ver") == '') {
      $data['contenido_titulo_ver'] = '0';
    } else {
      $data['contenido_titulo_ver'] = $this->_getSanitizedParam("contenido_titulo_ver");
    }
    $data['contenido_imagen'] = "";
    $data['contenido_imagen_responsive'] = "";
    $data['contenido_fondo_imagen'] = "";
    if ($this->_getSanitizedParam("contenido_fondo_imagen_tipo") == '') {
      $data['contenido_fondo_imagen_tipo'] = '0';
    } else {
      $data['contenido_fondo_imagen_tipo'] = $this->_getSanitizedParam("contenido_fondo_imagen_tipo");
    }

    if ($this->_getSanitizedParam("contenido_enlace_abrir") == '') {
      $data['contenido_enlace_abrir'] = '0';
    } else {
      $data['contenido_enlace_abrir'] = $this->_getSanitizedParam("contenido_enlace_abrir");
    }
    // El color termina interpolado dentro de una hoja de estilos en los
    // templates de disenio. _getSanitizedParam filtra HTML y SQL pero no CSS,
    // asi que un valor como "rojo;} body{display:none" cerraria la regla e
    // inyectaria CSS. Se valida el formato al guardar; el template ademas
    // vuelve a validarlo al pintar, para cubrir lo que ya este en base.
    $data['contenido_fondo_color'] = $this->_validarColor(
      $this->_getSanitizedParam("contenido_fondo_color")
    );
    $data['contenido_introduccion'] = $this->_getSanitizedParamHtml("contenido_introduccion");
    $data['contenido_descripcion'] = $this->_getSanitizedParamHtml("contenido_descripcion");
    $data['contenido_enlace'] = $this->_validarEnlace(
      $this->_getSanitizedParam("contenido_enlace")
    );
    $data['contenido_vermas'] = $this->_getSanitizedParam("contenido_vermas");
    return $data;
  }

  /**
   * Normaliza el ancla que escribio el editor y se asegura de que no este
   * tomada.
   *
   * El ancla termina siendo el id de un <section> y el destino de un enlace,
   * asi que solo puede tener lo que sobrevive intacto a una URL: minusculas,
   * numeros y guiones. "Nuestro Equipo" se guarda como "nuestro-equipo".
   *
   * Dos cosas que no se dejan pasar:
   *
   * - La forma "seccion-<numero>" esta reservada. Es lo que emite el sitio
   *   cuando el contenido no tiene ancla propia (ver seccion.php), asi que
   *   escribirla a mano es la manera de chocar con OTRO contenedor sin que
   *   ninguna comprobacion contra la tabla lo note: el otro no la tiene
   *   guardada, la hereda de su id.
   * - Un ancla ya usada. Dos <section> con el mismo id hacen que el enlace
   *   lleve siempre al primero, y mirando la pantalla no hay forma de darse
   *   cuenta.
   *
   * En los dos casos se le suma un sufijo numerico en vez de rechazar el
   * guardado âlo demas del formulario ya esta cargado y perderlo es peorâ y se
   * avisa con el flash del panel, que es lo que hace que el editor se entere
   * de que quedo guardado algo distinto de lo que escribio.
   */
  private function _anclaLibre($valor, $excluirId = 0)
  {
    $ancla = $this->_slugAncla($valor);
    if ($ancla === '') {
      return '';
    }

    $original = $ancla;
    $sufijo = 1;
    while ($this->_anclaReservada($ancla, $excluirId) || $this->mainModel->anclaOcupada($ancla, $excluirId)) {
      $sufijo++;
      $ancla = mb_substr($original, 0, 57, 'UTF-8') . '-' . $sufijo;
    }

    if ($ancla !== $original) {
      Session::getInstance()->set(
        'admin_flash_error',
        'El ancla «' . $original . '» ya estaba en uso: se guardó como «' . $ancla . '».'
      );
    }

    return $ancla;
  }

  /**
   * "seccion-<numero>" es la que el sitio le da sola a un contenedor sin ancla
   * propia. Solo puede quedarse con ella el contenedor de ese numero.
   */
  private function _anclaReservada($ancla, $excluirId)
  {
    if (!preg_match('/^seccion-(\d+)$/', $ancla, $partes)) {
      return false;
    }
    return (int) $partes[1] !== (int) $excluirId;
  }

  /**
   * Pasa un texto a la forma que admite un ancla.
   *
   * Las tildes se convierten a su letra sin acento en vez de descartarse:
   * "Diseño" tiene que dar "diseno" y no "dise-o".
   */
  private function _slugAncla($valor)
  {
    $valor = trim(html_entity_decode((string) $valor, ENT_QUOTES, 'UTF-8'));
    // El editor puede escribirla con el # que ve en el formulario.
    $valor = ltrim($valor, '#');
    if ($valor === '') {
      return '';
    }

    $acentos = array(
      'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
      'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
      'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
      'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
      'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
      'ñ' => 'n', 'ç' => 'c',
    );
    $valor = mb_strtolower($valor, 'UTF-8');
    $valor = strtr($valor, $acentos);
    $valor = preg_replace('/[^a-z0-9]+/', '-', $valor);
    $valor = trim($valor, '-');

    return mb_substr($valor, 0, 60, 'UTF-8');
  }

  /**
   * Acepta el valor solo si es un color CSS. Cualquier otra cosa se guarda
   * vacia, que es como se comportan los templates cuando no hay color.
   *
   * Admite hex (#abc, #aabbcc, #aabbccdd), rgb/rgba/hsl/hsla y los nombres de
   * color de CSS.
   */
  private function _validarColor($valor)
  {
    $valor = trim(html_entity_decode((string) $valor, ENT_QUOTES, 'UTF-8'));

    if ($valor === '') {
      return '';
    }
    if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $valor)) {
      return $valor;
    }
    if (preg_match('/^(rgb|rgba|hsl|hsla)\(\s*[0-9a-z.,%\/\s+-]+\s*\)$/i', $valor)) {
      return $valor;
    }
    if (preg_match('/^[a-z]{3,20}$/i', $valor)) {
      return $valor;
    }

    return '';
  }

  /**
   * Rechaza los esquemas ejecutables en los enlaces que carga el editor.
   * Rutas relativas, http(s), mailto y tel pasan sin cambios.
   */
  private function _validarEnlace($valor)
  {
    $valor = trim(html_entity_decode((string) $valor, ENT_QUOTES, 'UTF-8'));

    if ($valor === '') {
      return '';
    }

    // Se quitan espacios y caracteres de control antes de mirar el esquema:
    // "java\tscript:" lo ejecutan varios navegadores.
    $normalizada = preg_replace('/[\x00-\x20]+/', '', $valor);
    if (preg_match('/^(javascript|data|vbscript|file):/i', $normalizada)) {
      return '';
    }

    return $valor;
  }

  /**
   * Genera los valores del campo Seccion.
   *
   * Cada pagina es una seccion: el contenido de /page/about vive con
   * contenido_seccion = el pagina_id de about. Las de abajo son las paginas
   * programadas a mano (no viven en la tabla `paginas`); para agregarle
   * contenido a una nueva, sumarla aca con el mismo numero que usa su
   * controlador al llamar a bannerInternas()/getContentseccion().
   *
   * @return array cadena con los valores del campo Seccion.
   */
  private function getContenidoseccion()
  {
    $array = array();
    $array['2'] = 'Contáctenos';
    $array['3'] = 'Servicios';

    $paginaModel = new Administracion_Model_DbTable_Pagina();
    foreach ($paginaModel->opciones() as $id => $titulo) {
      $array[$id] = $titulo;
    }
    return $array;
  }


  /**
   * Genera los valores del campo Tipo.
   *
   * @return array cadena con los valores del campo Tipo.
   */
  private function getContenidotipo($idpadre = 0)
  {
    $padre = $this->mainModel->getById($idpadre);
    $array = array();
    // getById() devuelve false, o un objeto. La condicion original era
    // "$padre == 0", que compara un objeto contra un entero: funcionaba de
    // casualidad y en PHP 8 el resultado de esa comparacion cambio.
    if (!$padre || !isset($padre->contenido_id)) {
      $array['3'] = 'Contenido Simple';
      $array['1'] = 'Banner';
      $array['2'] = 'Contenedor';
    } else if ($padre->contenido_tipo == 1) {
      $array['4'] = 'Banner';
    } else if ($padre->contenido_tipo == 2) {
      $array['5'] = 'Contenido';
      $array['6'] = 'Carrousel';
      $array['7'] = 'Acordion';
      $array['8'] = 'Slider';
    } else if ($padre->contenido_tipo == 8) {
      $array['10'] = 'itemSlider';
    }
    return $array;
  }


  /**
   * Genera los valores del campo Tipo de Fondo.
   *
   * @return array cadena con los valores del campo Tipo de Fondo.
   */
  private function getContenidofondoimagentipo()
  {
    $array = array();
    $array['1'] = 'Fondo Estatico';
    $array['2'] = 'Fondo Dinamico';
    return $array;
  }

  /**
   * Genera los valores del campo Tipo de Fondo.
   *
   * @return array cadena con los valores del campo Tipo de Fondo.
   */
  private function getContenidocolumnaespacios()
  {
    $array = array();
    $array['1'] = 'Sin Contenedor Con Espacios';
    $array['2'] = 'Sin Contenedor Sin Espacios';
    $array['3'] = 'Con Contenedor Con Espacios';
    $array['4'] = 'Con Contenedor Sin Espacios';
    return $array;
  }

  /**
   * Genera los valores del campo Tipo de Fondo.
   *
   * @return array cadena con los valores del campo Tipo de Fondo.
   */
  private function getContenidocolumnaalineacion()
  {
    $array = array();
    $array['1'] = 'Izquierda';
    $array['2'] = 'Centro';
    $array['3'] = 'Derecha';
    $array['4'] = 'Distribuido alrededor';
    $array['5'] = 'Distribuido entre los elementos';
    return $array;
  }

  /**
   * Genera los valores del campo Tipo de Fondo.
   *
   * @return array cadena con los valores del campo Tipo de Fondo.
   */
  private function getContenidoenlaceabrir()
  {
    $array = array();
    $array['0'] = 'Ventana Actual';
    $array['1'] = 'Ventana Nueva';
    return $array;
  }
  private function getContenidoeestado()
  {
    $array = array();
    $array['0'] = 'Inactivo';
    $array['1'] = 'Activo';
    return $array;
  }
  /**
   * Genera la consulta con los filtros de este controlador.
   *
   * @return array array(string $where, array $params) para pasar al modelo
   */
  protected function getFilter()
  {
    $filtros = " 1 = 1 ";
    $params = array();
    $padre = $this->_getDecryptedIdParam('padre');
    $filtros = $filtros . " AND contenido_padre = ? ";
    $params[] = $padre;
    if (Session::getInstance()->get($this->namefilter) != "") {
      $filters = (object) Session::getInstance()->get($this->namefilter);
      if ($filters->contenido_seccion != '') {
        $filtros = $filtros . " AND contenido_seccion = ?";
        $params[] = $filters->contenido_seccion;
      }
      if ($filters->contenido_titulo != '') {
        $filtros = $filtros . " AND contenido_titulo LIKE ?";
        $params[] = '%' . $filters->contenido_titulo . '%';
      }
      if ($filters->contenido_fecha != '') {
        $filtros = $filtros . " AND contenido_fecha LIKE ?";
        $params[] = '%' . $filters->contenido_fecha . '%';
      }
    }
    return array($filtros, $params);
  }

  /**
   * Recibe y asigna los filtros de este controlador
   *
   * @return void
   */
  protected function filters()
  {
    if ($this->getRequest()->isPost() == true) {
      Session::getInstance()->set($this->namepageactual, 1);
      $parramsfilter = array();
      $parramsfilter['contenido_seccion'] = $this->_getSanitizedParam("contenido_seccion");
      $parramsfilter['contenido_titulo'] = $this->_getSanitizedParam("contenido_titulo");
      $parramsfilter['contenido_fecha'] = $this->_getSanitizedParam("contenido_fecha");
      Session::getInstance()->set($this->namefilter, $parramsfilter);
    }
    // Al llegar desde el listado de paginas se filtra directo por su seccion.
    $seccion = $this->_getSanitizedParam("seccion");
    if ($seccion != '') {
      Session::getInstance()->set($this->namefilter, array(
        'contenido_seccion' => $seccion,
        'contenido_titulo' => '',
        'contenido_fecha' => '',
      ));
      Session::getInstance()->set($this->namepageactual, 1);
    }
    if ($this->_getSanitizedParam("cleanfilter") == 1) {
      Session::getInstance()->set($this->namefilter, '');
      Session::getInstance()->set($this->namepageactual, 1);
    }
  }
}
