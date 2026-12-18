<?php

/**
 *
 */

class Administracion_mainController extends Controllers_Abstract
{
	protected $namepages;
	/**
	 * Valor por defecto para el boton activo en el panel (evita warnings si no lo define el hijo)
	 * @var int
	 */
	protected $botonpanel = 0;

	/**
	 * Modelo principal que usan muchos controladores (declarado aquí para evitar warnings)
	 * @var mixed
	 */
	protected $mainModel;

	/**
	 * Nombre de la variable donde se guardan los filtros para el controlador
	 * @var string
	 */
	protected $namefilter = '';

	/**
	 * Ruta base del controlador
	 * @var string
	 */
	protected $route = '';

	/**
	 * Cantidad de registros por página por defecto
	 * @var int
	 */
	protected $pages = 20;

	/**
	 * Nombre de la variable que guarda la página actual en la paginación
	 * @var string
	 */
	protected $namepageactual;

	/**
	 * Sección CSRF por defecto (puede sobrescribirse en los hijos)
	 * @var string
	 */
	protected $_csrf_section = '';



	/**
	 * Permiso que exige el controlador: un codigo, o un arreglo si basta con uno
	 * de varios. El valor por defecto cubre los modulos del sitio web y tambien
	 * lo que cree el generator: si nadie dice otra cosa, queda cerrado.
	 * @var string|array
	 */
	protected $permiso = 'sitio.administrar';

	protected function _exigirPermiso()
	{
		if (!Core_Model_Sesion::usuario()) {
			Core_Model_Sesion::guardarVolver();
			header('Location: /page/acceso?fin=1');
			exit;
		}
		// El administrador es solo para OPAIN, sin importar los permisos.
		if (Core_Model_Zona::actual() !== Core_Model_Zona::OPAIN || !Core_Model_Permisos::puedeAlguno((array) $this->permiso)) {
			Core_Model_Auditoria::registrar('acceso.denegado', array('despues' => array('ruta' => strtok($_SERVER['REQUEST_URI'], '?'))));
			$this->_noEncontrado();
		}
		header('Cache-Control: no-store');
	}

	/**
	 * Ejecuta un cambio del panel y vuelve a una pantalla con el resultado. Un
	 * Core_Model_Aviso se le muestra al usuario; lo demas sigue como error.
	 */
	protected function _hacer(callable $trabajo, $ok, $url)
	{
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->_isValidCsrf($this->_csrf_section)) {
			try {
				$destino = $trabajo();
				Session::getInstance()->set('admin_flash_ok', $ok);
				$url = is_string($destino) ? $destino : $url;
			} catch (Core_Model_Aviso $e) {
				Session::getInstance()->set('admin_flash_error', trim($e->getMessage() . ' ' . implode(' ', $e->campos)));
			}
		}
		header('Location: ' . $url);
		exit;
	}

	protected function _noEncontrado()
	{
		http_response_code(404);
		include APP_PATH . 'errors/404.php';
		exit;
	}

	protected function _titulo($titulo)
	{
		$this->getLayout()->setTitle($titulo);
		$this->_view->titlesection = $titulo;
		$this->_view->csrf = $this->_csrf->generateCode($this->_csrf_section);
	}

	/** Deja los datos que usa partials/paginas.php y devuelve desde que fila leer. */
	protected function _paginar($total, $porPagina = 25)
	{
		$paginas = max(1, (int) ceil($total / $porPagina));
		$pagina = min($paginas, max(1, (int) $this->_getRawParam('pagina', 1)));
		$this->_view->paginacion = array('total' => $total, 'pagina' => $pagina, 'paginas' => $paginas);
		return ($pagina - 1) * $porPagina;
	}

	public function init()
	{
		$this->_exigirPermiso();
		$this->setLayout('administracion_panel');
		self::armarPanel($this->_view, $this->getLayout(), $this->_csrf, $this->botonpanel);
		$this->_invalidarCacheSiEscribe();
	}

	/** Menu, barra superior y favicon. Tambien lo usan las pantallas del tramite. */
	public static function armarPanel($vista, $layout, $csrf, $boton)
	{
		$vista->botonpanel = $boton;
		// Token del boton "Vaciar cache" de la barra superior (cacheController).
		$vista->csrfCache = $csrf->generateCode('administracion_cache');
		$layout->setData('panel_botones', $vista->getRoutPHP('modules/administracion/Views/partials/botoneralateral.php'));
		$layout->setData('panel_header', $vista->getRoutPHP('modules/administracion/Views/partials/botonerasuperior.php'));
		// El layout necesita el favicon. Se lo pasa el controlador en vez de
		// consultarlo el mismo: un layout no deberia hablar con la base de datos.
		$layout->setData('infopage', (new Page_Model_DbTable_Informacion())->getById(1));
	}

	/**
	 * Vacia el cache del sitio publico cuando la accion en curso modifica datos.
	 *
	 * Se resuelve en un solo lugar, por nombre de accion, en vez de repetir la
	 * llamada en cada insert/update/delete de cada controlador: asi los
	 * controladores que genere el generator quedan cubiertos sin tener que
	 * acordarse de nada.
	 *
	 * El vaciado se agenda para el final de la peticion porque casi todas estas
	 * acciones terminan en un header() + exit.
	 *
	 * Ademas de la lista, cualquier POST vacia. La lista sola dependia de que
	 * cada accion de escritura se llamara de una de esas formas: un
	 * `estadoAction` o un `duplicarAction` nuevo guardaba en la base sin vaciar
	 * nada, y el sitio seguia mostrando lo viejo hasta el TTL. Vaciar de mas
	 * cuesta unas consultas; vaciar de menos es un dato viejo publicado. La lista
	 * se queda por las acciones que escriben por GET (los enlaces de eliminar).
	 */
	protected function _invalidarCacheSiEscribe()
	{
		$acciones = array('insert', 'update', 'delete', 'save', 'order', 'deleteimage', 'deletearchivo');
		$esPost = isset($_SERVER['REQUEST_METHOD']) && strtoupper($_SERVER['REQUEST_METHOD']) === 'POST';

		if ($esPost || in_array($this->getRoutes()->getAction(), $acciones)) {
			register_shutdown_function(function () {
				Cache::getInstance()->flush();
			});
		}
	}

	/**
	 * Igual que el padre, pero deja constancia cuando el token no valida.
	 *
	 * Las acciones de escritura del panel tienen la forma
	 * "if ($this->_isValidCsrf()) { ...trabajo... } header('Location: ...')":
	 * redirigen igual haya validado o no, asi que un borrado rechazado y uno
	 * exitoso se ven identicos y el usuario cree que el registro se elimino.
	 * En vez de tocar cada accion, el aviso se emite aca: el layout del panel
	 * ya pinta 'admin_flash_error' (app/layout/administracion/panel.php).
	 */
	protected function _isValidCsrf($section = null)
	{
		$valido = parent::_isValidCsrf($section);
		if (!$valido) {
			Session::getInstance()->set(
				'admin_flash_error',
				'La operacion no se completo: el formulario expiro o el token de seguridad no es valido. Recargue la pantalla y vuelva a intentarlo.'
			);
		}
		return $valido;
	}

	public function changepageAction()
	{
		Session::getInstance()->set($this->namepages, $this->_getSanitizedParam("pages"));
	}

	public function orderAction()
	{
		$this->setLayout('blanco');
		$csrf = $this->_getSanitizedParam("csrf");
		if ($this->_isValidCsrf($this->_csrf_section)) {
			$id1 = $this->_getDecryptedIdParam("id1");
			$id2 = $this->_getDecryptedIdParam("id2");
			if (isset($id1) && $id1 > 0 && isset($id2) && $id2 > 0) {
				$content1 = $this->mainModel->getById($id1);
				$content2 = $this->mainModel->getById($id2);
				if (isset($content1) && isset($content2)) {
					$order1 = $content1->orden;
					$order2 = $content2->orden;
					$this->mainModel->changeOrder($order2, $id1);
					$this->mainModel->changeOrder($order1, $id2);
				}
			}
		}
	}

	public function deleteimageAction()
	{
		$this->setLayout('blanco');
		header('Content-Type:application/json');
		$campo = $this->_getSanitizedParam("campo");
		$id = $this->_getDecryptedIdParam("id");
		$csrf = $this->_getSanitizedParam("csrf");
		$elimino = 0;
		if ($this->_isValidCsrf()) {
			$content = $this->mainModel->getById($id);
			if ($content->$campo != '') {
				$modelUploadImage = new Core_Model_Upload_Image();
				$this->mainModel->editField($id, $campo, '');
				$modelUploadImage->delete($content->$campo);
				$elimino = 1;
			}
		}
		echo json_encode(array('elimino' => $elimino));
	}
	public function deletearchivoAction()
	{
		$this->setLayout('blanco');
		header('Content-Type:application/json');
		$campo = $this->_getSanitizedParam("campo");
		$id = $this->_getDecryptedIdParam("id");
		$csrf = $this->_getSanitizedParam("csrf");
		$elimino = 0;
		if ($this->_isValidCsrf()) {
			$content = $this->mainModel->getById($id);
			if ($content->$campo != '') {
				$modelUploadDocument = new Core_Model_Upload_Document();
				$this->mainModel->editField($id, $campo, '');
				$modelUploadDocument->delete($content->$campo);
				$elimino = 1;
			}
		}
		echo json_encode(array('elimino' => $elimino));
	}

	public function uploadeditorimageAction()
	{
		$this->setLayout('blanco');
		header('Content-Type:application/json');

		if (!$this->_isValidCsrf()) {
			http_response_code(403);
			echo json_encode(array('error' => array('message' => 'Token CSRF invalido.')));
			return;
		}

		if (!isset($_FILES['upload']) || !is_uploaded_file($_FILES['upload']['tmp_name'])) {
			http_response_code(400);
			echo json_encode(array('error' => array('message' => 'No se recibio ningun archivo.')));
			return;
		}

		$file = $_FILES['upload'];
		if ((int) $file['error'] !== UPLOAD_ERR_OK) {
			http_response_code(400);
			echo json_encode(array('error' => array('message' => 'Error al subir el archivo.')));
			return;
		}

		$maxSize = 5 * 1024 * 1024;
		if ((int) $file['size'] <= 0 || (int) $file['size'] > $maxSize) {
			http_response_code(400);
			echo json_encode(array('error' => array('message' => 'La imagen supera el tamano permitido (5MB).')));
			return;
		}

		$mime = '';
		if (function_exists('finfo_open')) {
			$finfo = finfo_open(FILEINFO_MIME_TYPE);
			if ($finfo) {
				$mime = finfo_file($finfo, $file['tmp_name']);
				finfo_close($finfo);
			}
		}

		$allowed = array(
			'image/jpeg' => 'jpg',
			'image/png' => 'png',
			'image/gif' => 'gif',
			'image/webp' => 'webp'
		);

		if (!isset($allowed[$mime])) {
			http_response_code(400);
			echo json_encode(array('error' => array('message' => 'Formato de imagen no permitido.')));
			return;
		}

		$imgInfo = @getimagesize($file['tmp_name']);
		if ($imgInfo === false) {
			http_response_code(400);
			echo json_encode(array('error' => array('message' => 'El archivo no es una imagen valida.')));
			return;
		}

		$uploadPath = PUBLIC_PATH . 'upload/';
		if (!file_exists($uploadPath)) {
			mkdir($uploadPath, 0777, true);
		}

		$random = bin2hex(random_bytes(16));
		$fileName = 'editor_' . $random . '.' . $allowed[$mime];
		$targetPath = $uploadPath . $fileName;

		if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
			http_response_code(500);
			echo json_encode(array('error' => array('message' => 'No fue posible guardar la imagen.')));
			return;
		}

		echo json_encode(array('url' => '/upload/' . $fileName));
	}
	function encryptId($id)
	{
		return Core_Model_IdCrypt::encrypt($id);
	}

	function decryptId($encrypted)
	{
		return Core_Model_IdCrypt::decrypt($encrypted);
	}

	/**
	 * Obtiene un parametro de la request (GET/POST) que viaja cifrado (encryptId)
	 * y lo desencripta, devolviendo siempre un entero (0 si no es valido).
	 * Se lee el valor crudo (sin pasar por _getSanitizedParam) porque los filtros
	 * anti-SQLi de _getSanitizedParam pueden corromper el token cifrado antes
	 * de poder desencriptarlo; el entero resultante ya es seguro de usar.
	 */
	protected function _getDecryptedIdParam($name)
	{
		$raw = (string) $this->getRequest()->_getParam($name, '');
		$id = $this->decryptId($raw);
		return $id !== null ? $id : 0;
	}
}