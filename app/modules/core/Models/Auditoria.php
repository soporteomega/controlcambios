<?php

/**
 * Registro de auditoria. Solo inserta: la base rechaza modificar o borrar.
 *
 * Si se llama dentro de Db_Connection::transaccion(), el registro y el cambio
 * que describe se guardan juntos o no se guarda ninguno.
 */
class Core_Model_Auditoria
{
	/** Nunca se guardan, ni siquiera cifrados. */
	const SECRETOS = array('user_password', 'user_code', 'password', 'csrf');

	/**
	 * @param string $accion  p.ej. 'usuario.crear'
	 * @param array  $datos   entidad, entidad_id, solicitud, antes, despues,
	 *                        usuario (solo si no hay sesion, como un login fallido)
	 */
	public static function registrar($accion, array $datos = array())
	{
		$usuario = Core_Model_Sesion::usuario();
		list($antes, $despues) = self::_diferencia(
			isset($datos['antes']) ? (array) $datos['antes'] : array(),
			isset($datos['despues']) ? (array) $datos['despues'] : array()
		);
		App::getDbConnection()->execute(
			'INSERT INTO auditoria (auditoria_fecha, auditoria_user, auditoria_usuario, auditoria_empresa, auditoria_accion, auditoria_entidad, auditoria_entidad_id, auditoria_solicitud, auditoria_antes, auditoria_despues, auditoria_ip, auditoria_navegador)
			 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
			array(
				date('Y-m-d H:i:s'),
				$usuario ? $usuario->user_id : null,
				mb_substr($usuario ? $usuario->user_user : (isset($datos['usuario']) ? $datos['usuario'] : ''), 0, 190),
				$usuario ? $usuario->user_empresa_id : null,
				$accion,
				isset($datos['entidad']) ? $datos['entidad'] : '',
				isset($datos['entidad_id']) ? $datos['entidad_id'] : null,
				isset($datos['solicitud']) ? $datos['solicitud'] : null,
				$antes ? json_encode($antes, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
				$despues ? json_encode($despues, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : null,
				isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'consola',
				mb_substr(isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '', 0, 255)
			)
		);
	}

	/**
	 * Deja solo los campos que cambiaron. Sin "antes" es un alta, y sin
	 * "despues" una baja: en esos casos se guarda todo.
	 */
	protected static function _diferencia(array $antes, array $despues)
	{
		foreach (self::SECRETOS as $campo) {
			unset($antes[$campo], $despues[$campo]);
		}
		if (!$antes || !$despues) {
			return array($antes, $despues);
		}
		$a = array();
		$b = array();
		foreach ($despues as $campo => $valor) {
			$previo = array_key_exists($campo, $antes) ? $antes[$campo] : null;
			$iguales = is_array($valor) || is_array($previo) ? $valor == $previo : (string) $valor === (string) $previo;
			if (!$iguales) {
				$a[$campo] = $previo;
				$b[$campo] = $valor;
			}
		}
		return array($a, $b);
	}
}
