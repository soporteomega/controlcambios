<?php

use Core_Model_Comite as Comite;
use Core_Model_Solicitud_Flujo as Flujo;

class ComiteTest extends CasoSolicitud
{
	private const CORREGIR = array('riesgos_sec' => 'Faltan riesgos');

	/** Decide la persona del cargo numero $n. */
	private function decide($id, $n, $decision, $numero = '7', $comentario = 'porque sí')
	{
		$cargo = array_keys($this->votan)[$n];
		$this->como($this->votan[$cargo]);
		Comite::decidir($id, $cargo, $decision, $comentario, $decision === 'observar' ? self::CORREGIR : array(), $numero);
	}

	private function sesionDe($id)
	{
		return (int) $this->uno('SELECT item_sesion FROM sesion_item WHERE item_solicitud = ? ORDER BY item_id DESC LIMIT 1', array($id));
	}

	public function testUnSoloCargoApruebaYSeLlegaAlCierre()
	{
		$id = $this->en('en_comite');
		$this->decide($id, 2, 'aprobar');
		$this->assertSame('aprobada', $this->estado($id));
		$this->assertNotNull($this->uno('SELECT solicitud_decidida FROM solicitud WHERE solicitud_id = ?', array($id)));
		$this->rechaza(fn() => $this->decide($id, 0, 'observar'), 'Ya la decidió');
		$this->assertSame('aprobada', $this->estado($id));
		$this->assertSame(1, (int) $this->uno('SELECT COUNT(*) FROM aprobacion INNER JOIN sesion_item ON item_id = aprobacion_item WHERE item_solicitud = ?', array($id)));

		$this->como($this->a1);
		$hora = fn($t) => date('Y-m-d\TH:i', strtotime($t));
		$this->rechaza(fn() => Flujo::ejecutar($id, array('resultado' => 'revertida', 'inicio' => $hora('-2 hours'), 'fin' => $hora('-1 hour'), 'nota' => '')), 'revirtió');
		Flujo::ejecutar($id, array('resultado' => 'exitosa', 'inicio' => $hora('-2 hours'), 'fin' => $hora('-1 hour'), 'nota' => ''));
		$this->rechaza(fn() => Flujo::cerrar($id, '', true), 'no está disponible');
		$this->como($this->sol);
		Flujo::cerrar($id, '', true);
		$this->assertSame('cerrada', $this->estado($id));
	}

	public function testDevolverEsInmediatoYVuelveComoRevisionNuevaInclusoEnLaMismaSesion()
	{
		$id = $this->en('en_comite');
		$this->rechaza(fn() => $this->decide($id, 0, 'rechazar'), 'Elija su decisión');
		$this->decide($id, 1, 'observar');
		$this->assertSame('con_observaciones', $this->estado($id));
		$this->assertSame('riesgos_sec', $this->uno('SELECT GROUP_CONCAT(solsec_clave) FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_abierta = 1', array($id)));
		$this->rechaza(fn() => $this->decide($id, 0, 'aprobar'), 'Ya la decidió');
		$this->como($this->a1);
		Flujo::enviar($id);
		$this->firmar($id);
		$this->assertSame(2, (int) $this->uno('SELECT solicitud_revision FROM solicitud WHERE solicitud_id = ?', array($id)));
		$this->decide($id, 0, 'aprobar');
		$this->assertSame('aprobada', $this->estado($id));
		$this->assertSame(2, (int) $this->uno('SELECT COUNT(*) FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ?', array($this->sesionDe($id), $id)));
		$this->assertSame('aprobada', Comite::historial($id)[0]->item_resultado, 'la última primero');
	}

	public function testNadieDecidePorOtroCargoNiSinPermiso()
	{
		$id = $this->en('en_comite');
		list($c1, $c2) = array_keys($this->votan);
		$this->como($this->votan[$c1]);
		$this->assertTrue(Flujo::puede('decidir', Core_Model_Alcance::solicitud($id)));
		$this->rechaza(fn() => Comite::decidir($id, $c2, 'aprobar', '', array(), '1'), 'No le corresponde');
		$this->rechaza(fn() => Comite::decidir($id, $c1, 'observar', 'x', array('tecnologia' => 'no se señala'), '1'), 'Señale');
		foreach (array($this->sol, $this->sec) as $otro) {
			$this->como($otro);
			$this->assertFalse(Flujo::puede('decidir', Core_Model_Alcance::solicitud($id)));
			$this->rechaza(fn() => Comite::decidir($id, $c1, 'aprobar', '', array(), '1'), 'No le corresponde');
		}
		// Un cargo que ya no puede decidir
		$this->db->execute('UPDATE comite_cargo SET cargo_requerido = 0 WHERE cargo_id = ?', array($c2));
		$this->rechaza(fn() => $this->decide($id, 1, 'aprobar'), 'No le corresponde');
		$this->assertSame('en_comite', $this->estado($id));
	}

	public function testElSuplenteTambienDecide()
	{
		$id = $this->en('en_comite');
		$c = array_key_first($this->votan);
		$sup = $this->usuario($this->opain, array('aprobador'));
		$this->db->execute('UPDATE comite_cargo SET cargo_suplente = ? WHERE cargo_id = ?', array($sup, $c));
		$this->como($sup);
		$this->assertContains($id, array_map(fn($s) => (int) $s->solicitud_id, Comite::porDecidir()));
		Comite::decidir($id, $c, 'aprobar', '', array(), '1');
		$this->assertSame('aprobada', $this->estado($id));
		$this->assertNotContains($id, array_map(fn($s) => (int) $s->solicitud_id, Comite::porDecidir()));
	}

	public function testNoSeApruebaSinLaSeccionDeTecnologiaPeroSiSePuedeDevolver()
	{
		$id = $this->en('en_comite');
		$this->db->execute("UPDATE solicitud_seccion SET solsec_respuestas = '{}' WHERE solsec_solicitud = ? AND solsec_clave = 'tecnologia'", array($id));
		$this->rechaza(fn() => $this->decide($id, 0, 'aprobar'), 'el secretario debe completar');
		$this->como($this->sec);
		$v = $this->uno("SELECT solsec_version FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = 'tecnologia'", array($id));
		Flujo::guardarSeccion($id, 'tecnologia', array('prioridad' => 'alta', 'tipo_cambio' => 'emergencia', 'resp_nombre' => 'Luis'), $v);
		$this->decide($id, 0, 'aprobar');
		$this->assertSame('aprobada', $this->estado($id));
	}

	public function testLaSesionAgrupaPorNumeroSugiereLaUltimaYSePuedeCorregir()
	{
		$a = $this->en('en_comite');
		$b = $this->en('en_comite');
		$comite = $this->uno('SELECT MIN(comite_id) FROM comite');
		foreach (array('', '0', '-3', '1.5', 'abc', '99999999') as $malo) {
			$this->rechaza(fn() => $this->decide($a, 0, 'aprobar', $malo), 'número de la sesión');
		}
		$this->decide($a, 0, 'aprobar', '901');
		$this->assertSame(901, Comite::ultimoNumero($comite));
		$this->decide($b, 1, 'observar', '901');
		$se = $this->sesionDe($a);
		$this->assertSame($se, $this->sesionDe($b));
		$this->assertCount(2, Comite::decididas($se));
		$this->assertStringStartsWith('%PDF', Core_Model_Exportar_Pdf::acta(Comite::sesion($se)));

		$item = $this->uno('SELECT item_id FROM sesion_item WHERE item_solicitud = ?', array($b));
		$this->rechaza(fn() => Comite::mover($se, $item, '902'), 'permiso');
		$this->rechaza(fn() => Comite::notas($se, 'x'), 'permiso');
		$this->como($this->sec);
		Comite::notas($se, 'Asistieron todos');
		$otra = Comite::mover($se, $item, '902');
		$this->assertNotSame($se, $otra);
		$this->assertSame(array(902, 'Asistieron todos'), array((int) Comite::sesion($otra)->sesion_numero, Comite::sesion($se)->sesion_notas));
		$this->assertSame($se, Comite::mover($otra, $item, '901'));
		$this->assertNull(Comite::sesion($otra), 'la sesión equivocada desaparece');
	}

	public function testQuienAsisteVeLoQueEstaEnComiteYLoDecidido()
	{
		$id = $this->en('en_comite');
		$asiste = $this->usuario($this->opain, array('asistente'));
		$this->como($asiste);
		$this->assertNull(Core_Model_Alcance::solicitud($id), 'todavía no es del comité');
		$this->db->execute('INSERT INTO comite_miembro SELECT MIN(comite_id), ? FROM comite', array($asiste));
		$this->assertNotNull(Core_Model_Alcance::solicitud($id));
		Flujo::comentar($id, 'Una duda');
		$this->decide($id, 0, 'aprobar');
		$this->como($asiste);
		$this->assertNotNull(Core_Model_Alcance::solicitud($id));
		$this->assertNotNull(Comite::sesion($this->sesionDe($id)));
	}

	/** El comite es interno de OPAIN: la empresa solo conoce el estado. */
	public function testElProveedorNoSabeNadaDelComite()
	{
		$x = $this->usuario($this->a, array('proveedor', 'asistente', 'admin_empresa'));
		$this->db->execute('INSERT IGNORE INTO user_permiso VALUES (?, ?, ?, NULL, NOW())', array($x, 'comite.asistir', 'agregado'));
		$this->db->execute('INSERT INTO comite_miembro SELECT MIN(comite_id), ? FROM comite', array($x));
		$id = $this->en('en_comite');
		$this->como($x);
		$this->assertFalse(Core_Model_Permisos::puede('comite.asistir'));
		$this->assertSame(array(), Comite::sesiones());
		$this->assertSame(array(), Comite::porDecidir());
		$this->assertSame('En revisión de OPAIN', Core_Model_Solicitud_Estados::info($this->estado($id))['nombre']);
		$this->assertSame(array('revision_opain' => 1), Core_Model_Solicitud_Consulta::porEstado());
		$this->assertSame(1, Core_Model_Solicitud_Consulta::contar(array('estado' => 'revision_opain')));
		$this->assertArrayNotHasKey('en_comite', Core_Model_Solicitud_Estados::lista());

		$this->como($this->sec);
		Flujo::comentar($id, 'Dudas del comité', true);
		$this->assertSame(1, (int) $this->uno('SELECT comentario_interno FROM comentario WHERE comentario_solicitud = ?', array($id)), 'el secretario no le escribe al proveedor');
		$this->decide($id, 1, 'observar');
		$this->como($x);
		$e = new Core_Model_Solicitud_Expediente(Core_Model_Alcance::solicitud($id));
		$this->assertSame('Revisión de OPAIN', $e->observaciones[0]->observacion_origen);
		$this->assertSame('Faltan riesgos', $e->observaciones[0]->observacion_texto);
		$this->assertArrayNotHasKey('tecnologia', $e->visibles());
		$this->assertArrayNotHasKey('prioridad', $e->valores);
		$this->assertSame(array(), Comite::historial($id));
		$this->assertSame(0, (int) $this->uno("SELECT COUNT(*) FROM notificacion WHERE notificacion_user IN (?, ?) AND CONCAT(notificacion_titulo, notificacion_texto) LIKE '%comité%'", array($this->a1, $x)));
	}

	public function testElResultadoLeLlegaAlProveedorSinDetalleYSuDocumentoTampocoLoTrae()
	{
		$id = $this->en('en_comite');
		$this->decide($id, 0, 'aprobar', '903');
		$a = $this->db->execute('SELECT * FROM notificacion WHERE notificacion_user = ? ORDER BY notificacion_id DESC LIMIT 1', array($this->a1))->fetchAsObject()[0];
		$this->assertStringEndsWith(': Aprobada', $a->notificacion_titulo);
		$this->assertDoesNotMatchRegularExpression('/comité|porque sí/iu', $a->notificacion_texto);
		$this->assertStringContainsString('porque sí', $this->uno("SELECT notificacion_texto FROM notificacion WHERE notificacion_user = ? AND notificacion_titulo LIKE '%por el comité'", array($this->sol)));
		$this->como($this->a1);
		$d = new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id));
		foreach (array('_sesion', '_cargo.1', '_observaciones', '_aprobada=si', '_aprobada=no', 'prioridad') as $m) {
			$this->assertSame('', (string) $d->valor($m), $m);
		}
		$this->assertNotSame('', $d->valor('_firma_nombre'));
		$this->assertArrayNotHasKey('tecnologia', $d->secciones);
		$this->como($this->sec);
		$d = new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id));
		$this->assertSame(array('903', 'X', '', 'media'), array($d->valor('_sesion'), $d->valor('_aprobada=si'), $d->valor('_aprobada=no'), $d->valores['prioridad']));
		$this->assertNotSame('', $d->valor('_cargo.1'));
		$this->assertSame('', $d->valor('_cargo.2'), 'quien no decidió queda en blanco');
	}
}
