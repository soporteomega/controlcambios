<?php

use Core_Model_Solicitud_Flujo as Flujo;

/** Solicitudes que inicia un proveedor (historia 3.9). */
class ProveedorIniciaTest extends CasoSolicitud
{
	const SUYAS = array('general', 'ventana', 'justificacion', 'planes', 'riesgos_sec', 'entregables_sec');

	private function inicia(array $cambios = array())
	{
		return Flujo::crear($cambios + array('titulo' => 'Propuesta', 'encargo' => 'Cambiar el enlace', 'ticket' => 'T-1', 'empresa' => 0, 'persona' => $this->sol, 'version' => $this->version()));
	}

	private function enviada()
	{
		$this->como($this->a1);
		$id = $this->inicia();
		$this->llenar($id, self::SUYAS);
		Flujo::enviar($id);
		return $id;
	}

	private function fila($id)
	{
		return $this->db->execute('SELECT * FROM solicitud WHERE solicitud_id = ?', array($id))->fetchAsObject()[0];
	}

	private function seccion1($id)
	{
		return json_decode($this->uno("SELECT solsec_respuestas FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = 'solicitante'", array($id)), true);
	}

	/** Quienes recibieron avisos de esta solicitud desde la ultima vez que se pregunto. */
	private function avisados($id)
	{
		$codigo = $this->fila($id)->solicitud_codigo;
		$r = array_map(fn($f) => (int) $f->notificacion_user, $this->db->execute('SELECT notificacion_user FROM notificacion WHERE notificacion_titulo LIKE ? ORDER BY notificacion_user', array("$codigo:%"))->fetchAsObject());
		$this->db->execute('DELETE FROM notificacion WHERE notificacion_titulo LIKE ?', array("$codigo:%"));
		return $r;
	}

	public function testCaminoCompletoYSusAvisos()
	{
		$this->como($this->a1);
		$id = $this->inicia(array('empresa' => $this->b));
		$s = $this->fila($id);
		$this->assertSame('borrador', $s->solicitud_estado);
		$this->assertEquals(array($this->a, $this->a1, $this->a1, $this->sol, ''), array($s->solicitud_empresa, $s->solicitud_iniciador, $s->solicitud_responsable, $s->solicitud_solicitante, $s->solicitud_ticket), 'la empresa y el ticket del formulario se ignoran');
		$this->rechaza(fn() => Flujo::enviar($id), 'Todavía no');
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'solicitante', array(), 0), 'no está disponible');
		$this->assertArrayHasKey('Para completar', Core_Model_Solicitud_Consulta::pendientes());
		$this->llenar($id, self::SUYAS);
		$this->assertSame(array(), $this->avisados($id), 'crear y llenar no avisa');

		Flujo::enviar($id);
		$this->assertSame('revision_opain', $this->estado($id));
		$this->assertNotNull($this->fila($id)->solicitud_asignada);
		$this->assertSame(array($this->sol), $this->avisados($id));
		$this->rechaza(fn() => Flujo::enviar($id), 'no está pendiente');
		$this->rechaza(fn() => Flujo::cancelar($id, 'x'), 'no está disponible');

		$this->como($this->sol);
		$this->assertArrayHasKey('Por revisar y firmar', Core_Model_Solicitud_Consulta::pendientes());
		$this->assertSame('Persona', strtok($this->seccion1($id)['sol_nombre'], ' '), 'precargada del perfil');
		$this->rechaza(fn() => $this->firmar($id), 'Antes de firmar, complete');
		$this->llenar($id, array('solicitante'));
		$this->firmar($id);
		$this->assertSame('en_comite', $this->estado($id));
		$this->assertEqualsCanonicalizing(array_values($this->votan), $this->avisados($id));
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'solicitante', array(), 9), 'no está disponible');
		$v = json_decode($this->uno('SELECT revision_contenido FROM solicitud_revision WHERE revision_solicitud = ?', array($id)), true)['valores'];
		$this->assertSame('Ana Ruiz', $v['sol_nombre']);

		$cargo = array_key_first($this->votan);
		$this->como($this->votan[$cargo]);
		Core_Model_Comite::decidir($id, $cargo, 'aprobar', '', array(), '1');
		$this->assertSame('aprobada', $this->estado($id));
		$this->assertEqualsCanonicalizing(array($this->sol, $this->a1), $this->avisados($id));
	}

	public function testQuienPuedeIniciarYAQuien()
	{
		$this->como($this->aAdmin);
		$this->assertGreaterThan(0, $this->inicia());
		$this->como($this->a1);
		$super = $this->usuario($this->opain, array('superadmin'));
		$inactiva = $this->usuario($this->opain, array('solicitante'));
		$this->db->execute('UPDATE user SET user_state = 0 WHERE user_id = ?', array($inactiva));
		foreach (array($this->b1, $this->sec, $super, $inactiva, 0) as $persona) {
			$this->assertArrayHasKey('persona', $this->rechaza(fn() => $this->inicia(array('persona' => $persona)))->campos);
		}
		foreach (array('solicitud.iniciar', 'solicitud.completar') as $permiso) {
			$u = $this->usuario($this->a, array('proveedor'));
			$this->db->execute("INSERT INTO user_permiso (userper_user, userper_permiso, userper_efecto, userper_fecha) VALUES (?, ?, 'quitado', NOW())", array($u, $permiso));
			$this->como($u);
			$this->rechaza(fn() => $this->inicia(), 'No tiene permiso');
		}
	}

	public function testElBorradorSoloLoVeSuEmpresa()
	{
		$this->como($this->a1);
		$id = $this->inicia();
		$super = $this->usuario($this->opain, array('superadmin'));
		$oculta = function () use ($id, $super) {
			foreach (array($this->sol, $this->sec, $super, $this->b1) as $u) {
				$this->como($u);
				$this->assertNull(Core_Model_Alcance::solicitud($id));
			}
		};
		$oculta();
		$this->como($this->a2);
		$this->assertNotNull(Core_Model_Alcance::solicitud($id));
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'general', array(), 0), 'no está disponible');
		$this->rechaza(fn() => Flujo::enviar($id), 'No tiene secciones');
		$this->rechaza(fn() => Flujo::cancelar($id, 'x'), 'no está disponible');
		$this->como($this->aAdmin);
		Flujo::reasignar($id, $this->a2);
		$this->assertSame('borrador', $this->estado($id));
		$this->assertSame(array($this->a2), $this->avisados($id));
		$this->como($this->a2);
		Flujo::cancelar($id, 'ya no va');
		$this->assertSame('cancelada', $this->estado($id));
		$this->assertSame(array(), $this->avisados($id));
		$oculta();
	}

	public function testElBorradorDeOpainNoSePuedeSaltarAlProveedor()
	{
		$id = $this->nueva();
		$this->rechaza(fn() => Flujo::enviar($id), 'no está pendiente');
		$this->assertSame('borrador', $this->estado($id));
	}

	public function testDevueltaSinLlenarLaParteDeOpainVuelveARevision()
	{
		$id = $this->enviada();
		$this->avisados($id);
		$this->como($this->sol);
		$this->rechaza(fn() => Flujo::devolver($id, array('solicitante' => 'x')), 'corríjala directamente');
		Flujo::devolver($id, array('general' => 'Falta el alcance'));
		$this->assertEqualsCanonicalizing(array($this->sol, $this->a1), $this->avisados($id));
		$this->como($this->a1);
		Flujo::enviar($id);
		$this->assertSame('revision_opain', $this->estado($id));
		$this->assertSame(array($this->sol), $this->avisados($id));
		$this->llenarComoOpain($id);
		$this->firmar($id);
		// El comite si puede pedirle a OPAIN que corrija su parte.
		$cargo = array_key_first($this->votan);
		$this->como($this->votan[$cargo]);
		Core_Model_Comite::decidir($id, $cargo, 'observar', '', array('solicitante' => 'Otro jefe'), '1');
		$this->como($this->sol);
		Flujo::enviar($id);
		$this->assertSame('revision_opain', $this->estado($id));
		$this->firmar($id);
		$this->assertSame('en_comite', $this->estado($id));
	}

	private function llenarComoOpain($id)
	{
		$this->como($this->sol);
		$this->llenar($id, array('solicitante'));
	}

	public function testSePuedeCambiarLaPersonaAlEnviarYPasarlaDespues()
	{
		$otra = $this->usuario($this->opain, array('solicitante'));
		$this->como($this->a1);
		$id = $this->inicia();
		$this->llenar($id, self::SUYAS);
		$this->rechaza(fn() => Flujo::enviar($id, $this->b1), 'de la lista');
		$this->db->execute('UPDATE user SET user_state = 0 WHERE user_id = ?', array($this->sol));
		$this->rechaza(fn() => Flujo::enviar($id), 'de la lista');
		$this->assertSame('borrador', $this->estado($id));
		$this->db->execute('UPDATE user SET user_state = 1 WHERE user_id = ?', array($this->sol));
		Flujo::enviar($id, $otra);
		$this->assertSame(array($otra), $this->avisados($id));
		$this->rechaza(fn() => Flujo::transferir($id, $this->sol), 'no está disponible');

		$this->como($this->sol);
		$this->assertNull(Core_Model_Alcance::solicitud($id));
		$this->como($otra);
		$this->llenar($id, array('solicitante'));
		$this->rechaza(fn() => Flujo::transferir($id, $otra), 'ya la tiene');
		Flujo::transferir($id, $this->sol);
		$this->assertSame(array($this->sol), $this->avisados($id));
		$this->assertNull(Core_Model_Alcance::solicitud($id));
		$r = $this->seccion1($id);
		$this->assertSame($this->uno('SELECT user_names FROM user WHERE user_id = ?', array($this->sol)), $r['sol_nombre']);
		$this->assertArrayNotHasKey('sol_identificacion', $r, 'no queda la cédula de la persona anterior');
		$this->assertSame('Infraestructura', $r['sol_jefatura'], 'lo que no es del perfil se conserva');
	}

	public function testLoQueIniciaOpainNoSePasaAOtraPersona()
	{
		$id = $this->en('revision_opain');
		$otra = $this->usuario($this->opain, array('solicitante'));
		$this->como($this->sol);
		$this->rechaza(fn() => Flujo::transferir($id, $otra), 'no está disponible');
	}
}
