<?php

use Core_Model_Comite as Comite;

class ComiteTest extends CasoSolicitud
{
	private $comite;
	private $votan = array();

	private function sesion(array $ids)
	{
		$this->comite = $this->uno('SELECT MIN(comite_id) FROM comite');
		foreach ($this->db->execute('SELECT cargo_id FROM comite_cargo WHERE cargo_comite = ?', array($this->comite))->fetchAsObject() as $c) {
			$u = $this->usuario($this->opain, array('aprobador'));
			$this->votan[$c->cargo_id] = $u;
			$this->db->execute('UPDATE comite_cargo SET cargo_titular = ? WHERE cargo_id = ?', array($u, $c->cargo_id));
		}
		$this->como($this->sec);
		$se = Comite::guardarSesion(0, array('comite' => $this->comite, 'tipo' => 'ordinaria', 'fecha' => date('Y-m-d\TH:i', strtotime('+1 day')), 'lugar' => ''));
		Comite::agregar($se, $ids);
		Comite::convocar($se);
		Comite::iniciar($se);
		return $se;
	}

	private function item($se, $id)
	{
		return $this->uno('SELECT item_id FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ?', array($se, $id));
	}

	private function votar($se, $item, array $decisiones)
	{
		foreach (array_keys($this->votan) as $n => $cargo) {
			if (isset($decisiones[$n])) {
				$this->como($this->votan[$cargo]);
				Comite::decidir($se, $item, $cargo, $decisiones[$n], 'porque sí', $decisiones[$n] === 'observar' ? array('riesgos_sec' => 'Faltan riesgos') : array());
			}
		}
		$this->como($this->sec);
	}

	private function tecnologia($id)
	{
		Core_Model_Solicitud_Flujo::guardarSeccion($id, 'tecnologia', array('prioridad' => 'media', 'tipo_cambio' => 'estandar'), 0);
	}

	public function testTodosApruebanYSeLlegaAlCierre()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		$this->votar($se, $i, array('aprobar', 'aprobar', 'aprobar'));
		$this->rechaza(fn() => Comite::cerrarItem($se, $i, false, ''), 'Falta la decisión');
		$this->votar($se, $i, array(3 => 'aprobar'));
		$this->rechaza(fn() => Comite::cerrarItem($se, $i, false, ''), 'complete');
		$this->rechaza(fn() => Comite::cerrarSesion($se), 'decisiones completas');
		$this->tecnologia($id);
		Comite::cerrarItem($se, $i, false, '');
		$this->assertSame('aprobada', $this->estado($id));
		$this->como(reset($this->votan));
		$this->rechaza(fn() => Comite::decidir($se, $i, key($this->votan), 'observar', 'x'), 'ya se cerró');
		$this->como($this->sec);
		Comite::cerrarSesion($se);

		$this->como($this->a1);
		$hora = fn($t) => date('Y-m-d\TH:i', strtotime($t));
		$this->rechaza(fn() => Core_Model_Solicitud_Flujo::ejecutar($id, array('resultado' => 'revertida', 'inicio' => $hora('-2 hours'), 'fin' => $hora('-1 hour'), 'nota' => '')), 'revirtió');
		Core_Model_Solicitud_Flujo::ejecutar($id, array('resultado' => 'exitosa', 'inicio' => $hora('-2 hours'), 'fin' => $hora('-1 hour'), 'nota' => ''));
		$this->rechaza(fn() => Core_Model_Solicitud_Flujo::cerrar($id, '', true), 'no está disponible');
		$this->como($this->sol);
		Core_Model_Solicitud_Flujo::cerrar($id, '', true);
		$this->assertSame('cerrada', $this->estado($id));
	}

	public function testNoHayRechazoYSeEsperaATodosParaDevolver()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		$this->rechaza(fn() => $this->votar($se, $i, array('rechazar')), 'Elija su decisión');
		$this->votar($se, $i, array('observar', 'aprobar'));
		$this->rechaza(fn() => Comite::cerrarItem($se, $i, false, ''), 'Falta la decisión');
		$this->votar($se, $i, array(2 => 'aprobar', 3 => 'observar'));
		Comite::cerrarItem($se, $i, false, '');
		$this->assertSame('con_observaciones', $this->estado($id));
		$this->assertSame(2, (int) $this->uno('SELECT COUNT(*) FROM observacion WHERE observacion_solicitud = ?', array($id)));
	}

	public function testObservarReabreSoloLoSenaladoYVuelveComoRevisionNueva()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		$this->votar($se, $i, array('aprobar', 'observar', 'aprobar', 'aprobar'));
		Comite::cerrarItem($se, $i, false, '');
		$this->assertSame('con_observaciones', $this->estado($id));
		$this->assertSame('riesgos_sec', $this->uno('SELECT GROUP_CONCAT(solsec_clave) FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_abierta = 1', array($id)));
		$this->como($this->a1);
		Core_Model_Solicitud_Flujo::enviar($id);
		$this->como($this->sol);
		Core_Model_Solicitud_Flujo::firmar($id, 'Ana', 'Solicitante', true);
		$this->assertSame(2, (int) $this->uno('SELECT solicitud_revision FROM solicitud WHERE solicitud_id = ?', array($id)));
		$this->como($this->sec);
		$otra = Comite::guardarSesion(0, array('comite' => $this->comite, 'tipo' => 'extraordinaria', 'fecha' => date('Y-m-d\TH:i'), 'lugar' => ''));
		Comite::agregar($otra, array($id));
		$this->assertNull(Comite::resultado(Comite::cargosDe($this->item($otra, $id))), 'las aprobaciones empiezan en cero');
	}

	public function testNadieDecidePorOtroCargo()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		list($c1, $c2) = array_keys($this->votan);
		$this->como($this->votan[$c1]);
		$this->rechaza(fn() => Comite::decidir($se, $i, $c2, 'aprobar', ''), 'No le corresponde');
		$this->rechaza(fn() => Comite::decidir($se, $i, $c1, 'observar', 'x'), 'Señale');
		$this->rechaza(fn() => Comite::cerrarItem($se, $i, false, ''), 'permiso');
		Comite::decidir($se, $i, $c1, 'aprobar', '');
		$sup = $this->usuario($this->opain, array('aprobador'));
		$this->db->execute('UPDATE comite_cargo SET cargo_suplente = ? WHERE cargo_id = ?', array($sup, $c1));
		$this->como($sup);
		$this->rechaza(fn() => Comite::decidir($se, $i, $c1, 'observar', 'x'), 'No le corresponde');
		$this->como($this->sol);
		$this->rechaza(fn() => Comite::decidir($se, $i, $c1, 'aprobar', ''), 'permiso');
	}

	public function testAlTerminarLoPendienteQuedaAplazado()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		Comite::cerrarSesion($se);
		$this->assertSame('lista_comite', $this->estado($id));
	}

	public function testLaPresentaQuienLaLlevaEnOpainYRecibeElAviso()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$this->assertSame($this->uno('SELECT user_names FROM user WHERE user_id = ?', array($this->sol)), $this->uno('SELECT item_presentador FROM sesion_item WHERE item_sesion = ?', array($se)));
		$this->assertSame(1, (int) $this->uno("SELECT COUNT(*) FROM notificacion WHERE notificacion_user = ? AND notificacion_titulo LIKE '%Va a una sesión del comité'", array($this->sol)));
	}

	/** El comite es interno de OPAIN: la empresa solo conoce el estado. */
	public function testElProveedorNoSabeNadaDelComite()
	{
		$id = $this->en('lista_comite');
		$x = $this->usuario($this->a, array('proveedor', 'asistente', 'admin_empresa'));
		$this->db->execute('INSERT IGNORE INTO user_permiso VALUES (?, ?, ?, NULL, NOW())', array($x, 'comite.asistir', 'agregado'));
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		$this->db->execute('INSERT INTO comite_miembro VALUES (?, ?)', array($this->comite, $x));
		$this->como($x);
		$this->assertFalse(Core_Model_Permisos::puede('comite.asistir'));
		$this->assertNull(Comite::sesion($se));
		$this->assertSame(array(), Comite::proximas());
		$this->assertSame('En revisión de OPAIN', Core_Model_Solicitud_Estados::info($this->estado($id))['nombre']);
		$this->assertSame(array('revision_opain' => 1), Core_Model_Solicitud_Consulta::porEstado());
		$this->assertSame(1, Core_Model_Solicitud_Consulta::contar(array('estado' => 'revision_opain')));
		$this->assertArrayNotHasKey('en_comite', Core_Model_Solicitud_Estados::lista());

		$this->como($this->sec);
		$this->tecnologia($id);
		Core_Model_Solicitud_Flujo::comentar($id, 'Dudas del comité', true);
		$this->assertSame(1, (int) $this->uno('SELECT comentario_interno FROM comentario WHERE comentario_solicitud = ?', array($id)), 'el secretario no le escribe al proveedor');
		$this->votar($se, $i, array('aprobar', 'observar', 'aprobar', 'aprobar'));
		Comite::cerrarItem($se, $i, false, 'Nota del comité');
		$this->como($x);
		$s = Core_Model_Alcance::solicitud($id);
		$e = new Core_Model_Solicitud_Expediente($s);
		$this->assertSame('Revisión de OPAIN', $e->observaciones[0]->observacion_origen);
		$this->assertSame('Faltan riesgos', $e->observaciones[0]->observacion_texto);
		$this->assertArrayNotHasKey('tecnologia', $e->visibles());
		$this->assertArrayNotHasKey('prioridad', $e->valores);
		$this->assertSame(array(), Comite::historial($id));
		$this->assertSame(0, (int) $this->uno("SELECT COUNT(*) FROM notificacion WHERE notificacion_user IN (?, ?) AND CONCAT(notificacion_titulo, notificacion_texto) LIKE '%comité%'", array($this->a1, $x)));
	}

	public function testElResultadoLeLlegaAlProveedorSinDetalleYSuDocumentoTampocoLoTrae()
	{
		$id = $this->en('lista_comite');
		$se = $this->sesion(array($id));
		$i = $this->item($se, $id);
		$this->tecnologia($id);
		$this->votar($se, $i, array_fill(0, 4, 'aprobar'));
		Comite::cerrarItem($se, $i, false, 'Nota del comité');
		$a = $this->db->execute('SELECT * FROM notificacion WHERE notificacion_user = ? ORDER BY notificacion_id DESC LIMIT 1', array($this->a1))->fetchAsObject()[0];
		$this->assertStringEndsWith(': Aprobada', $a->notificacion_titulo);
		$this->assertDoesNotMatchRegularExpression('/comité|porque sí/iu', $a->notificacion_texto);
		$this->assertStringContainsString('por el comité', $this->uno('SELECT notificacion_titulo FROM notificacion WHERE notificacion_user = ? ORDER BY notificacion_id DESC LIMIT 1', array($this->sol)));
		$this->como($this->a1);
		$d = new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id));
		foreach (array('_sesion', '_cargo.1', '_observaciones', '_aprobada=si', '_aprobada=no', 'prioridad') as $m) {
			$this->assertSame('', (string) $d->valor($m), $m);
		}
		$this->assertNotSame('', $d->valor('_firma_nombre'));
		$this->assertArrayNotHasKey('tecnologia', $d->secciones);
		$this->como($this->sec);
		$this->assertNotSame('', (new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id)))->valor('_cargo.1'));
	}
}
