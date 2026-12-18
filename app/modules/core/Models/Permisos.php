<?php

/**
 * Permisos efectivos: plantillas de los roles + agregados - quitados.
 *
 * Un permiso de ambito 'opain' no tiene efecto en usuarios de un proveedor,
 * aunque alguien lograra asignarselo. Es la red de seguridad del aislamiento.
 */
class Core_Model_Permisos
{
	/** Quien tiene este permiso es superadministrador. */
	const SUPER = 'roles.administrar';

	protected static $_cache = array();

	public static function puede($codigo)
	{
		$usuario = Core_Model_Sesion::usuario();
		return $usuario !== null && isset(self::de($usuario->user_id)[$codigo]);
	}

	/** @return bool true si tiene al menos uno */
	public static function puedeAlguno(array $codigos)
	{
		foreach ($codigos as $codigo) {
			if (self::puede($codigo)) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return array codigo => true
	 */
	public static function de($userId)
	{
		$userId = (int) $userId;
		if (!isset(self::$_cache[$userId])) {
			self::$_cache[$userId] = array();
			foreach (self::detalle($userId) as $permiso) {
				if ($permiso->efectivo) {
					self::$_cache[$userId][$permiso->permiso_codigo] = true;
				}
			}
		}
		return self::$_cache[$userId];
	}

	/**
	 * Todos los permisos con su origen, para mostrar de donde sale cada uno.
	 */
	public static function detalle($userId)
	{
		$lista = App::getDbConnection()->execute(
			"SELECT p.*, up.userper_efecto,
				(SELECT GROUP_CONCAT(r.rol_nombre ORDER BY r.rol_orden SEPARATOR ', ') FROM user_rol ur
				 INNER JOIN rol r ON r.rol_id = ur.userrol_rol
				 INNER JOIN rol_permiso rp ON rp.rolper_rol = r.rol_id
				 WHERE ur.userrol_user = u.user_id AND rp.rolper_permiso = p.permiso_codigo) AS roles,
				(p.permiso_ambito = 'todos' OR e.empresa_tipo = 'opain') AS aplica
			 FROM user u
			 INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id
			 CROSS JOIN permiso p
			 LEFT JOIN user_permiso up ON up.userper_user = u.user_id AND up.userper_permiso = p.permiso_codigo
			 WHERE u.user_id = ? ORDER BY p.permiso_orden",
			array((int) $userId)
		)->fetchAsObject();
		foreach ($lista as $p) {
			$p->efectivo = $p->aplica && $p->userper_efecto !== 'quitado' && ($p->roles !== null || $p->userper_efecto === 'agregado');
		}
		return $lista;
	}

	/** ¿Quien esta conectado puede dar o quitar este permiso? */
	public static function puedeOtorgar($codigo)
	{
		return self::puede(self::SUPER) || self::puede($codigo);
	}

	/** Solo roles cuyos permisos tiene completos quien los asigna. */
	public static function puedeOtorgarRol($rolId)
	{
		if (self::puede(self::SUPER)) {
			return true;
		}
		$permisos = App::getDbConnection()->execute('SELECT rolper_permiso FROM rol_permiso WHERE rolper_rol = ?', array((int) $rolId))->fetchAsObject();
		foreach ($permisos as $p) {
			if (!self::puede($p->rolper_permiso)) {
				return false;
			}
		}
		return true;
	}

	/**
	 * ¿Puede editar esta cuenta? Nunca una con mas permisos que la propia: si
	 * pudiera cambiarle el correo, pediria una clave nueva y entraria como ella.
	 */
	public static function puedeEditarUsuario($user)
	{
		$yo = Core_Model_Sesion::usuario();
		if (!$yo || !$user) {
			return false;
		}
		if (self::puede(self::SUPER)) {
			return true;
		}
		$alcanza = self::puede('usuarios.administrar_todos')
			|| (self::puede('usuarios.administrar') && (int) $user->user_empresa_id === (int) $yo->user_empresa_id);
		return $alcanza && !array_diff_key(self::de($user->user_id), self::de($yo->user_id));
	}

	/**
	 * Impide que la plataforma se quede sin quien la administre. Se llama dentro
	 * de la transaccion, despues del cambio: si falla, el cambio se deshace.
	 */
	public static function exigirSuperadministrador()
	{
		self::reiniciar();
		$activos = App::getDbConnection()->execute('SELECT user_id FROM user WHERE user_state = 1')->fetchAsObject();
		foreach ($activos as $u) {
			if (isset(self::de($u->user_id)[self::SUPER])) {
				return;
			}
		}
		self::reiniciar();
		throw new Core_Model_Aviso('Debe quedar al menos un superadministrador activo.');
	}

	public static function reiniciar()
	{
		self::$_cache = array();
	}
}
