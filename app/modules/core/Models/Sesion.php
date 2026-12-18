<?php

/**
 * Quien esta conectado. Se consulta la base una vez por peticion, y no solo al
 * ingresar, para que desactivar un usuario o su empresa, o cambiar su clave,
 * cierre las sesiones que ya estaban abiertas.
 */
class Core_Model_Sesion
{
	/** Una hora sin actividad cierra la sesion. */
	const INACTIVIDAD = 3600;

	protected static $_usuario = null;
	protected static $_resuelto = false;

	public static function iniciar($user)
	{
		session_regenerate_id(true);
		$sesion = Session::getInstance();
		$sesion->set('kt_login_id', $user->user_id);
		$sesion->set('kt_login_user', $user->user_user);
		$sesion->set('kt_login_name', $user->user_names);
		$sesion->set('sesion_sello', self::_sello($user->user_password));
		$sesion->set('tiempo', time());
		self::reiniciar();
		// Los modulos originales del framework leen el nivel: 1 es administrador.
		$sesion->set('kt_login_level', Core_Model_Permisos::puede('sitio.administrar') ? 1 : 2);
	}

	/**
	 * @return object|null usuario con los datos de su empresa
	 */
	public static function usuario()
	{
		if (self::$_resuelto) {
			return self::$_usuario;
		}
		self::$_resuelto = true;
		self::$_usuario = null;

		$sesion = Session::getInstance();
		$id = (int) $sesion->get('kt_login_id', 0);
		if ($id <= 0 || time() - (int) $sesion->get('tiempo', 0) > self::INACTIVIDAD) {
			return null;
		}
		$res = App::getDbConnection()->execute(
			'SELECT u.*, e.empresa_nombre, e.empresa_tipo, a.area_nombre FROM user u
			 INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id
			 LEFT JOIN area a ON a.area_id = u.user_area_id
			 WHERE u.user_id = ? AND u.user_state = 1 AND e.empresa_estado = 1',
			array($id)
		)->fetchAsObject();
		if (!isset($res[0]) || !hash_equals(self::_sello($res[0]->user_password), (string) $sesion->get('sesion_sello', ''))) {
			return null;
		}
		unset($res[0]->user_password, $res[0]->user_code);
		$sesion->set('tiempo', time());
		return self::$_usuario = $res[0];
	}

	/** Olvida lo consultado en esta peticion (tras ingresar, salir o en pruebas). */
	public static function reiniciar()
	{
		self::$_usuario = null;
		self::$_resuelto = false;
		Core_Model_Permisos::reiniciar();
	}

	/**
	 * Recuerda la pagina que se pidio sin sesion, para volver a ella al
	 * ingresar. Anota de quien era la sesion que vencio: si entra otra persona,
	 * no hereda esa pagina.
	 */
	public static function guardarVolver()
	{
		$sesion = Session::getInstance();
		$sesion->set('volver', $_SERVER['REQUEST_METHOD'] === 'GET' ? $_SERVER['REQUEST_URI'] : '');
		$sesion->set('volver_de', (int) $sesion->get('kt_login_id', 0));
	}

	/**
	 * A donde llevar a quien acaba de ingresar: la pagina guardada solo si era
	 * suya (o si no habia sesion antes, como al abrir un enlace de un correo) y
	 * si esta en su zona; si no, su inicio. Se usa una sola vez.
	 */
	public static function tomarVolver()
	{
		$sesion = Session::getInstance();
		$volver = (string) $sesion->get('volver', '');
		$de = (int) $sesion->get('volver_de', 0);
		$sesion->set('volver', '');
		$sesion->set('volver_de', 0);
		$yo = self::usuario();
		$zona = Core_Model_Zona::actual();
		$valida = $yo !== null
			&& ($de === 0 || $de === (int) $yo->user_id)
			&& preg_match('#^/(page|administracion)/[\w/?=&%.-]*$#', $volver);
		if ($valida) {
			$volver = Core_Model_Zona::ruta($volver, $zona);
			$valida = strpos($volver, $zona . '/') === 0;
		}
		return $valida ? $volver : self::inicio();
	}

	/** Pantalla que corresponde a cada quien al ingresar. */
	public static function inicio()
	{
		return Core_Model_Permisos::puede('roles.administrar') ? '/administracion/tablero' : Core_Model_Zona::actual() . '/inicio';
	}

	protected static function _sello($hash)
	{
		return hash_hmac('sha256', (string) $hash, SECRET_KEY);
	}
}
