<?php

/**
 * Limite de intentos para el login y la recuperacion de clave.
 *
 * Son tres topes dentro de la misma ventana de tiempo:
 * - usuario + IP: el estricto, frena a quien prueba claves de una cuenta.
 * - usuario: frena el mismo ataque repartido entre muchas IP.
 * - IP: es amplio porque una oficina entera suele salir por una sola IP.
 */
class Core_Model_DbTable_Intento extends Db_Table
{
	const MINUTOS_VENTANA = 15;

	const TOPES = array(
		'login' => array('usuario_ip' => 5, 'usuario' => 20, 'ip' => 60),
		'recuperacion' => array('usuario_ip' => 3, 'usuario' => 5, 'ip' => 30),
	);

	protected $_name = 'acceso_intento';
	protected $_id = 'intento_id';

	/**
	 * Anota el intento y dice si puede continuar. Se anota antes de comprobar la
	 * clave para que varias peticiones a la vez no se salten el tope. Un intento
	 * bloqueado no se anota: si no, insistir alargaria el bloqueo sin fin.
	 */
	public function permitir($tipo, $usuario, $ip)
	{
		$usuario = mb_substr((string) $usuario, 0, 255);
		$desde = date('Y-m-d H:i:s', time() - self::MINUTOS_VENTANA * 60);
		$topes = self::TOPES[$tipo];

		$res = $this->_conn->execute(
			'SELECT
				(SELECT COUNT(*) FROM acceso_intento WHERE intento_tipo = ? AND intento_fecha > ? AND intento_usuario = ? AND intento_ip = ?) AS usuario_ip,
				(SELECT COUNT(*) FROM acceso_intento WHERE intento_tipo = ? AND intento_fecha > ? AND intento_usuario = ?) AS usuario,
				(SELECT COUNT(*) FROM acceso_intento WHERE intento_tipo = ? AND intento_fecha > ? AND intento_ip = ?) AS ip',
			array($tipo, $desde, $usuario, $ip, $tipo, $desde, $usuario, $tipo, $desde, $ip)
		)->fetchAsObject();

		foreach ($topes as $clave => $tope) {
			if ((int) $res[0]->$clave >= $tope) {
				return false;
			}
		}

		$this->_conn->execute(
			'INSERT INTO acceso_intento (intento_tipo, intento_usuario, intento_ip, intento_fecha) VALUES (?, ?, ?, ?)',
			array($tipo, $usuario, $ip, date('Y-m-d H:i:s'))
		);
		return true;
	}

	/**
	 * Tras un ingreso correcto olvida los fallos de esa cuenta desde esa IP, y
	 * aprovecha para borrar lo que ya no cuenta para ningun tope.
	 */
	public function limpiar($tipo, $usuario, $ip)
	{
		$this->_conn->execute(
			'DELETE FROM acceso_intento WHERE intento_tipo = ? AND intento_usuario = ? AND intento_ip = ?',
			array($tipo, mb_substr((string) $usuario, 0, 255), $ip)
		);
		$this->_conn->execute(
			'DELETE FROM acceso_intento WHERE intento_fecha < ?',
			array(date('Y-m-d H:i:s', time() - 86400))
		);
	}
}
