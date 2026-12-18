<?php

class PermisosTest extends Caso
{
	private function ajustar($user, $permiso, $efecto)
	{
		$this->db->execute('REPLACE INTO user_permiso VALUES (?, ?, ?, NULL, NOW())', array($user, $permiso, $efecto));
		Core_Model_Permisos::reiniciar();
	}

	public function testPlantillaMasAgregadosMenosQuitados()
	{
		$u = $this->como($this->usuario($this->opain, array('solicitante')));
		$this->assertTrue(Core_Model_Permisos::puede('solicitud.crear'));
		$this->assertFalse(Core_Model_Permisos::puede('auditoria.ver'));
		$this->ajustar($u, 'auditoria.ver', 'agregado');
		$this->ajustar($u, 'solicitud.crear', 'quitado');
		$this->assertTrue(Core_Model_Permisos::puede('auditoria.ver'));
		$this->assertFalse(Core_Model_Permisos::puede('solicitud.crear'));
	}

	public function testUnProveedorNuncaTienePermisosDeOpain()
	{
		$u = $this->como($this->usuario($this->empresa(), array('superadmin')));
		$this->ajustar($u, 'auditoria.ver', 'agregado');
		$this->assertFalse(Core_Model_Permisos::puede('auditoria.ver'));
		$this->assertFalse(Core_Model_Permisos::puede('roles.administrar'));
	}

	public function testNadieOtorgaLoQueNoTieneNiEditaAQuienTieneMas()
	{
		$e = $this->empresa();
		$jefe = $this->usuario($e, array('admin_empresa'));
		$otro = $this->usuario($this->empresa(), array('proveedor'));
		$propio = $this->usuario($e, array('proveedor'));
		$super = $this->usuario($this->opain, array('superadmin'));
		$jefeOpain = $this->usuario($this->opain, array('admin_empresa'));
		$u = function ($id) { return (new Core_Model_DbTable_User())->getById($id); };

		$this->como($jefe);
		$this->assertTrue(Core_Model_Permisos::puedeOtorgar('solicitud.completar'));
		$this->assertFalse(Core_Model_Permisos::puedeOtorgar('solicitud.ver_todas'));
		$this->assertTrue(Core_Model_Permisos::puedeEditarUsuario($u($propio)));
		$this->assertFalse(Core_Model_Permisos::puedeEditarUsuario($u($otro)), 'otra empresa');
		$rol = function ($c) { return $this->uno('SELECT rol_id FROM rol WHERE rol_codigo = ?', array($c)); };
		$this->assertTrue(Core_Model_Permisos::puedeOtorgarRol($rol('proveedor')));
		$this->assertFalse(Core_Model_Permisos::puedeOtorgarRol($rol('superadmin')));
		$this->como($jefeOpain);
		$this->assertFalse(Core_Model_Permisos::puedeEditarUsuario($u($super)), 'tiene mas permisos');
		$this->como($super);
		$this->assertTrue(Core_Model_Permisos::puedeOtorgarRol($rol('aprobador')));
	}

	public function testSiempreQuedaUnSuperadministrador()
	{
		$this->db->execute('DELETE FROM user_rol');
		$s = $this->como($this->usuario($this->opain, array('superadmin')));
		Core_Model_Permisos::exigirSuperadministrador();
		$this->db->execute('UPDATE user SET user_state = 2 WHERE user_id = ?', array($s));
		$this->rechaza(fn() => Core_Model_Permisos::exigirSuperadministrador(), 'al menos un superadministrador');
	}

	public function testLaSesionCaeAlDesactivarLaEmpresaOCambiarLaClave()
	{
		$e = $this->empresa();
		$u = $this->como($this->usuario($e, array('proveedor')));
		$this->assertNotNull(Core_Model_Sesion::usuario());
		$this->db->execute('UPDATE empresa SET empresa_estado = 2 WHERE empresa_id = ?', array($e));
		Core_Model_Sesion::reiniciar();
		$this->assertNull(Core_Model_Sesion::usuario());
		$this->db->execute('UPDATE empresa SET empresa_estado = 1 WHERE empresa_id = ?', array($e));
		(new Core_Model_DbTable_User())->changePassword($u, 'Nueva1234');
		Core_Model_Sesion::reiniciar();
		$this->assertNull(Core_Model_Sesion::usuario());
	}
}
