<?php

/**
 * Enlaces para restablecer la contraseña: aleatorios, con vencimiento y de un
 * solo uso. En la base solo queda el hash, asi que leer la tabla no sirve para
 * cambiar la clave de nadie.
 */
class Core_Model_DbTable_Recuperacion extends Db_Table
{
	const MINUTOS_VIGENCIA = 60;
	/** Las invitaciones duran mas: quien la recibe no la esta esperando. */
	const MINUTOS_INVITACION = 4320;

	protected $_name = 'user_recuperacion';
	protected $_id = 'recuperacion_id';

	/**
	 * Crea un codigo nuevo y anula los anteriores del usuario.
	 *
	 * @return string codigo en claro, para el enlace del correo
	 */
	public function crear($userId, $ip, $minutos = self::MINUTOS_VIGENCIA)
	{
		$this->anular($userId);
		$codigo = bin2hex(random_bytes(32));
		$this->_conn->execute(
			'INSERT INTO user_recuperacion (recuperacion_user, recuperacion_hash, recuperacion_vence, recuperacion_ip, recuperacion_fecha) VALUES (?, ?, ?, ?, ?)',
			array(
				(int) $userId,
				hash('sha256', $codigo),
				date('Y-m-d H:i:s', time() + $minutos * 60),
				$ip,
				date('Y-m-d H:i:s')
			)
		);
		return $codigo;
	}

	/**
	 * @return object|false usuario activo dueño de un codigo vigente
	 */
	public function usuarioPorCodigo($codigo)
	{
		$res = $this->_conn->execute(
			'SELECT u.user_id, u.user_user FROM user_recuperacion r
			 INNER JOIN user u ON u.user_id = r.recuperacion_user
			 INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id AND e.empresa_estado = 1
			 WHERE r.recuperacion_hash = ? AND r.recuperacion_usada IS NULL
			 AND r.recuperacion_vence > ? AND u.user_state = 1',
			array(hash('sha256', (string) $codigo), date('Y-m-d H:i:s'))
		)->fetchAsObject();
		return isset($res[0]) ? $res[0] : false;
	}

	/**
	 * Gasta el codigo. La condicion va en el UPDATE para que dos peticiones
	 * simultaneas no puedan usar el mismo.
	 *
	 * @return bool true solo para quien lo gasto
	 */
	public function consumir($codigo)
	{
		$ahora = date('Y-m-d H:i:s');
		$this->_conn->execute(
			'UPDATE user_recuperacion SET recuperacion_usada = ? WHERE recuperacion_hash = ? AND recuperacion_usada IS NULL AND recuperacion_vence > ?',
			array($ahora, hash('sha256', (string) $codigo), $ahora)
		);
		return $this->_conn->getAffectedRows() === 1;
	}

	public function anular($userId)
	{
		$this->_conn->execute(
			'UPDATE user_recuperacion SET recuperacion_usada = ? WHERE recuperacion_user = ? AND recuperacion_usada IS NULL',
			array(date('Y-m-d H:i:s'), (int) $userId)
		);
	}
}
