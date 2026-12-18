<?php

class BaseTest extends Caso
{
	public function testLaTransaccionDeshaceTodo()
	{
		// Con una conexion propia: esta prueba necesita una transaccion real.
		$this->tearDown();
		try {
			$this->db->transaccion(function ($db) {
				$db->execute("INSERT INTO empresa (empresa_nombre, empresa_tipo, empresa_fecha) VALUES ('NO DEBE QUEDAR', 'proveedor', NOW())");
				throw new RuntimeException('falla');
			});
			$this->fail();
		} catch (RuntimeException $e) {
		}
		$this->assertEquals(0, $this->uno("SELECT COUNT(*) FROM empresa WHERE empresa_nombre = 'NO DEBE QUEDAR'"));

		// Una falla interna atrapada tampoco deja cambios a medias.
		try {
			$this->db->transaccion(function ($db) {
				$db->execute("INSERT INTO empresa (empresa_nombre, empresa_tipo, empresa_fecha) VALUES ('NO DEBE QUEDAR', 'proveedor', NOW())");
				try {
					$db->transaccion(function () { throw new RuntimeException('interna'); });
				} catch (RuntimeException $e) {
				}
			});
			$this->fail();
		} catch (Exception $e) {
			$this->assertStringContainsString('se deshizo', $e->getMessage());
		}
		$this->assertEquals(0, $this->uno("SELECT COUNT(*) FROM empresa WHERE empresa_nombre = 'NO DEBE QUEDAR'"));
		$this->setUp();
	}

	public function testRecuperacionDeUnSoloUsoYConVencimiento()
	{
		$id = $this->usuario($this->opain, array());
		$m = new Core_Model_DbTable_Recuperacion();
		$a = $m->crear($id, '1.1.1.1');
		$b = $m->crear($id, '1.1.1.1');
		$this->assertFalse($m->usuarioPorCodigo($a), 'pedir otro anula el anterior');
		$this->assertEquals($id, $m->usuarioPorCodigo($b)->user_id);
		$this->assertTrue($m->consumir($b));
		$this->assertFalse($m->consumir($b));
		$c = $m->crear($id, '1.1.1.1', -1);
		$this->assertFalse($m->consumir($c), 'vencido');
		$this->assertFalse($m->usuarioPorCodigo('1'));
	}

	public function testLimiteDeIntentos()
	{
		$m = new Core_Model_DbTable_Intento();
		for ($i = 0; $i < 5; $i++) {
			$this->assertTrue($m->permitir('login', 'admin', '9.9.9.9'));
		}
		$this->assertFalse($m->permitir('login', 'ÁDMIN', '9.9.9.9'));
		$this->assertTrue($m->permitir('login', 'otra', '9.9.9.9'));
	}

	public function testLaAuditoriaNoSePuedeAlterar()
	{
		$this->como($this->usuario($this->opain, array('superadmin')));
		Core_Model_Auditoria::registrar('prueba', array('antes' => array('a' => 1, 'b' => 2, 'user_password' => 'x'), 'despues' => array('a' => 1, 'b' => 3, 'user_password' => 'y')));
		$this->assertEquals('{"b": 3}', $this->uno('SELECT auditoria_despues FROM auditoria ORDER BY auditoria_id DESC LIMIT 1'));
		foreach (array('UPDATE auditoria SET auditoria_accion = 1', 'DELETE FROM auditoria') as $sql) {
			try {
				$this->db->execute($sql);
				$this->fail($sql);
			} catch (mysqli_sql_exception $e) {
				$this->assertStringContainsString('auditoria no se puede', $e->getMessage());
			}
		}
	}

	public function testSinVarEnElJavascriptPropio()
	{
		$malos = array();
		foreach (array('public/skins', 'app') as $dir) {
			$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__) . '/' . $dir, FilesystemIterator::SKIP_DOTS));
			foreach ($it as $f) {
				if (!in_array($f->getExtension(), array('js', 'php'))) {
					continue;
				}
				foreach (file($f->getPathname()) as $n => $linea) {
					if (preg_match('/(^|[;{(]|for \()\s*var\s+[A-Za-z_$][\w$]*\s*(=|;|,| in | of )/', $linea)) {
						$malos[] = $f->getFilename() . ':' . ($n + 1);
					}
				}
			}
		}
		$this->assertSame(array(), $malos);
	}
}
