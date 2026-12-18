<?php

use Core_Model_Formato_Plan as Plan;
use Core_Model_Formato_Validador as Validador;

/** Planes con horas calculadas (historia 3.7). */
class PlanTest extends CasoSolicitud
{
	private $f;

	protected function setUp(): void
	{
		parent::setUp();
		$this->f = Core_Model_Formato::cargar($this->version());
	}

	private function valores(array $planes, $inicio = '2030-03-10 22:00')
	{
		$t = fn($n, $min, $resp = 'NOC') => array('tarea' => $n, 'duracion' => (string) $min, 'responsable' => $resp);
		$v = array('ventana_inicio' => $inicio, 'responsables' => array(array('nombre' => 'NOC', 'celular' => '3001234567'), array('nombre' => 'Campo', 'celular' => '3109876543')));
		foreach ($planes as $k => $filas) {
			$v[$k] = array_map(fn($x) => isset($x['tarea']) ? $x : $t(...$x), $filas);
		}
		return Validador::limpiar($this->f->secciones['planes'], $v) + $v;
	}

	public function testLasHorasSeEncadenanDesdeLaVentana()
	{
		$v = Plan::completar($this->f->campos, $this->valores(array(
			'plan_ejecucion' => array(array('Respaldo', 30), array('Cambio', 90, 'Campo')),
			'plan_pruebas' => array(array('Probar', 15)),
			'plan_reversion' => array(array('Restaurar', 45)),
		)));
		$this->assertSame(array('2030-03-10 22:00', '2030-03-10 22:30'), array($v['plan_ejecucion'][0]['inicio'], $v['plan_ejecucion'][0]['fin']));
		$this->assertSame(array('2030-03-10 22:30', '2030-03-11 00:00'), array($v['plan_ejecucion'][1]['inicio'], $v['plan_ejecucion'][1]['fin']));
		$this->assertSame('3109876543', $v['plan_ejecucion'][1]['celular'], 'el celular sale de los responsables');
		$this->assertSame('2030-03-11 00:00', $v['plan_pruebas'][0]['inicio'], 'las pruebas siguen a la ejecución');
		$this->assertSame('2030-03-11 00:15', $v['plan_reversion'][0]['inicio']);
		$this->assertSame('2.25', $v['ventana_horas'], 'la reversión no suma a la duración');
	}

	public function testUnaHoraFijaMueveLasSiguientes()
	{
		$v = $this->valores(array(
			'plan_ejecucion' => array(array('Respaldo', 30), array('tarea' => 'Esperar tráfico bajo', 'duracion' => '60', 'responsable' => 'NOC', 'fijo' => 'si', 'inicio' => '2030-03-11T02:00'), array('Cambio', 30)),
			'plan_pruebas' => array(array('Probar', 15)),
			'plan_reversion' => array(array('Restaurar', 30)),
		));
		$v = Plan::completar($this->f->campos, $v);
		$this->assertSame('2030-03-11 02:00', $v['plan_ejecucion'][1]['inicio']);
		$this->assertSame('2030-03-11 03:00', $v['plan_ejecucion'][2]['inicio']);
		$this->assertSame('5.75', $v['ventana_horas'], 'de 22:00 a 03:45');
		$this->assertSame(array(), Validador::validar($this->f->secciones['planes'], $v));
	}

	public function testReglasDelPlan()
	{
		$v = $this->valores(array(
			'plan_ejecucion' => array(array('Respaldo', 60), array('tarea' => 'Cambio', 'duracion' => '30', 'responsable' => 'NOC', 'fijo' => 'si', 'inicio' => '2030-03-10 22:30')),
			'plan_pruebas' => array(array('Probar', 15, 'Otro')),
			'plan_reversion' => array(array('tarea' => 'Restaurar', 'duracion' => '', 'responsable' => 'NOC')),
		));
		$e = Validador::validar($this->f->secciones['planes'], Plan::completar($this->f->campos, $v));
		$this->assertSame('Empieza antes de que termine la tarea anterior.', $e['plan_ejecucion.1.inicio']);
		$this->assertArrayNotHasKey('plan_pruebas.0.responsable', $e, 'el responsable es texto libre');
		$this->assertSame('', Plan::completar($this->f->campos, $v)['plan_pruebas'][0]['celular'], 'sin contacto no hay celular');
		$this->assertSame('Escriba los minutos.', $e['plan_reversion.0.duracion']);

		$sin = Plan::completar($this->f->campos, $this->valores(array('plan_ejecucion' => array(array('Respaldo', 30))), ''));
		$this->assertSame('', $sin['plan_ejecucion'][0]['inicio']);
		$this->assertArrayHasKey('plan_ejecucion', Validador::validar($this->f->secciones['planes'], $sin), 'sin inicio de ventana no hay horas');
	}

	public function testLoQueLlegaDelNavegadorNoFijaHorasNiCelulares()
	{
		$r = Validador::limpiar($this->f->secciones['planes'], array('ventana_horas' => '99', 'plan_ejecucion' => array(array('tarea' => 'x', 'duracion' => '30', 'responsable' => 'NOC', 'inicio' => '2030-01-01T00:00', 'fin' => '2031-01-01T00:00', 'celular' => '1'))));
		$this->assertArrayNotHasKey('ventana_horas', $r);
		$this->assertSame(array('tarea' => 'x', 'duracion' => '30', 'responsable' => 'NOC', 'inicio' => '', 'fijo' => ''), $r['plan_ejecucion'][0]);
	}

	public function testLasTareasViejasSeLeenComoDuraciones()
	{
		$fila = fn($n, $a, $b) => array('tarea' => $n, 'inicio' => "2030-03-10 $a", 'fin' => "2030-03-10 $b", 'responsable' => 'Equipo viejo', 'celular' => '3000000000');
		$v = Plan::completar($this->f->campos, array('ventana_inicio' => '2030-03-10 20:00', 'plan_ejecucion' => array($fila('A', '20:00', '20:30'), $fila('B', '21:00', '21:20'))));
		$this->assertSame(array('30', ''), array($v['plan_ejecucion'][0]['duracion'], $v['plan_ejecucion'][0]['fijo']));
		$this->assertSame(array('20', 'si', '2030-03-10 21:00'), array($v['plan_ejecucion'][1]['duracion'], $v['plan_ejecucion'][1]['fijo'], $v['plan_ejecucion'][1]['inicio']), 'el hueco se conserva como hora fija');
		$this->assertSame(array(array('nombre' => 'Equipo viejo', 'celular' => '3000000000')), $v['responsables']);
	}

	public function testElExcelRecibeLasHorasCalculadas()
	{
		$id = $this->en('revision_opain');
		$d = new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id));
		$dia = date('d/m/Y', strtotime('+10 days'));
		$this->assertSame("$dia 22:30", $d->valor('plan_ejecucion.2.inicio'));
		$this->assertSame("$dia 23:15", $d->valor('plan_pruebas.1.fin'));
		$this->assertSame('3001234567', $d->valor('plan_reversion.1.celular'));
		$this->assertSame('1.25', $d->valor('ventana_horas'));
	}
	/** El repetidor (historia 3.8) pinta todas las secciones sin contexto, como la vista previa del formato. */
	public function testElFormularioSePintaSinContexto()
	{
		foreach ($this->f->secciones as $s) {
			$h = Core_Model_Formato_Pintor::formulario($s, array());
			$this->assertNotSame('', $h);
		}
		$h = Core_Model_Formato_Pintor::formulario($this->f->secciones['planes'], array());
		$this->assertStringContainsString('<template', $h, 'la fila nueva sale de un template');
		$this->assertStringContainsString('name="agregar"', $h, 'agregar funciona sin JS');
	}

	/** Los name del envío no cambian: c[tabla][n][columna], también con el rediseño. */
	public function testLosNombresDelEnvioSeConservan()
	{
		$v = Plan::completar($this->f->campos, $this->valores(array('plan_ejecucion' => array(array('Respaldo', 30)))));
		$h = Core_Model_Formato_Pintor::formulario($this->f->secciones['planes'], $v, array(), array(), array('proveedor' => 'Norte'));
		foreach (array('tarea', 'duracion', 'responsable', 'fijo', 'inicio') as $col) {
			$this->assertStringContainsString('name="c[plan_ejecucion][0][' . $col . ']"', $h);
		}
		$this->assertStringContainsString('name="c[responsables][1][celular]"', $h);
		$this->assertStringContainsString('<option value="Norte"', $h, 'la empresa del proveedor es una opción de responsable');
	}
}
