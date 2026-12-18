<?php

class ExportarTest extends CasoSolicitud
{
	private function leer($xlsx)
	{
		$t = tempnam(sys_get_temp_dir(), 'cc');
		file_put_contents($t, $xlsx);
		$z = new ZipArchive();
		$this->assertTrue($z->open($t));
		$p = array();
		for ($i = 0; $i < $z->numFiles; $i++) {
			$p[$z->getNameIndex($i)] = $z->getFromIndex($i);
		}
		if (getenv('CC_SALIDA')) {
			copy($t, getenv('CC_SALIDA') . '/salida.xlsx');
		}
		return $p;
	}

	public function testLaPlantillaOficialCoincideConElFormato()
	{
		$f = Core_Model_Formato::cargar($this->version());
		// Los responsables no tienen casilla en el formato oficial: su celular va en cada tarea.
		$this->assertSame(array(array(), array('Responsables')), Core_Model_Exportar_Excel::revisar(Core_Model_Exportar_Excel::plantilla($f->version), $f));
	}

	public function testExcelYPdf()
	{
		$id = $this->en('en_proveedor');
		$this->llenar($id, array('general', 'ventana', 'justificacion', 'planes', 'riesgos_sec', 'entregables_sec'));
		// Mas pruebas de las que caben en el formato oficial.
		$r = $this->respuestas()['planes'];
		foreach (array(0, 1, 2) as $k) {
			$r['plan_pruebas'][] = array('tarea' => "Prueba extra $k", 'duracion' => '5', 'responsable' => 'Equipo');
		}
		Core_Model_Solicitud_Flujo::guardarSeccion($id, 'planes', $r, 1);
		$datos = new Core_Model_Exportar_Datos(Core_Model_Alcance::solicitud($id));
		$p = $this->leer(Core_Model_Exportar_Excel::generar($datos));
		foreach ($p as $n => $xml) {
			if (preg_match('/\.(xml|rels)$/', $n)) {
				$this->assertNotFalse(@simplexml_load_string($xml), $n);
				$this->assertStringNotContainsString('{{', $xml, $n);
			}
		}
		$this->assertStringContainsString('Portal &lt;b&gt;web&lt;/b&gt; &amp; móvil', $p['xl/sharedStrings.xml']);
		$this->assertSame(2, substr_count($p['xl/drawings/drawing1.xml'], '<a:t>X</a:t>'), 'CCTV y Otro');
		$this->assertStringContainsString('Prueba extra 2', $p['xl/worksheets/sheet_continuacion.xml']);
		$this->assertStringNotContainsString('Prueba extra 0', $p['xl/worksheets/sheet_continuacion.xml']);
		$this->assertStringContainsString('Continúa en la hoja', $p['xl/sharedStrings.xml']);
		$pdf = Core_Model_Exportar_Pdf::solicitud($datos);
		$this->assertStringStartsWith('%PDF', $pdf);
		if (getenv('CC_SALIDA')) {
			file_put_contents(getenv('CC_SALIDA') . '/salida.pdf', $pdf);
		}
	}
}
