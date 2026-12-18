<?php

use PHPUnit\Framework\TestCase;

/**
 * Base de las pruebas: cada una corre en una transaccion que se deshace al
 * terminar, asi que no dejan datos ni dependen del orden.
 */
abstract class Caso extends TestCase
{
	protected $db;
	protected $opain;
	private static $n = 0;

	protected function setUp(): void
	{
		$this->db = App::getDbConnection();
		$this->db->getConnection()->begin_transaction();
		// Las transacciones del codigo quedan anidadas dentro de la prueba.
		$this->nivel(1);
		$_SESSION = array();
		Core_Model_Sesion::reiniciar();
		$this->opain = (int) $this->uno("SELECT empresa_id FROM empresa WHERE empresa_tipo = 'opain' LIMIT 1");
	}

	protected function tearDown(): void
	{
		$this->nivel(0);
		$this->db->getConnection()->rollback();
	}

	private function nivel($n)
	{
		foreach (array('_nivel' => $n, '_abortada' => false) as $k => $v) {
			(new ReflectionProperty('Db_Connection', $k))->setValue($this->db, $v);
		}
	}

	protected function uno($sql, array $p = array())
	{
		$f = $this->db->execute($sql, $p)->fetchAsArray();
		return $f ? reset($f[0]) : null;
	}

	protected function empresa($tipo = 'proveedor')
	{
		$this->db->execute('INSERT INTO empresa (empresa_nombre, empresa_tipo, empresa_fecha) VALUES (?, ?, NOW())', array('Empresa ' . ++self::$n, $tipo));
		return $this->db->getInsertId();
	}

	protected function usuario($empresa, array $roles)
	{
		$u = 'u' . ++self::$n . '@prueba.local';
		$this->db->execute('INSERT INTO user (user_names, user_user, user_email, user_state, user_level, user_password, user_empresa_id, user_date) VALUES (?, ?, ?, 1, 2, ?, ?, NOW())', array('Persona ' . self::$n, $u, $u, 'x', $empresa));
		$id = $this->db->getInsertId();
		foreach ($roles as $r) {
			$this->db->execute('INSERT INTO user_rol SELECT ?, rol_id FROM rol WHERE rol_codigo = ?', array($id, $r));
		}
		return $id;
	}

	/** Todo lo que siga lo hace esta persona. */
	protected function como($id)
	{
		$_SESSION['kt_login_id'] = $id;
		$_SESSION['tiempo'] = time();
		$_SESSION['sesion_sello'] = hash_hmac('sha256', (string) $this->uno('SELECT user_password FROM user WHERE user_id = ?', array($id)), SECRET_KEY);
		Core_Model_Sesion::reiniciar();
		return $id;
	}

	protected function rechaza($fn, $texto = '')
	{
		try {
			$fn();
		} catch (Core_Model_Aviso $e) {
			if ($texto !== '') {
				$this->assertStringContainsString($texto, $e->getMessage());
			}
			$this->addToAssertionCount(1);
			$this->nivel(1);
			return $e;
		}
		$this->fail('Debió rechazarse' . ($texto !== '' ? ": $texto" : ''));
	}
}
