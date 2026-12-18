<?php

abstract class Controllers_Abstract
{
  protected $_response;
  protected $_request;
  protected $_routes;
  protected $_view;
  protected $_viewFilename;
  protected $_layout = null;
  protected $_csrf;
  protected $_csrf_section = "general";


  function __construct($res, $req, $rou)
  {
    $this->setResponse($res);
    $this->setRequest($req);
    $this->setRoutes($rou);
    $module = $this->getRoutes()->getModule();
    $controller = $this->getRoutes()->getController();
    $view = $this->getRoutes()->getAction();
    // Siempre, no solo en las peticiones sin token. La guarda anterior
    // (if _getRawParam("csrf") === '') dejaba $this->_csrf en null justo en las
    // peticiones que traian token, y las pantallas de edicion lo usan
    // ($this->_csrf->generateCode(...)). Crearlo siempre es inocuo porque
    // Core_Model_Csrf::generateCode() ya no rota un token existente.
    $this->_csrf = new Core_Model_Csrf($this->_csrf_section);
    $this->_viewFilename = APP_PATH . '/modules/' . $module . '/Views/' . $controller . '/' . $view . '.php';
    $this->_view = new View();
    $this->init();
  }
  public function init()
  {
  }

  /**
   * Normaliza un parametro de la request para campos de texto plano.
   *
   * Aca NO se escapa para SQL: contra inyeccion la defensa son las sentencias
   * preparadas (Db_Connection::execute), que separan datos de estructura. Una
   * lista negra de palabras SQL no protege (siempre es evadible) y ademas
   * corrompe contenido legitimo, asi que se elimino.
   *
   * Tampoco se codifica a entidades HTML. Antes se hacia porque las tablas
   * eran latin1 y no podian guardar "—", "…" ni comillas tipograficas: la
   * unica forma de que sobrevivieran era convertirlas a "&mdash;" y compania.
   * Con el esquema en utf8mb4 el texto se guarda tal cual lo escribio el
   * usuario, que es lo que corresponde: la base guarda datos, no marcado.
   *
   * Escapar en la entrada nunca fue la defensa contra XSS —no sabe en que
   * contexto va a imprimirse el dato—. Esa defensa es View::e() en la salida.
   * Y las contraseñas no pasan por aca nunca: usan _getRawParam().
   */
  protected function _getSanitizedParam($name, $value = null)
  {
    $currentValue = $this->getRequest()->_getParam($name, $value);
    $currentValue = (string) $currentValue;
    $currentValue = strip_tags($currentValue);
    $currentValue = trim($currentValue);
    return $currentValue;
  }

  /**
   * Igual que _getSanitizedParam pero sin tocar el contenido: para campos donde
   * cualquier transformacion es un error (contraseñas, tokens).
   */
  protected function _getRawParam($name, $value = null)
  {
    return (string) $this->getRequest()->_getParam($name, $value);
  }

  /**
   * Igual que _getSanitizedParam pero conservando el HTML del editor.
   *
   * La diferencia con _getSanitizedParam es una sola y sigue importando: aca
   * no corre strip_tags(), porque estos campos guardan marcado a proposito
   * (titulos, introducciones, descripciones). Lo que decide que etiquetas
   * sobreviven no es este metodo sino Escaper::richText() al imprimir, que
   * filtra contra una lista blanca.
   */
  protected function _getSanitizedParamHtml($name, $value = null)
  {
    $currentValue = $this->getRequest()->_getParam($name, $value);
    $currentValue = (string) $currentValue;
    $currentValue = trim($currentValue);
    return $currentValue;
  }

  protected function _getSanitizedValue($currentValue)
  {
    $currentValue = (string) $currentValue;
    $currentValue = strip_tags($currentValue);
    $currentValue = trim($currentValue);

    return $currentValue;
  }

  /**
   * Valida el token CSRF enviado en la request.
   *
   * La comparacion anterior era:
   *
   *   Session::get('csrf')[$this->_getSanitizedParam("csrf_section")] == $csrf
   *
   * y tenia dos agujeros. Primero, la seccion la elegia el atacante; si mandaba
   * una inexistente, el lado izquierdo valia null. Segundo, con "==" en PHP
   * null == "" es verdadero, asi que un POST con csrf vacio y una seccion
   * cualquiera pasaba la validacion sin token alguno.
   *
   * Aca se exige que token y seccion existan y no esten vacios, y se comparan
   * con hash_equals (comparacion estricta y en tiempo constante).
   *
   * @param string|null $section seccion a validar. Si es null se toma la que
   *                             viaja en la request, porque las pantallas de
   *                             edicion generan una seccion por formulario.
   */
  protected function _isValidCsrf($section = null)
  {
    $csrf = $this->_getRawParam('csrf');
    if ($csrf === '') {
      return false;
    }

    if ($section === null) {
      $section = $this->_getSanitizedParam('csrf_section');
    }
    $section = (string) $section;
    if ($section === '') {
      return false;
    }

    $tokens = Session::getInstance()->get('csrf');
    if (!is_array($tokens) || !isset($tokens[$section]) || !is_string($tokens[$section]) || $tokens[$section] === '') {
      return false;
    }

    return hash_equals($tokens[$section], $csrf);
  }

  public function getResponse()
  {
    return $this->_response;
  }

  public function getRequest()
  {
    return $this->_request;
  }

  public function getRoutes()
  {
    return $this->_routes;
  }

  public function setResponse($res)
  {
    $this->_response = $res;
  }

  public function setRequest($req)
  {
    $this->_request = $req;
  }

  public function setRoutes($rou)
  {
    $this->_routes = $rou;
  }

  /**
   * ¿Esta peticion pide solo el contenido, sin el layout?
   *
   * Es lo que manda htmx cuando el visitante navega por un enlace del sitio
   * publico: en vez de recargar la pestaña pide la misma URL por fetch y
   * reemplaza unicamente el <main>. Como el header, el footer y todo el <head>
   * ya estan en el DOM, devolver la pagina completa seria mandar el doble de
   * bytes para tirar la mitad.
   *
   * Tres condiciones, y las tres importan:
   *
   * - Solo el modulo `page`. El administrador no carga htmx, asi que la
   *   cabecera no deberia llegar nunca; pero es una cabecera que cualquiera
   *   puede escribir a mano, y una pantalla del admin servida sin su layout es
   *   un error feo. Se decide por modulo, no por confianza en el cliente.
   *
   * - HX-Request: true. La marca que pone htmx en cada peticion suya.
   *
   * - HX-History-Restore-Request ausente. Cuando el visitante toca "atras" y
   *   htmx no tiene esa pagina en su cache de historial, vuelve a pedirla
   *   esperando el documento COMPLETO para reconstruirla. Sin esta excepcion,
   *   el boton atras deja la ventana con un fragmento suelto y sin header.
   */
  protected function _esPeticionParcial()
  {
    // Interruptor general (app/bootstrap.php). Con la navegacion sin recarga
    // apagada el layout no carga htmx, asi que la cabecera no deberia llegar
    // nunca; se comprueba igual para que apagar la constante sea suficiente y
    // no dependa de que ningun cliente mande HX-Request por su cuenta.
    if (!defined('NAVEGACION_SIN_RECARGA') || !NAVEGACION_SIN_RECARGA) {
      return false;
    }

    if ($this->getRoutes()->getModule() !== 'page') {
      return false;
    }

    if (!isset($_SERVER['HTTP_HX_REQUEST']) || $_SERVER['HTTP_HX_REQUEST'] !== 'true') {
      return false;
    }

    return !isset($_SERVER['HTTP_HX_HISTORY_RESTORE_REQUEST']);
  }

  /**
   * Renderiza solo la vista, precedida del <title>.
   *
   * htmx busca un <title> en cualquier parte del fragmento que recibe y
   * actualiza con el document.title. Es la forma de que la pestaña del
   * navegador y la entrada del historial digan lo que corresponde sin tener
   * que mandar el <head> entero.
   */
  protected function _renderParcial()
  {
    $titulo = (string) $this->getLayout()->getTitle();
    $cabecera = $titulo !== ''
      ? '<title>' . htmlspecialchars($titulo, ENT_QUOTES, 'UTF-8') . '</title>'
      : '';

    return $cabecera . $this->_view->render($this->_viewFilename);
  }

  public function render()
  {

    if (null != $this->_layout) {
      $this->_layout->setView($this->_view);
      if ($this->_esPeticionParcial()) {
        return $this->_renderParcial();
      }
      return $this->_layout->render($this->_viewFilename);
    }
    return $this->_view->render($this->_viewFilename);
  }

  public function setLayout($layoutName)
  {
    $this->_layout = new Layout($layoutName);
  }

  public function getLayout()
  {
    return $this->_layout;
  }
}
