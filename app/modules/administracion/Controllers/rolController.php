<?php

/** Plantillas de permisos. Solo un superadministrador. */
class Administracion_rolController extends Administracion_mainController
{
	public $botonpanel = 23;
	protected $permiso = Core_Model_Permisos::SUPER;
	protected $_csrf_section = 'administracion_rol';

	public function indexAction()
	{
		$this->_titulo('Roles y permisos');
		$db = App::getDbConnection();
		$this->_view->roles = $db->execute('SELECT rol.*, (SELECT COUNT(*) FROM user_rol WHERE userrol_rol = rol_id) AS usuarios FROM rol ORDER BY rol_orden')->fetchAsObject();
		$this->_view->permisos = $db->execute('SELECT * FROM permiso ORDER BY permiso_orden')->fetchAsObject();
		$tiene = array();
		foreach ($db->execute('SELECT * FROM rol_permiso')->fetchAsObject() as $x) {
			$tiene[$x->rolper_rol][$x->rolper_permiso] = true;
		}
		$this->_view->tiene = $tiene;
	}

	public function saveAction()
	{
		$this->_hacer(function () {
			$p = $this->getRequest()->_getParam('permisos', array());
			Core_Model_Cuentas::guardarRol($this->_getDecryptedIdParam('id'), is_array($p) ? $p : array());
		}, 'Plantilla actualizada. El cambio ya aplica a quienes tienen ese rol.', '/administracion/rol');
	}
}
