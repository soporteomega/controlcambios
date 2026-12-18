<?php

/** Reparto y datos para probar el flujo: OPAIN, dos proveedores y una solicitud completa. */
abstract class CasoSolicitud extends Caso
{
	protected $sol;
	protected $a;
	protected $b;
	protected $a1;
	protected $a2;
	protected $aAdmin;
	protected $b1;
	protected $sec;
	/** cargo => quien decide por el */
	protected $votan;

	protected function setUp(): void
	{
		parent::setUp();
		$this->a = $this->empresa();
		$this->b = $this->empresa();
		$this->sol = $this->usuario($this->opain, array('solicitante'));
		$this->sec = $this->usuario($this->opain, array('secretario'));
		$this->a1 = $this->usuario($this->a, array('proveedor'));
		$this->a2 = $this->usuario($this->a, array('proveedor'));
		$this->aAdmin = $this->usuario($this->a, array('admin_empresa'));
		$this->b1 = $this->usuario($this->b, array('admin_empresa', 'proveedor'));
		$this->votan = $this->cargos();
	}

	protected function respuestas()
	{
		$d = date('Y-m-d', strtotime('+10 days'));
		$t = fn($n, $min) => array('tarea' => $n, 'duracion' => (string) $min, 'responsable' => 'Equipo');
		return array(
			'solicitante' => array('sol_nombre' => 'Ana Ruiz', 'sol_identificacion' => '100', 'sol_area' => 'TI', 'sol_cargo' => 'Ingeniera', 'sol_correo' => 'ana@prueba.local', 'sol_movil' => '3000000000', 'sol_jefatura' => 'Infraestructura', 'sol_jefe' => 'Luis, jefe'),
			'general' => array('proyecto' => 'Portal <b>web</b> & móvil', 'elementos' => 'Servidor 1', 'descripcion' => 'Latencia < 5 ms', 'sistemas' => array('CCTV', 'OTRO', 'INVENTADO'), 'sistema_otro' => 'Página web', 'producto' => 'nginx'),
			'ventana' => array('ventana_inicio' => "{$d}T22:00", 'indisponibilidad' => 'si', 'genera_costo' => 'si', 'costos' => array(array('servicio' => 'instalacion', 'cantidad' => '2', 'precio' => '1500.5', 'total' => '9'))),
			'justificacion' => array('urgencia' => 'media', 'antecedentes' => 'x', 'justificacion' => 'y', 'beneficios' => 'z'),
			'planes' => array('responsables' => array(array('nombre' => 'Equipo', 'celular' => '3001234567')), 'plan_ejecucion' => array($t('Respaldo', 30), $t('Cambio', 30)), 'plan_pruebas' => array($t('Probar', 15)), 'plan_reversion' => array($t('Restaurar', 30))),
			'riesgos_sec' => array('riesgos' => array(array('suceso' => 's', 'mitigacion' => 'm', 'responsable' => 'r', 'celular' => '3001234567'))),
			'entregables_sec' => array('entregables' => array(array('entregable' => 'e', 'criterio' => 'c'))),
		);
	}

	/** La version publicada del formato, la que usan las solicitudes nuevas. */
	protected function version()
	{
		return $this->uno("SELECT MAX(version_id) FROM formato_version WHERE version_estado = 'publicada'");
	}

	protected function llenar($id, array $claves)
	{
		foreach ($claves as $c) {
			Core_Model_Solicitud_Flujo::guardarSeccion($id, $c, $this->respuestas()[$c], $this->uno('SELECT solsec_version FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = ?', array($id, $c)));
		}
	}

	protected function nueva()
	{
		$this->como($this->sol);
		$id = Core_Model_Solicitud_Flujo::crear(array('titulo' => 'Cambio', 'encargo' => 'Hágalo', 'ticket' => '', 'empresa' => $this->a, 'version' => $this->version()));
		$this->llenar($id, array('solicitante'));
		return $id;
	}

	/** Deja la solicitud en el estado pedido. */
	protected function en($estado)
	{
		$id = $this->nueva();
		foreach (array(
			'pendiente_proveedor' => fn() => Core_Model_Solicitud_Flujo::asignar($id),
			'en_proveedor' => function () use ($id) { $this->como($this->a1); Core_Model_Solicitud_Flujo::tomar($id); },
			'revision_opain' => function () use ($id) { $this->llenar($id, array('general', 'ventana', 'justificacion', 'planes', 'riesgos_sec', 'entregables_sec')); Core_Model_Solicitud_Flujo::enviar($id); },
			'en_comite' => function () use ($id) { $this->firmar($id); },
		) as $llega => $paso) {
			if ($this->estado($id) === $estado) {
				break;
			}
			$paso();
			$this->assertSame($llega, $this->estado($id));
		}
		return $id;
	}

	protected function firmar($id)
	{
		$this->como($this->sol);
		Core_Model_Solicitud_Flujo::firmar($id, 'Ana Ruiz', 'Solicitante', true, array('prioridad' => 'media', 'tipo_cambio' => 'estandar'));
	}

	/** Asigna una persona nueva como titular de cada cargo. Devuelve cargo => usuario. */
	protected function cargos()
	{
		$votan = array();
		foreach ($this->db->execute('SELECT cargo_id FROM comite_cargo WHERE cargo_estado = 1 AND cargo_comite = (SELECT MIN(comite_id) FROM comite) ORDER BY cargo_orden')->fetchAsObject() as $c) {
			$votan[$c->cargo_id] = $this->usuario($this->opain, array('aprobador'));
			$this->db->execute('UPDATE comite_cargo SET cargo_titular = ?, cargo_suplente = NULL WHERE cargo_id = ?', array($votan[$c->cargo_id], $c->cargo_id));
		}
		return $votan;
	}

	protected function estado($id)
	{
		return $this->uno('SELECT solicitud_estado FROM solicitud WHERE solicitud_id = ?', array($id));
	}
}
