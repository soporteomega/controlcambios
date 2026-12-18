<?php

/**
 * Usuarios, para OPAIN. Los proveedores manejan los suyos en /page/equipo. Con 'usuarios.administrar' se ven solo los de la propia empresa; con
 * 'usuarios.administrar_todos', los de todas. Las reglas estan en
 * Core_Model_Cuentas. Las cuentas no se borran, se desactivan: su nombre sigue
 * apareciendo en lo que hicieron.
 */
class Administracion_usuarioController extends Administracion_mainController
{
	public $botonpanel = 4;
	protected $permiso = array('usuarios.administrar', 'usuarios.administrar_todos');
	protected $_csrf_section = 'administracion_usuario';

	protected function _todas()
	{
		return Core_Model_Permisos::puede('usuarios.administrar_todos');
	}

	public function indexAction()
	{
		$this->_titulo('Usuarios');
		$empresa = $this->_todas() ? $this->_getDecryptedIdParam('empresa') : (int) Core_Model_Sesion::usuario()->user_empresa_id;
		$q = trim($this->_getRawParam('q'));
		$estado = (int) $this->_getRawParam('estado');
		list($total, $leer) = Core_Model_Cuentas::buscar($empresa, $q, $estado);
		$this->_view->lista = $leer($this->_paginar($total));
		$this->_view->filtro = array('q' => $q, 'estado' => $estado, 'empresa' => $this->_getRawParam('empresa'));
	}

	protected function _cuenta()
	{
		$user = (new Core_Model_DbTable_User())->getById($this->_getDecryptedIdParam('id'));
		if (!$user || !Core_Model_Permisos::puedeEditarUsuario($user)) {
			$this->_noEncontrado();
		}
		return $user;
	}

	public function manageAction()
	{
		$user = $this->_getRawParam('id') !== '' ? $this->_cuenta() : null;
		$this->_titulo($user ? 'Editar usuario' : 'Crear usuario');
		$db = App::getDbConnection();
		$yo = Core_Model_Sesion::usuario();
		$this->_view->cuenta = $user;
		$this->_view->empresas = $this->_todas()
			? $db->execute('SELECT * FROM empresa WHERE empresa_estado = 1 OR empresa_id = ? ORDER BY empresa_tipo, empresa_nombre', array($user ? $user->user_empresa_id : 0))->fetchAsObject()
			: $db->execute('SELECT * FROM empresa WHERE empresa_id = ?', array($yo->user_empresa_id))->fetchAsObject();
		$ids = array_map(fn($e) => (int) $e->empresa_id, $this->_view->empresas);
		$this->_view->areas = $db->execute('SELECT * FROM area WHERE area_estado = 1 AND area_empresa IN (' . implode(',', $ids ?: array(0)) . ') ORDER BY area_nombre')->fetchAsObject();
		$this->_view->roles = Core_Model_Cuentas::rolesOtorgables();
		$this->_view->tiene = $user ? Core_Model_Cuentas::rolesDe($user->user_id) : array();
	}

	public function saveAction()
	{
		$id = $this->_getRawParam('id') !== '' ? (int) $this->_cuenta()->user_id : 0;
		$this->_hacer(function () use ($id) {
			$d = array();
			foreach (array('user_names', 'user_email', 'user_user', 'user_cedula', 'user_telefono', 'user_telefono_oficina', 'user_cargo', 'user_state') as $c) {
				$d[$c] = trim($this->_getRawParam($c));
			}
			$d['user_user'] = $d['user_user'] !== '' ? $d['user_user'] : $d['user_email'];
			$d['user_area_id'] = $this->_getDecryptedIdParam('user_area_id');
			$d['user_empresa_id'] = $this->_todas() ? $this->_getDecryptedIdParam('user_empresa_id') : Core_Model_Sesion::usuario()->user_empresa_id;
			$roles = $this->getRequest()->_getParam('roles', array());
			$nuevo = Core_Model_Cuentas::guardarUsuario($id, $d, is_array($roles) ? $roles : array());
			if (!$id) {
				Core_Model_Cuentas::invitar($nuevo, true);
			}
		}, $id ? 'Usuario actualizado.' : 'Usuario creado. Se le envió un enlace para definir su contraseña.' . Core_Model_Correo::nota(), $id ? '/administracion/usuario/manage?id=' . $this->encryptId($id) : '/administracion/usuario');
	}

	public function invitarAction()
	{
		$user = $this->_cuenta();
		$this->_hacer(function () use ($user) {
			Core_Model_Cuentas::invitar($user->user_id);
		}, 'Se envió un enlace nuevo. El anterior ya no sirve.' . Core_Model_Correo::nota(), '/administracion/usuario');
	}

	public function permisosAction()
	{
		$user = $this->_cuenta();
		$url = '/administracion/usuario/permisos?id=' . $this->encryptId($user->user_id);
		if ($_SERVER['REQUEST_METHOD'] === 'POST') {
			$this->_hacer(function () use ($user) {
				$ajustes = $this->getRequest()->_getParam('p', array());
				Core_Model_Cuentas::ajustarPermisos($user->user_id, is_array($ajustes) ? $ajustes : array());
			}, 'Permisos actualizados.', $url);
		}
		$this->_titulo('Permisos de ' . $user->user_names);
		$this->_view->cuenta = $user;
		$this->_view->permisos = array_filter(Core_Model_Permisos::detalle($user->user_id), fn($p) => $p->aplica);
	}
}
