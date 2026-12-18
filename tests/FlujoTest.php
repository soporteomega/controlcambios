<?php

use Core_Model_Solicitud_Flujo as Flujo;

class FlujoTest extends CasoSolicitud
{
	public function testCaminoHastaElComite()
	{
		$id = $this->en('en_comite');
		$s = $this->db->execute('SELECT * FROM solicitud WHERE solicitud_id = ?', array($id))->fetchAsObject()[0];
		$this->assertMatchesRegularExpression('/^CC-\d{4}-\d{4}$/', $s->solicitud_codigo);
		$this->assertSame('Portal <b>web</b> & móvil', $s->solicitud_titulo);
		$this->assertSame('media', $s->solicitud_urgencia);
		$this->assertSame(4500, strtotime($s->solicitud_fin) - strtotime($s->solicitud_inicio), 'ejecución y pruebas; la reversión no suma');
		$v = json_decode($this->uno('SELECT revision_contenido FROM solicitud_revision WHERE revision_solicitud = ?', array($id)), true)['valores'];
		$this->assertSame('Latencia < 5 ms', $v['descripcion'], 'el texto no se recorta');
		$this->assertSame(array('CCTV', 'OTRO'), $v['sistemas'], 'una opción inventada se descarta');
		$this->assertArrayNotHasKey('total', $v['costos'][0], 'el total no se recibe, se calcula');
		$this->assertSame(array('media', 'estandar'), array($v['prioridad'], $v['tipo_cambio']), 'lo que eligió quien firmó');
		$this->assertSame(count($this->votan), (int) $this->uno("SELECT COUNT(*) FROM notificacion WHERE notificacion_titulo LIKE '%Espera su decisión en el comité' AND notificacion_user IN (" . implode(',', $this->votan) . ')'));
	}

	public function testNoSeFirmaSinPrioridadYTipoNiSinQuienDecida()
	{
		$id = $this->en('revision_opain');
		$this->como($this->sol);
		$this->rechaza(fn() => Flujo::firmar($id, 'Ana', 'Solicitante', true), 'Prioridad asignada, Tipo de cambio');
		$this->rechaza(fn() => Flujo::firmar($id, 'Ana', 'Solicitante', true, array('prioridad' => 'inventada', 'tipo_cambio' => 'estandar')), 'Prioridad asignada');
		$this->db->execute('UPDATE comite_cargo SET cargo_titular = NULL, cargo_suplente = NULL');
		$this->rechaza(fn() => $this->firmar($id), 'Nadie puede decidir');
		$this->assertSame('revision_opain', $this->estado($id));
	}

	public function testSoloUnoLaToma()
	{
		$id = $this->en('en_proveedor');
		$this->como($this->a2);
		$this->rechaza(fn() => Flujo::tomar($id), 'ya tomó');
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'general', array(), 0), 'no está disponible');
		$this->como($this->aAdmin);
		Flujo::reasignar($id, $this->a2);
		$this->rechaza(fn() => Flujo::reasignar($id, $this->b1), 'de su empresa');
		$this->como($this->a1);
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'general', array(), 0), 'no está disponible');
		$this->como($this->a2);
		Flujo::liberar($id);
		$this->assertSame('pendiente_proveedor', $this->estado($id));
	}

	public function testOtraVentanaNoPisaLoGuardado()
	{
		$id = $this->en('en_proveedor');
		$v = Flujo::guardarSeccion($id, 'general', array('producto' => 'uno'), 0, true);
		$this->assertSame(1, $v);
		$e = $this->rechaza(fn() => Flujo::guardarSeccion($id, 'general', array('producto' => 'dos'), 0), 'otra ventana');
		$this->assertArrayHasKey('conflicto', $e->campos);
	}

	public function testElAutoguardadoNoAuditaYLaDiferenciaQuedaAlGuardar()
	{
		$id = $this->en('en_proveedor');
		$n = fn() => (int) $this->uno("SELECT COUNT(*) FROM auditoria WHERE auditoria_accion = 'solicitud.editar' AND auditoria_solicitud = ?", array($id));
		$antes = $n();
		$v = Flujo::guardarSeccion($id, 'general', array('producto' => 'u'), 0, true);
		$v = Flujo::guardarSeccion($id, 'general', array('producto' => 'uno'), $v, true);
		$this->assertSame($antes, $n());
		Flujo::guardarSeccion($id, 'general', array('producto' => 'uno'), $v);
		$this->assertSame($antes + 1, $n());
	}

	public function testNoSeEnviaIncompleta()
	{
		$id = $this->en('en_proveedor');
		$this->llenar($id, array('general'));
		$e = $this->rechaza(fn() => Flujo::enviar($id), 'Todavía no');
		$this->assertArrayNotHasKey('general', $e->campos);
		$this->assertArrayHasKey('planes', $e->campos);
		$this->assertSame('en_proveedor', $this->estado($id));
	}

	public function testReglasDeFechas()
	{
		// Reglas de tablas con fechas escritas a mano: las de la version 3.0.
		$f = Core_Model_Formato::cargar($this->uno('SELECT MIN(version_id) FROM formato_version'));
		$d = date('Y-m-d', strtotime('+10 days'));
		$t = fn($n, $i, $fin) => array('tarea' => $n, 'inicio' => "{$d}T$i", 'fin' => "{$d}T$fin", 'responsable' => 'Equipo', 'celular' => '3001234567');
		$r = array('planes' => array('plan_ejecucion' => array($t('Respaldo', '22:00', '22:30'), $t('Cambio', '22:30', '23:00')), 'plan_pruebas' => array($t('Probar', '23:00', '23:15')), 'plan_reversion' => array($t('Restaurar', '23:15', '23:45'))));
		$r['planes']['plan_ejecucion'][1]['inicio'] = date('Y-m-d\T22:10', strtotime('+10 days'));
		$r['planes']['plan_pruebas'][0]['fin'] = date('Y-m-d\T20:00', strtotime('+10 days'));
		$e = Core_Model_Formato_Validador::validar($f->secciones['planes'], Core_Model_Formato_Validador::limpiar($f->secciones['planes'], $r['planes']));
		$this->assertSame(array('plan_ejecucion.1.inicio', 'plan_pruebas.0.fin'), array_keys($e));
		$v = array('ventana_inicio' => '2020-01-01 10:00', 'ventana_horas' => '1', 'indisponibilidad' => 'no', 'genera_costo' => 'no');
		$this->assertSame(array('ventana_inicio'), array_keys(Core_Model_Formato_Validador::validar($f->secciones['ventana'], $v)));
		$this->assertSame(array(), Core_Model_Formato_Validador::validar($f->secciones['ventana'], $v, array('critica' => true)), 'sin costo no pide el detalle');
	}

	public function testDevolverReabreSoloLoSenalado()
	{
		$id = $this->en('revision_opain');
		$this->como($this->sol);
		$this->rechaza(fn() => Flujo::devolver($id, array('general' => ' ')), 'al menos una sección');
		Flujo::devolver($id, array('general' => 'Falta el alcance', 'solicitante' => 'Corregir cargo'));
		$this->como($this->a1);
		$this->rechaza(fn() => Flujo::guardarSeccion($id, 'planes', array(), 1), 'no está disponible');
		Flujo::enviar($id);
		$this->assertSame('con_observaciones', $this->estado($id), 'falta la parte de OPAIN');
		$this->como($this->sol);
		Flujo::enviar($id);
		$this->assertSame('revision_opain', $this->estado($id));
		$this->assertSame(0, (int) $this->uno('SELECT COUNT(*) FROM observacion WHERE observacion_solicitud = ? AND observacion_resuelta IS NULL', array($id)));
	}

	public function testTransicionesNoPermitidas()
	{
		$id = $this->en('pendiente_proveedor');
		$this->rechaza(fn() => Flujo::asignar($id), 'no está disponible');
		$this->rechaza(fn() => Flujo::firmar($id, 'a', 'b', true), 'no está disponible');
		$this->rechaza(fn() => Flujo::cerrar($id, '', true), 'no está disponible');
		$this->rechaza(fn() => Flujo::cancelar($id, ''), 'motivo');
		Flujo::cancelar($id, 'ya no se necesita');
		$this->assertSame('cancelada', $this->estado($id));
		$this->como($this->a1);
		$this->rechaza(fn() => Flujo::tomar($id));
	}

	public function testUnProveedorNoVeNadaDeOtro()
	{
		$id = $this->en('en_proveedor');
		$tmp = tempnam(sys_get_temp_dir(), 'cc');
		file_put_contents($tmp, 'hola');
		$adjunto = Core_Model_Adjunto::guardar(Core_Model_Alcance::solicitud($id), 'anexos', array('name' => 'nota.txt', 'tmp_name' => $tmp, 'size' => 4, 'error' => 0));
		$this->assertNotNull(Core_Model_Adjunto::paraDescargar($adjunto));
		$this->rechaza(fn() => Core_Model_Adjunto::guardar(Core_Model_Alcance::solicitud($id), 'anexos', array('name' => 'nota.pdf', 'tmp_name' => $tmp, 'size' => 4, 'error' => 0)), 'no corresponde');
		$this->rechaza(fn() => Core_Model_Adjunto::guardar(Core_Model_Alcance::solicitud($id), 'anexos', array('name' => 'x.php', 'tmp_name' => $tmp, 'size' => 4, 'error' => 0)), 'permitido');

		$this->como($this->b1);
		$this->assertNull(Core_Model_Alcance::solicitud($id));
		$this->assertNull(Core_Model_Adjunto::paraDescargar($adjunto));
		foreach (array(fn() => Flujo::tomar($id), fn() => Flujo::liberar($id), fn() => Flujo::reasignar($id, $this->b1), fn() => Flujo::enviar($id), fn() => Flujo::comentar($id, 'x', 0), fn() => Flujo::guardarSeccion($id, 'general', array(), 0), fn() => Flujo::cancelar($id, 'x')) as $intento) {
			$this->rechaza($intento, 'no existe');
		}
		list($sql, $p) = Core_Model_Alcance::filtro();
		$this->assertSame(0, (int) $this->uno("SELECT COUNT(*) FROM solicitud s WHERE $sql", $p));
		$this->assertGreaterThan(0, (int) $this->uno("SELECT COUNT(*) FROM auditoria WHERE auditoria_accion = 'acceso.denegado' AND auditoria_user = ?", array($this->b1)));
	}

	public function testElBorradorNoLoVeElProveedorYElAnalistaSoloVeLasSuyas()
	{
		$id = $this->nueva();
		$this->como($this->a1);
		$this->assertNull(Core_Model_Alcance::solicitud($id));
		$this->como($this->usuario($this->opain, array('solicitante')));
		$this->assertNull(Core_Model_Alcance::solicitud($id));
		$this->como($this->sec);
		$this->assertNotNull(Core_Model_Alcance::solicitud($id));
	}
}
