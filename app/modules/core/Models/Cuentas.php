<?php

/** Altas y cambios de empresas y usuarios, con sus reglas. */
class Core_Model_Cuentas
{
	protected static function _db()
	{
		return App::getDbConnection();
	}

	/**
	 * Crea una empresa proveedora con su cuenta principal, que luego crea a los
	 * demas usuarios de esa empresa.
	 *
	 * @return array [empresa_id, user_id]
	 */
	public static function crearEmpresa(array $d, array $contacto)
	{
		return self::_db()->transaccion(function ($db) use ($d, $contacto) {
			$id = self::guardarEmpresa(0, $d);
			$user = self::guardarUsuario(0, array(
				'user_empresa_id' => $id, 'user_names' => $contacto['nombre'], 'user_email' => $contacto['correo'],
				'user_user' => $contacto['correo'], 'user_state' => 1,
			), self::_roles(array('admin_empresa', 'proveedor')));
			return array($id, $user);
		});
	}

	public static function guardarEmpresa($id, array $d)
	{
		$errores = array();
		if ($d['empresa_nombre'] === '') {
			$errores['empresa_nombre'] = 'Escriba el nombre de la empresa.';
		}
		if ($d['empresa_correo'] !== '' && !filter_var($d['empresa_correo'], FILTER_VALIDATE_EMAIL)) {
			$errores['empresa_correo'] = 'El correo de la empresa no es válido.';
		}
		$nit = $d['empresa_nit'] === '' ? null : $d['empresa_nit'];
		if ($nit !== null && self::_db()->execute('SELECT 1 FROM empresa WHERE empresa_nit = ? AND empresa_id <> ?', array($nit, $id))->fetchAsObject()) {
			$errores['empresa_nit'] = 'Ya hay una empresa con ese NIT.';
		}
		if ($errores) {
			throw new Core_Model_Aviso('Revise los datos de la empresa.', $errores);
		}
		return self::_db()->transaccion(function ($db) use ($id, $d, $nit) {
			$nuevo = array('empresa_nombre' => $d['empresa_nombre'], 'empresa_nit' => $nit, 'empresa_correo' => $d['empresa_correo'], 'empresa_telefono' => $d['empresa_telefono'], 'empresa_estado' => (int) $d['empresa_estado'] === 2 ? 2 : 1);
			if ($id) {
				$antes = $db->execute('SELECT * FROM empresa WHERE empresa_id = ? FOR UPDATE', array($id))->fetchAsArray()[0];
				if ($antes['empresa_tipo'] === 'opain' && $nuevo['empresa_estado'] === 2) {
					throw new Core_Model_Aviso('OPAIN no se puede desactivar.');
				}
				$db->execute('UPDATE empresa SET empresa_nombre = ?, empresa_nit = ?, empresa_correo = ?, empresa_telefono = ?, empresa_estado = ? WHERE empresa_id = ?', array_merge(array_values($nuevo), array($id)));
			} else {
				$antes = array();
				$db->execute("INSERT INTO empresa (empresa_nombre, empresa_nit, empresa_correo, empresa_telefono, empresa_estado, empresa_tipo, empresa_fecha) VALUES (?, ?, ?, ?, ?, 'proveedor', ?)", array_merge(array_values($nuevo), array(date('Y-m-d H:i:s'))));
				$id = $db->getInsertId();
			}
			Core_Model_Auditoria::registrar($antes ? 'empresa.editar' : 'empresa.crear', array('entidad' => 'empresa', 'entidad_id' => $id, 'antes' => $antes, 'despues' => $nuevo));
			return $id;
		});
	}

	/**
	 * Crea o edita un usuario. Quien lo hace solo asigna roles cuyos permisos
	 * tiene; los roles que ya tenia la cuenta y el no puede tocar se conservan.
	 */
	public static function guardarUsuario($id, array $d, array $roles)
	{
		$db = self::_db();
		$yo = Core_Model_Sesion::usuario();
		$empresa = (int) $d['user_empresa_id'];
		$todas = Core_Model_Permisos::puede('usuarios.administrar_todos');
		if (!$todas && !(Core_Model_Permisos::puede('usuarios.administrar') && $empresa === (int) $yo->user_empresa_id)
			&& !(!$id && Core_Model_Permisos::puede('empresas.administrar'))) {
			throw new Core_Model_Aviso('No puede administrar usuarios de esa empresa.');
		}
		$antes = $id ? (array) (new Core_Model_DbTable_User())->getById($id) : array();
		if ($id && (!$antes || !Core_Model_Permisos::puedeEditarUsuario((object) $antes))) {
			throw new Core_Model_Aviso('No puede modificar esa cuenta.');
		}

		$errores = array();
		foreach (array('user_names' => 'Escriba el nombre.', 'user_email' => 'Escriba el correo.', 'user_user' => 'Escriba el usuario.') as $campo => $m) {
			if (trim($d[$campo]) === '') {
				$errores[$campo] = $m;
			}
		}
		if (!isset($errores['user_email']) && !filter_var($d['user_email'], FILTER_VALIDATE_EMAIL)) {
			$errores['user_email'] = 'El correo no es válido.';
		}
		if ($db->execute('SELECT 1 FROM user WHERE user_user = ? AND user_id <> ?', array($d['user_user'], $id))->fetchAsObject()) {
			$errores['user_user'] = 'Ya existe una cuenta con ese usuario.';
		}
		if (!$db->execute('SELECT 1 FROM empresa WHERE empresa_id = ?', array($empresa))->fetchAsObject()) {
			$errores['user_empresa_id'] = 'Elija la empresa.';
		}
		$area = (int) (isset($d['user_area_id']) ? $d['user_area_id'] : 0) ?: null;
		if ($area && !$db->execute('SELECT 1 FROM area WHERE area_id = ? AND area_empresa = ?', array($area, $empresa))->fetchAsObject()) {
			$errores['user_area_id'] = 'El área no es de esa empresa.';
		}
		if ($errores) {
			throw new Core_Model_Aviso('Revise los datos del usuario.', $errores);
		}
		if ($id && (int) $yo->user_id === (int) $id && (int) $d['user_state'] !== 1) {
			throw new Core_Model_Aviso('No puede desactivar su propia cuenta.');
		}

		$nuevo = array('user_empresa_id' => $empresa, 'user_area_id' => $area, 'user_state' => (int) $d['user_state'] === 1 ? 1 : 2);
		foreach (array('user_names', 'user_email', 'user_user', 'user_cedula', 'user_telefono', 'user_telefono_oficina', 'user_cargo') as $campo) {
			$nuevo[$campo] = isset($d[$campo]) ? trim($d[$campo]) : '';
		}

		return $db->transaccion(function ($db) use ($id, $nuevo, $antes, $roles, $empresa) {
			if ($id) {
				$db->execute('UPDATE user SET ' . implode(' = ?, ', array_keys($nuevo)) . ' = ? WHERE user_id = ?', array_merge(array_values($nuevo), array($id)));
			} else {
				// Sin clave utilizable hasta que la persona la defina con su enlace.
				$alta = $nuevo + array('user_password' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT), 'user_level' => 2, 'user_date' => date('Y-m-d'));
				$db->execute('INSERT INTO user (' . implode(', ', array_keys($alta)) . ') VALUES (' . implode(', ', array_fill(0, count($alta), '?')) . ')', array_values($alta));
				$id = $db->getInsertId();
			}
			$previos = self::rolesDe($id);
			$tipo = $db->execute('SELECT empresa_tipo FROM empresa WHERE empresa_id = ?', array($empresa))->fetchAsObject()[0]->empresa_tipo;
			$final = array();
			foreach ($db->execute('SELECT rol_id, rol_nombre, rol_ambito FROM rol')->fetchAsObject() as $rol) {
				$tenia = isset($previos[$rol->rol_id]);
				$quiere = in_array((int) $rol->rol_id, array_map('intval', $roles), true);
				if ($rol->rol_ambito === 'opain' && $tipo !== 'opain') {
					$quiere = false;
				} elseif ($tenia !== $quiere && !Core_Model_Permisos::puedeOtorgarRol($rol->rol_id) && !self::_altaDeEmpresa($empresa)) {
					if ($quiere) {
						throw new Core_Model_Aviso("No puede asignar el rol {$rol->rol_nombre}.");
					}
					$quiere = $tenia;
				}
				if ($quiere) {
					$final[$rol->rol_id] = $rol->rol_nombre;
				}
			}
			$db->execute('DELETE FROM user_rol WHERE userrol_user = ?', array($id));
			foreach (array_keys($final) as $rolId) {
				$db->execute('INSERT INTO user_rol VALUES (?, ?)', array($id, $rolId));
			}
			Core_Model_Permisos::exigirSuperadministrador();
			Core_Model_Auditoria::registrar($antes ? 'usuario.editar' : 'usuario.crear', array(
				'entidad' => 'user', 'entidad_id' => $id,
				'antes' => $antes ? $antes + array('roles' => array_values($previos)) : array(),
				'despues' => $nuevo + array('roles' => array_values($final)),
			));
			return $id;
		});
	}

	/** Quien puede crear empresas asigna los roles de su cuenta principal. */
	protected static function _altaDeEmpresa($empresa)
	{
		return Core_Model_Permisos::puede('empresas.administrar')
			&& !self::_db()->execute('SELECT 1 FROM user_rol INNER JOIN user ON user_id = userrol_user WHERE user_empresa_id = ?', array($empresa))->fetchAsObject();
	}

	public static function rolesDe($userId)
	{
		$roles = array();
		foreach (self::_db()->execute('SELECT rol_id, rol_nombre FROM user_rol INNER JOIN rol ON rol_id = userrol_rol WHERE userrol_user = ? ORDER BY rol_orden', array($userId))->fetchAsObject() as $r) {
			$roles[$r->rol_id] = $r->rol_nombre;
		}
		return $roles;
	}

	protected static function _roles(array $codigos)
	{
		return array_map(fn($r) => $r->rol_id, self::_db()->execute('SELECT rol_id FROM rol WHERE rol_codigo IN (' . implode(',', array_fill(0, count($codigos), '?')) . ')', $codigos)->fetchAsObject());
	}

	/**
	 * Permisos puntuales de un usuario, por encima de sus roles.
	 *
	 * @param array $ajustes codigo => '' (segun su rol) | 'agregado' | 'quitado'
	 */
	public static function ajustarPermisos($userId, array $ajustes)
	{
		self::_db()->transaccion(function ($db) use ($userId, $ajustes) {
			$user = (new Core_Model_DbTable_User())->getById($userId);
			if (!$user || !Core_Model_Permisos::puedeEditarUsuario($user)) {
				throw new Core_Model_Aviso('No puede modificar esa cuenta.');
			}
			$antes = array();
			$despues = array();
			foreach (Core_Model_Permisos::detalle($userId) as $p) {
				$codigo = $p->permiso_codigo;
				$actual = (string) $p->userper_efecto;
				$nuevo = isset($ajustes[$codigo]) && in_array($ajustes[$codigo], array('agregado', 'quitado'), true) ? $ajustes[$codigo] : '';
				if (!array_key_exists($codigo, $ajustes) || $nuevo === $actual) {
					continue;
				}
				if (!$p->aplica) {
					throw new Core_Model_Aviso("«{$p->permiso_nombre}» es exclusivo de OPAIN.");
				}
				if (!Core_Model_Permisos::puedeOtorgar($codigo)) {
					throw new Core_Model_Aviso("No puede cambiar «{$p->permiso_nombre}» porque usted no lo tiene.");
				}
				$antes[$codigo] = $actual ?: 'según su rol';
				$despues[$codigo] = $nuevo ?: 'según su rol';
				$db->execute('DELETE FROM user_permiso WHERE userper_user = ? AND userper_permiso = ?', array($userId, $codigo));
				if ($nuevo !== '') {
					$db->execute('INSERT INTO user_permiso VALUES (?, ?, ?, ?, ?)', array($userId, $codigo, $nuevo, Core_Model_Sesion::usuario()->user_id, date('Y-m-d H:i:s')));
				}
			}
			if ($despues) {
				Core_Model_Permisos::exigirSuperadministrador();
				Core_Model_Auditoria::registrar('usuario.permisos', array('entidad' => 'user', 'entidad_id' => $userId, 'antes' => $antes, 'despues' => $despues));
			}
		});
	}

	/** Cambia la plantilla de un rol: afecta a todos los que lo tienen. */
	public static function guardarRol($rolId, array $codigos)
	{
		if (!Core_Model_Permisos::puede(Core_Model_Permisos::SUPER)) {
			throw new Core_Model_Aviso('Solo un superadministrador cambia las plantillas.');
		}
		self::_db()->transaccion(function ($db) use ($rolId, $codigos) {
			$rol = $db->execute('SELECT * FROM rol WHERE rol_id = ? FOR UPDATE', array($rolId))->fetchAsObject();
			if (!$rol) {
				throw new Core_Model_Aviso('El rol no existe.');
			}
			$lista = fn() => array_map(fn($r) => $r->rolper_permiso, $db->execute('SELECT rolper_permiso FROM rol_permiso WHERE rolper_rol = ? ORDER BY 1', array($rolId))->fetchAsObject());
			$antes = $lista();
			$db->execute('DELETE FROM rol_permiso WHERE rolper_rol = ?', array($rolId));
			foreach (array_unique(array_filter($codigos, 'is_string')) as $c) {
				$db->execute("INSERT INTO rol_permiso SELECT ?, permiso_codigo FROM permiso WHERE permiso_codigo = ? AND (permiso_ambito = 'todos' OR ? = 'opain')", array($rolId, $c, $rol[0]->rol_ambito));
			}
			Core_Model_Permisos::exigirSuperadministrador();
			Core_Model_Auditoria::registrar('rol.editar', array('entidad' => 'rol', 'entidad_id' => $rolId, 'antes' => array('permisos' => $antes), 'despues' => array('permisos' => $lista())));
		});
	}

	/** Usuarios de una empresa (0 = todas). Devuelve array(total, funcion para leer una pagina). */
	public static function buscar($empresa, $q = '', $estado = 0)
	{
		$where = '1 = 1';
		$p = array();
		if ($empresa) {
			$where .= ' AND user_empresa_id = ?';
			$p[] = (int) $empresa;
		}
		if ($q !== '') {
			$where .= ' AND (user_names LIKE ? OR user_user LIKE ? OR user_email LIKE ? OR empresa_nombre LIKE ?)';
			array_push($p, "%$q%", "%$q%", "%$q%", "%$q%");
		}
		if ($estado) {
			$where .= ' AND user_state = ?';
			$p[] = (int) $estado;
		}
		$from = "FROM user INNER JOIN empresa ON empresa_id = user_empresa_id WHERE $where";
		$total = self::_db()->execute("SELECT COUNT(*) AS n $from", $p)->fetchAsObject()[0]->n;
		return array($total, fn($desde, $cuantos = 25) => self::_db()->execute("SELECT user_id, user_names, user_user, user_email, user_state, user_cargo, user_empresa_id, empresa_nombre,
			(SELECT GROUP_CONCAT(rol_nombre ORDER BY rol_orden SEPARATOR ', ') FROM user_rol INNER JOIN rol ON rol_id = userrol_rol WHERE userrol_user = user_id) AS roles
			$from ORDER BY user_names LIMIT " . (int) $desde . ', ' . (int) $cuantos, $p)->fetchAsObject());
	}

	/** Roles que la persona conectada puede dar. */
	public static function rolesOtorgables()
	{
		$opain = Core_Model_Sesion::usuario()->empresa_tipo === 'opain';
		return array_filter(self::_db()->execute('SELECT * FROM rol ORDER BY rol_orden')->fetchAsObject(), fn($r) => ($opain || $r->rol_ambito === 'todos') && Core_Model_Permisos::puedeOtorgarRol($r->rol_id));
	}

	/** Envia el enlace para definir la clave, o explica que no salio. */
	public static function invitar($userId, $nueva = false)
	{
		if (!Core_Model_Invitacion::enviar($userId, 'invitacion')) {
			throw new Core_Model_Aviso($nueva ? 'El usuario quedó creado, pero el correo no salió. Reenvíe la invitación.' : 'El correo no salió. Intente más tarde.');
		}
	}
}
