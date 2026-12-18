<?php

class CuentasTest extends Caso
{
	private function datos($empresa, $correo, $mas = array())
	{
		return $mas + array('user_empresa_id' => $empresa, 'user_names' => 'Ana', 'user_email' => $correo, 'user_user' => $correo, 'user_state' => 1);
	}

	private function rol($c)
	{
		return (int) $this->uno('SELECT rol_id FROM rol WHERE rol_codigo = ?', array($c));
	}

	public function testInvitarEmpresaCreaSuCuentaPrincipal()
	{
		$this->como($this->usuario($this->opain, array('superadmin')));
		list($e, $u) = Core_Model_Cuentas::crearEmpresa(array('empresa_nombre' => 'Nueva', 'empresa_nit' => '900', 'empresa_correo' => '', 'empresa_telefono' => '', 'empresa_estado' => 1), array('nombre' => 'Ana', 'correo' => 'ana@nueva.co'));
		$this->assertEqualsCanonicalizing(array('Administrador de empresa', 'Proveedor'), array_values(Core_Model_Cuentas::rolesDe($u)));
		$this->como($u);
		$otro = Core_Model_Cuentas::guardarUsuario(0, $this->datos($e, 'b@nueva.co'), array($this->rol('proveedor')));
		$this->assertEquals($e, $this->uno('SELECT user_empresa_id FROM user WHERE user_id = ?', array($otro)));
		$this->rechaza(fn() => Core_Model_Cuentas::guardarUsuario(0, $this->datos($this->opain, 'c@nueva.co'), array()), 'esa empresa');
		$this->rechaza(fn() => Core_Model_Cuentas::ajustarPermisos($otro, array('auditoria.ver' => 'agregado')), 'exclusivo de OPAIN');
		Core_Model_Cuentas::guardarUsuario(0, $this->datos($e, 'd@nueva.co'), array($this->rol('superadmin')));
		$this->assertSame(array(), Core_Model_Cuentas::rolesDe($this->uno("SELECT user_id FROM user WHERE user_user = 'd@nueva.co'")), 'el rol de OPAIN se ignora');
	}

	public function testNoSePuedeEditarCuentaAjenaNiQuitarElUltimoSuperadministrador()
	{
		$this->db->execute('DELETE FROM user_rol');
		$s = $this->usuario($this->opain, array('superadmin'));
		$e = $this->empresa();
		$this->como($this->usuario($e, array('admin_empresa')));
		$this->rechaza(fn() => Core_Model_Cuentas::guardarUsuario($s, $this->datos($e, 'x@x.co'), array()), 'No puede modificar');
		$this->como($s);
		$this->rechaza(fn() => Core_Model_Cuentas::guardarUsuario($s, $this->datos($this->opain, 's@x.co'), array()), 'al menos un superadministrador');
	}

	public function testLaPlantillaDeSuperadministradorNoSePuedeVaciar()
	{
		$this->db->execute('DELETE FROM user_rol');
		$this->como($this->usuario($this->opain, array('superadmin')));
		$this->rechaza(fn() => Core_Model_Cuentas::guardarRol($this->rol('superadmin'), array('auditoria.ver')), 'al menos un superadministrador');
	}
}
