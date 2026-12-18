<?php

use Core_Model_Cuentas as Cuentas;

/** Usuarios de un proveedor, administrados por su cuenta principal. */
class Page_equipoController extends Page_appController
{
	protected $menu = 'equipo';
	protected $permiso = 'usuarios.administrar';

	public function indexAction()
	{
		$this->titulo('Mi equipo');
		$q = $this->texto('q');
		list($total, $leer) = Cuentas::buscar($this->usuario->user_empresa_id, $q);
		$this->_view->q = $q;
		$this->_view->total = $total;
		$this->_view->lista = $leer(0, 500);
	}

	/** La cuenta pedida, solo si es de la propia empresa y se puede editar. */
	protected function _cuenta()
	{
		$user = (new Core_Model_DbTable_User())->getById($this->id());
		if (!$user || (int) $user->user_empresa_id !== (int) $this->usuario->user_empresa_id || !Core_Model_Permisos::puedeEditarUsuario($user)) {
			$this->noEncontrado();
		}
		return $user;
	}

	public function editarAction()
	{
		$user = $this->texto('id') !== '' ? $this->_cuenta() : null;
		$this->titulo($user ? $user->user_names : 'Agregar persona');
		$this->_view->cuenta = $user;
		$this->_view->roles = Cuentas::rolesOtorgables();
		$this->_view->tiene = $user ? Cuentas::rolesDe($user->user_id) : array();
		$this->_view->permisos = $user ? array_filter(Core_Model_Permisos::detalle($user->user_id), fn($p) => $p->aplica) : array();
		// Lo escrito se conserva si algo fallo al guardar.
		$this->_view->previo = Session::getInstance()->get('equipo_previo') ?: array();
		Session::getInstance()->set('equipo_previo', null);
	}

	public function guardarAction()
	{
		$user = $this->texto('id') !== '' ? $this->_cuenta() : null;
		$d = array();
		foreach (array('user_names', 'user_email', 'user_cedula', 'user_telefono', 'user_telefono_oficina', 'user_cargo') as $c) {
			$d[$c] = $this->texto($c);
		}
		$url = '/page/equipo/editar' . ($user ? '?id=' . Core_Model_IdCrypt::encrypt($user->user_id) : '');
		Session::getInstance()->set('equipo_previo', $d + array('roles' => $this->arreglo('roles')));
		$this->hacer(function () use ($user, $d) {
			// Al editar, el nombre de usuario y el area no cambian desde aqui.
			$d['user_user'] = $user ? $user->user_user : $d['user_email'];
			$d['user_area_id'] = $user ? (int) $user->user_area_id : 0;
			$d['user_state'] = $user && $this->texto('activo') !== '1' ? 2 : 1;
			$d['user_empresa_id'] = $this->usuario->user_empresa_id;
			$id = Cuentas::guardarUsuario($user ? $user->user_id : 0, $d, $this->arreglo('roles'));
			Session::getInstance()->set('equipo_previo', null);
			if (!$user) {
				try {
					Cuentas::invitar($id, true);
				} catch (Core_Model_Aviso $e) {
					// La cuenta ya existe: volver al formulario la duplicaria.
					$this->aviso($e->getMessage(), 'error');
					$this->ir('/page/equipo');
				}
			}
			return '/page/equipo';
		}, $user ? 'Cambios guardados.' : 'Persona agregada. Se le envió un enlace para definir su contraseña.' . Core_Model_Correo::nota(), $url);
	}

	public function permisosAction()
	{
		$id = $this->_cuenta()->user_id;
		$this->hacer(function () use ($id) {
			Cuentas::ajustarPermisos($id, $this->arreglo('p'));
		}, 'Permisos actualizados.', '/page/equipo/editar?id=' . Core_Model_IdCrypt::encrypt($id));
	}

	public function invitarAction()
	{
		$id = $this->_cuenta()->user_id;
		$this->hacer(function () use ($id) {
			Cuentas::invitar($id);
		}, 'Se envió un enlace nuevo. El anterior ya no sirve.' . Core_Model_Correo::nota(), '/page/equipo');
	}
}
