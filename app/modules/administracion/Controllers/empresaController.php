<?php

/** Empresas, sus areas y la invitacion de su cuenta principal. */
class Administracion_empresaController extends Administracion_mainController
{
	public $botonpanel = 22;
	protected $permiso = 'empresas.administrar';
	protected $_csrf_section = 'administracion_empresa';

	public function indexAction()
	{
		$this->_titulo('Empresas');
		$q = trim($this->_getRawParam('q'));
		$estado = (int) $this->_getRawParam('estado');
		$where = '1 = 1';
		$p = array();
		if ($q !== '') {
			$where .= ' AND (empresa_nombre LIKE ? OR empresa_nit LIKE ?)';
			array_push($p, "%$q%", "%$q%");
		}
		if ($estado) {
			$where .= ' AND empresa_estado = ?';
			$p[] = $estado;
		}
		$db = App::getDbConnection();
		$desde = $this->_paginar($db->execute("SELECT COUNT(*) AS n FROM empresa WHERE $where", $p)->fetchAsObject()[0]->n);
		$this->_view->lista = $db->execute("SELECT e.*, (SELECT COUNT(*) FROM user WHERE user_empresa_id = empresa_id AND user_state = 1) AS usuarios FROM empresa e WHERE $where ORDER BY empresa_tipo, empresa_nombre LIMIT $desde, 25", $p)->fetchAsObject();
		$this->_view->filtro = array('q' => $q, 'estado' => $estado);
	}

	public function manageAction()
	{
		$id = $this->_getDecryptedIdParam('id');
		$this->_titulo($id ? 'Editar empresa' : 'Invitar empresa');
		$this->_view->empresa = null;
		$this->_view->areas = array();
		if ($id) {
			$db = App::getDbConnection();
			$res = $db->execute('SELECT * FROM empresa WHERE empresa_id = ?', array($id))->fetchAsObject();
			if (!$res) {
				$this->_noEncontrado();
			}
			$this->_view->empresa = $res[0];
			$this->_view->areas = $db->execute('SELECT * FROM area WHERE area_empresa = ? ORDER BY area_nombre', array($id))->fetchAsObject();
		}
	}

	public function saveAction()
	{
		$id = $this->_getDecryptedIdParam('id');
		$volver = '/administracion/empresa' . ($id ? '/manage?id=' . $this->encryptId($id) : '');
		$this->_hacer(function () use ($id) {
			$d = array();
			foreach (array('empresa_nombre', 'empresa_nit', 'empresa_correo', 'empresa_telefono', 'empresa_estado') as $c) {
				$d[$c] = trim($this->_getRawParam($c));
			}
			if ($id) {
				Core_Model_Cuentas::guardarEmpresa($id, $d);
				return;
			}
			list(, $user) = Core_Model_Cuentas::crearEmpresa($d, array('nombre' => trim($this->_getRawParam('contacto_nombre')), 'correo' => trim($this->_getRawParam('contacto_correo'))));
			if (!Core_Model_Invitacion::enviar($user, 'invitacion')) {
				throw new Core_Model_Aviso('La empresa quedó creada, pero el correo de invitación no salió. Reenvíelo desde Usuarios.');
			}
		}, $id ? 'Empresa actualizada.' : 'Empresa creada. Se envió la invitación por correo.' . Core_Model_Correo::nota(), $volver);
	}

	public function areaAction()
	{
		$empresa = $this->_getDecryptedIdParam('id');
		$this->_hacer(function () use ($empresa) {
			$nombre = trim($this->_getRawParam('area_nombre'));
			$area = $this->_getDecryptedIdParam('area');
			App::getDbConnection()->transaccion(function ($db) use ($empresa, $nombre, $area) {
				if ($area) {
					$db->execute('UPDATE area SET area_estado = 3 - area_estado WHERE area_id = ? AND area_empresa = ?', array($area, $empresa));
				} elseif ($nombre === '' || $db->execute('SELECT 1 FROM area WHERE area_empresa = ? AND area_nombre = ?', array($empresa, $nombre))->fetchAsObject()) {
					throw new Core_Model_Aviso($nombre === '' ? 'Escriba el nombre del área.' : 'Esa área ya existe.');
				} else {
					$db->execute('INSERT INTO area (area_empresa, area_nombre) VALUES (?, ?)', array($empresa, $nombre));
					$area = $db->getInsertId();
				}
				Core_Model_Auditoria::registrar('area.guardar', array('entidad' => 'area', 'entidad_id' => $area, 'despues' => (array) $db->execute('SELECT * FROM area WHERE area_id = ?', array($area))->fetchAsObject()[0]));
			});
		}, 'Área guardada.', '/administracion/empresa/manage?id=' . $this->encryptId($empresa));
	}
}
