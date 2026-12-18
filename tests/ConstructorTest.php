<?php

use Core_Model_Formato_Constructor as Constructor;

class ConstructorTest extends CasoSolicitud
{
	private $base;

	protected function setUp(): void
	{
		parent::setUp();
		$this->base = $this->version();
	}

	private function definicion($id)
	{
		return json_decode($this->uno('SELECT version_definicion FROM formato_version WHERE version_id = ?', array($id)), true);
	}

	public function testLoPublicadoNoCambiaYElBorradorSi()
	{
		$antes = $this->uno('SELECT version_definicion FROM formato_version WHERE version_id = ?', array($this->base));
		$this->rechaza(fn() => Constructor::guardar($this->base, $antes), 'borrador');
		$this->rechaza(fn() => Constructor::eliminar($this->base), 'borrador');

		$id = Constructor::clonar($this->base, '9.0');
		$this->rechaza(fn() => Constructor::clonar($this->base, '9.0'), 'ya existe');
		$d = $this->definicion($id);
		$d['secciones'][1]['campos'][0]['etiqueta'] = 'Otro nombre';
		Constructor::guardar($id, json_encode($d));
		$this->assertSame('Otro nombre', $this->definicion($id)['secciones'][1]['campos'][0]['etiqueta']);
		$this->assertSame($antes, $this->uno('SELECT version_definicion FROM formato_version WHERE version_id = ?', array($this->base)));
		Constructor::publicar($id);
		$this->rechaza(fn() => Constructor::guardar($id, json_encode($d)), 'borrador');
	}

	public function testLaSemillaPasaSuPropiaValidacion()
	{
		$this->assertEquals($this->definicion($this->base), Constructor::normalizar($this->definicion($this->base)));
	}

	public function testUnFormatoIncoherenteNoSeGuarda()
	{
		$base = $this->definicion($this->base);
		$casos = array(
			'sin titulo' => function (&$d) { foreach ($d['secciones'] as &$s) { foreach ($s['campos'] as &$c) { if (($c['papel'] ?? '') === 'titulo') { unset($c['papel']); } } } },
			'repetido' => function (&$d) { $d['secciones'][1]['campos'][1]['clave'] = $d['secciones'][1]['campos'][0]['clave']; },
			'tipo inventado' => function (&$d) { $d['secciones'][1]['campos'][0]['tipo'] = 'php'; },
			'clave mala' => function (&$d) { $d['secciones'][1]['campos'][0]['clave'] = 'a"><b>'; },
			'condicion rota' => function (&$d) { $d['secciones'][1]['campos'][0]['condicion'] = array('campo' => 'no_existe', 'valor' => 'si'); },
			'sin proveedor' => function (&$d) { foreach ($d['secciones'] as &$s) { $s['responsable'] = 'opain'; } },
		);
		foreach ($casos as $nombre => $romper) {
			$d = $base;
			$romper($d);
			try {
				Constructor::normalizar($d);
				$this->fail("Se acepto: $nombre");
			} catch (Core_Model_Aviso $e) {
				$this->assertNotEmpty($e->campos, $nombre);
			}
		}
	}

	public function testRetirarNoAfectaLasSolicitudesQueLaUsan()
	{
		$id = $this->en('en_proveedor');
		Constructor::retirar($this->base);
		$this->como($this->a1);
		$this->llenar($id, array('riesgos_sec'));
		$this->assertSame('m', (new Core_Model_Solicitud_Expediente($this->db->execute('SELECT * FROM solicitud WHERE solicitud_id = ?', array($id))->fetchAsObject()[0]))->valores['riesgos'][0]['mitigacion']);
		$this->rechaza(fn() => $this->nueva());
	}
}
