<?php

use Core_Model_Zona as Zona;

class ZonaTest extends CasoSolicitud
{
	public function testLasRutasDelTramiteCambianYLasDemasNo()
	{
		$this->assertSame('/administracion/solicitud/ver?id=x', Zona::ruta('/page/solicitud/ver?id=x', Zona::OPAIN));
		$this->assertSame('/page/sesiones', Zona::ruta('/administracion/sesiones', Zona::PROVEEDOR));
		$this->assertSame('/administracion/inicio?a=/page/inicio', Zona::ruta('/page/inicio?a=/page/inicio', Zona::OPAIN));
		foreach (array('/page/acceso/clave?code=1', '/administracion/solicitudes', '/page/equipo', '') as $r) {
			$this->assertSame($r, Zona::ruta($r, Zona::OPAIN));
		}
	}

	public function testCadaPersonaRecibeElAvisoConElEnlaceDeSuZona()
	{
		Core_Model_Correo::avisar(array($this->sol, $this->a1), 'T', 't', '/page/solicitud/ver?id=1');
		$ruta = fn($u) => $this->uno('SELECT notificacion_ruta FROM notificacion WHERE notificacion_user = ? ORDER BY notificacion_id DESC LIMIT 1', array($u));
		$this->assertSame('/administracion/solicitud/ver?id=1', $ruta($this->sol));
		$this->assertSame('/page/solicitud/ver?id=1', $ruta($this->a1));
	}

	public function testAlIngresarCadaQuienLlegaASuZona()
	{
		foreach (array($this->sol, $this->sec) as $u) {
			$this->como($u);
			$this->assertSame('/administracion/inicio', Core_Model_Sesion::inicio());
		}
		$this->como($this->usuario($this->opain, array('superadmin')));
		$this->assertSame('/administracion/tablero', Core_Model_Sesion::inicio());
		$this->como($this->aAdmin);
		$this->assertSame('/page/inicio', Core_Model_Sesion::inicio());
	}

	public function testTrasVencerLaSesionSoloSuDuenoVuelveALaPagina()
	{
		$vencer = function ($u, $pagina) {
			$this->como($u);
			$_SESSION['tiempo'] = 0;
			Core_Model_Sesion::reiniciar();
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$_SERVER['REQUEST_URI'] = $pagina;
			Core_Model_Sesion::guardarVolver();
		};
		// La misma persona vuelve a donde estaba.
		$vencer($this->sol, '/administracion/solicitud/ver?id=7');
		$this->como($this->sol);
		$this->assertSame('/administracion/solicitud/ver?id=7', Core_Model_Sesion::tomarVolver());
		// Otra persona, aunque sea de la misma zona, va a su inicio.
		$vencer($this->sol, '/administracion/solicitud/ver?id=7');
		$this->como($this->sec);
		$this->assertSame('/administracion/inicio', Core_Model_Sesion::tomarVolver());
		// Sin sesion previa (un enlace de correo) se respeta, pero en su zona.
		$vencer(0, '/administracion/solicitud/ver?id=7');
		$this->como($this->aAdmin);
		$this->assertSame('/page/solicitud/ver?id=7', Core_Model_Sesion::tomarVolver());
		$vencer(0, '/administracion/usuarios');
		$this->como($this->aAdmin);
		$this->assertSame('/page/inicio', Core_Model_Sesion::tomarVolver());
	}

	public function testElEquipoSoloMuestraYOfreceLoPropio()
	{
		$this->como($this->aAdmin);
		list($total, $leer) = Core_Model_Cuentas::buscar($this->a);
		$this->assertEquals(3, $total);
		foreach ($leer(0) as $u) {
			$this->assertEquals($this->a, $u->user_empresa_id);
		}
		foreach (Core_Model_Cuentas::rolesOtorgables() as $r) {
			$this->assertSame('todos', $r->rol_ambito);
		}
	}
}
