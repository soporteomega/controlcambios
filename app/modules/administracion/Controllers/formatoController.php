<?php

use Core_Model_Formato_Constructor as Constructor;

/** Formatos: versiones, constructor visual y plantilla de Excel. */
class Administracion_formatoController extends Administracion_mainController
{
	public $botonpanel = 25;
	protected $permiso = 'formatos.administrar';
	protected $_csrf_section = 'administracion_formato';

	public function indexAction()
	{
		$this->_titulo('Formatos');
		$this->_view->lista = App::getDbConnection()->execute("SELECT v.version_id, v.version_numero, v.version_estado, v.version_publicada, f.formato_codigo, f.formato_nombre, (SELECT COUNT(*) FROM solicitud WHERE solicitud_version = version_id) AS usos FROM formato_version v INNER JOIN formato f ON f.formato_id = v.version_formato ORDER BY f.formato_nombre, v.version_id DESC")->fetchAsObject();
	}

	protected function _version()
	{
		$v = Constructor::version($this->_getDecryptedIdParam('id'));
		if (!$v) {
			$this->_noEncontrado();
		}
		return $v;
	}

	public function manageAction()
	{
		$v = $this->_version();
		$this->_titulo("{$v->formato_nombre}, versión {$v->version_numero}");
		$this->_view->v = $v;
		$f = new Core_Model_Formato($v->version_definicion, $v);
		$ruta = Core_Model_Exportar_Excel::plantilla($v);
		$this->_view->sinMarcador = $ruta ? Core_Model_Exportar_Excel::revisar($ruta, $f)[1] : null;
	}

	protected function _accion(callable $trabajo, $ok, $alListado = false)
	{
		$id = $this->_getDecryptedIdParam('id');
		$this->_hacer(function () use ($trabajo, $id) {
			return $trabajo($id);
		}, $ok, $alListado ? '/administracion/formato' : '/administracion/formato/manage?id=' . $this->encryptId($id));
	}

	/** Responde JSON: si algo falla, el editor conserva lo que se estaba armando. */
	public function saveAction()
	{
		header('Content-Type: application/json; charset=utf-8');
		$r = array('ok' => true);
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !parent::_isValidCsrf($this->_csrf_section)) {
			http_response_code(403);
			$r = array('error' => 'El formulario expiró. Copie sus cambios y recargue la página.');
		} else {
			try {
				Constructor::guardar($this->_getDecryptedIdParam('id'), $this->getRequest()->_getParam('definicion', ''));
			} catch (Core_Model_Aviso $e) {
				http_response_code(422);
				$r = array('error' => $e->getMessage(), 'campos' => array_values($e->campos));
			}
		}
		echo json_encode($r, JSON_UNESCAPED_UNICODE);
		exit;
	}

	public function clonarAction()
	{
		$this->_accion(fn($id) => '/administracion/formato/manage?id=' . $this->encryptId(Constructor::clonar($id, trim($this->_getRawParam('numero')), trim($this->_getRawParam('codigo')), trim($this->_getRawParam('nombre')))), 'Borrador creado. Los cambios no afectan la versión publicada.', true);
	}

	public function plantillaAction()
	{
		$this->_accion(function ($id) {
			Constructor::plantilla($id, isset($_FILES['plantilla']) && is_string($_FILES['plantilla']['name']) ? $_FILES['plantilla'] : array('name' => '', 'tmp_name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE));
		}, 'Plantilla guardada.');
	}

	public function publicarAction() { $this->_accion(function ($id) { Constructor::publicar($id); }, 'Versión publicada. Ya se puede usar en solicitudes nuevas.'); }
	public function retirarAction() { $this->_accion(function ($id) { Constructor::retirar($id); }, 'Versión retirada.', true); }
	public function eliminarAction() { $this->_accion(function ($id) { Constructor::eliminar($id); }, 'Borrador eliminado.', true); }

	public function descargarAction()
	{
		$v = $this->_version();
		$ruta = Core_Model_Exportar_Excel::plantilla($v);
		if (!$ruta) {
			$this->_noEncontrado();
		}
		while (ob_get_level()) {
			ob_end_clean();
		}
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="plantilla ' . preg_replace('/[^\w.\-]/', '', "{$v->formato_codigo}-{$v->version_numero}") . '.xlsx"');
		readfile($ruta);
		exit;
	}
}
