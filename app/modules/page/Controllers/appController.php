<?php

/**
 * Base del tramite: exige sesion y permiso, y no carga nada del sitio web (eso
 * lo hace Page_mainController). Los controladores de /administracion que
 * heredan de aqui muestran las mismas vistas dentro del panel.
 */
abstract class Page_appController extends Controllers_Abstract
{
	const CSRF = 'app';

	/** @var string|array permiso necesario; un arreglo acepta cualquiera de ellos */
	protected $permiso = array();
	protected $menu = '';
	/** Carpeta de vistas en el modulo page */
	protected $vistas = '';
	/** Boton del panel que queda activo en /administracion */
	protected $botonpanel = 0;
	protected $usuario;
	/** Prefijo de los enlaces: ver Core_Model_Zona */
	protected $zona;

	public function init()
	{
		$this->usuario = Core_Model_Sesion::usuario();
		if (!$this->usuario) {
			$esperaba = (int) Session::getInstance()->get('kt_login_id') > 0;
			if ($this->esFetch()) {
				$this->json(array('error' => 'Su sesión terminó. Ingrese de nuevo.'), 401);
			}
			Core_Model_Sesion::guardarVolver();
			$this->ir('/page/acceso' . ($esperaba ? '?fin=1' : ''));
		}
		$this->zona = '/' . $this->getRoutes()->getModule();
		$suya = Core_Model_Zona::de($this->usuario->empresa_tipo);
		if ($this->zona !== $suya) {
			// Un enlace viejo o de otra zona lleva a la propia; nada mas se acepta.
			if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$this->esFetch()) {
				$propia = Core_Model_Zona::ruta($_SERVER['REQUEST_URI'], $suya);
				$this->ir($propia !== $_SERVER['REQUEST_URI'] ? $propia : Core_Model_Sesion::inicio());
			}
			$this->noEncontrado();
		}
		if ($this->permiso && !Core_Model_Permisos::puedeAlguno((array) $this->permiso)) {
			Core_Model_Auditoria::registrar('acceso.denegado', array('despues' => array('ruta' => strtok($_SERVER['REQUEST_URI'], '?'))));
			$this->noEncontrado();
		}
		header('Cache-Control: no-store');
		$this->_view->zona = $this->zona;
		$this->_view->usuario = $this->usuario;
		if ($this->zona === Core_Model_Zona::OPAIN) {
			$this->_viewFilename = APP_PATH . "modules/page/Views/{$this->vistas}/" . $this->getRoutes()->getAction() . '.php';
			$this->setLayout('administracion_panel');
			Administracion_mainController::armarPanel($this->_view, $this->getLayout(), $this->_csrf, $this->botonpanel);
			$this->getLayout()->setData('tramite', true);
		} else {
			$this->setLayout('page_app');
		}
		$this->getLayout()->setData('usuario', $this->usuario);
		$this->getLayout()->setData('menu', $this->menu);
		$this->getLayout()->setData('csrf', $this->_csrf->generateCode(self::CSRF));
	}

	protected function titulo($titulo)
	{
		$this->getLayout()->setTitle($titulo);
		$this->_view->titulo = $titulo;
		$this->_view->titlesection = $titulo;
	}

	/** Toda accion que escribe empieza con esto. */
	protected function exigirPost()
	{
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->_isValidCsrf(self::CSRF)) {
			if ($this->esFetch()) {
				$this->json(array('error' => 'El formulario expiró. Recargue la página.'), 403);
			}
			$this->aviso('El formulario expiró. Intente de nuevo.', 'error');
			$this->ir($this->zona . '/inicio');
		}
	}

	/**
	 * Ejecuta una operacion y vuelve a una pantalla con el resultado. Un
	 * Core_Model_Aviso se le muestra al usuario; lo demas sigue como error.
	 *
	 * @param string $avisado se agrega a $ok solo si todos los correos salieron
	 */
	protected function hacer(callable $trabajo, $ok, $url, $avisado = '')
	{
		$this->exigirPost();
		try {
			$destino = $trabajo();
			$falta = Core_Model_Correo::advertencia();
			$this->aviso(trim($ok . ' ' . ($falta !== '' ? $falta : $avisado)), $falta !== '' ? 'warn' : 'ok');
			$this->ir(is_string($destino) ? $destino : $url);
		} catch (Core_Model_Aviso $e) {
			$this->aviso($e->getMessage() . ($e->campos ? "\n" . implode("\n", array_unique($e->campos)) : ''), 'error');
			$this->ir($url);
		}
	}

	protected function aviso($texto, $tipo = 'ok')
	{
		Session::getInstance()->set('app_aviso', array('texto' => $texto, 'tipo' => $tipo));
	}

	protected function id($nombre = 'id')
	{
		return (int) Core_Model_IdCrypt::decrypt($this->_getRawParam($nombre));
	}

	/** Texto tal como se escribio: se escapa al mostrarlo, no al recibirlo. */
	protected function texto($nombre)
	{
		$valor = $this->getRequest()->_getParam($nombre, '');
		return is_string($valor) ? trim($valor) : '';
	}

	protected function arreglo($nombre)
	{
		$valor = $this->getRequest()->_getParam($nombre, array());
		return is_array($valor) ? $valor : array();
	}

	protected function esFetch()
	{
		return isset($_SERVER['HTTP_X_REQUESTED_WITH']) && $_SERVER['HTTP_X_REQUESTED_WITH'] === 'fetch';
	}

	protected function ir($url)
	{
		header('Location: ' . $url);
		exit;
	}

	protected function json($datos, $estado = 200)
	{
		http_response_code($estado);
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($datos, JSON_UNESCAPED_UNICODE);
		exit;
	}

	/** Entrega un archivo como descarga, nunca para abrirse dentro del sitio. */
	protected function descargar($nombre, $tipo, $contenido)
	{
		while (ob_get_level()) {
			ob_end_clean();
		}
		header('Content-Type: ' . $tipo);
		header('X-Content-Type-Options: nosniff');
		header('Content-Length: ' . strlen($contenido));
		header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^A-Za-z0-9._ -]/', '_', $nombre) . "\"; filename*=UTF-8''" . rawurlencode($nombre));
		echo $contenido;
		exit;
	}

	protected function noEncontrado()
	{
		http_response_code(404);
		if ($this->esFetch()) {
			$this->json(array('error' => 'No encontrado.'), 404);
		}
		include APP_PATH . 'errors/404.php';
		exit;
	}
}
