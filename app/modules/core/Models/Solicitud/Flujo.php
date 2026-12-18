<?php

/**
 * Todo lo que le pasa a una solicitud. Cada operacion bloquea la fila, valida
 * permiso y estado, y guarda en una sola transaccion el cambio, la auditoria y
 * los avisos: o queda todo, o no queda nada.
 */
class Core_Model_Solicitud_Flujo
{
	protected static function _db()
	{
		return App::getDbConnection();
	}

	protected static function _yo()
	{
		return Core_Model_Sesion::usuario();
	}

	/* ---------- Que puede hacer quien esta conectado ---------- */

	/** Duenno por el lado de OPAIN: quien la inicio, o alguien con permiso que ve todas. */
	protected static function _esDeOpain($s)
	{
		$yo = self::_yo();
		return $yo->empresa_tipo === 'opain' && ((int) $s->solicitud_solicitante === (int) $yo->user_id || Core_Model_Permisos::puede('solicitud.ver_todas'));
	}

	protected static function _esDelProveedor($s)
	{
		$yo = self::_yo();
		return $yo->empresa_tipo !== 'opain' && $s->solicitud_empresa && (int) $s->solicitud_empresa === (int) $yo->user_empresa_id;
	}

	/** Borrador de un proveedor: OPAIN todavia no lo ve. */
	protected static function _esBorradorDelProveedor($s)
	{
		return $s->solicitud_estado === 'borrador' && $s->solicitud_iniciador && self::_esDelProveedor($s);
	}

	/** Puede iniciar una solicitud, desde OPAIN o desde un proveedor. */
	public static function puedeIniciar()
	{
		$yo = self::_yo();
		if (!$yo) {
			return false;
		}
		return $yo->empresa_tipo === 'opain' ? Core_Model_Permisos::puede('solicitud.crear') : Core_Model_Permisos::puede('solicitud.iniciar') && Core_Model_Permisos::puede('solicitud.completar');
	}

	/** Unica tabla de quien puede que. La usan las pantallas y las operaciones. */
	public static function puede($accion, $s)
	{
		$yo = self::_yo();
		if (!$yo) {
			return false;
		}
		$e = $s->solicitud_estado;
		$p = fn($c) => Core_Model_Permisos::puede($c);
		$responsable = $s->solicitud_responsable && (int) $s->solicitud_responsable === (int) $yo->user_id;
		switch ($accion) {
			case 'asignar': return $e === 'borrador' && !$s->solicitud_iniciador && $p('solicitud.crear') && self::_esDeOpain($s);
			case 'tomar': return in_array($e, array('pendiente_proveedor', 'con_observaciones')) && !$s->solicitud_responsable && $p('solicitud.completar') && self::_esDelProveedor($s);
			case 'liberar': return in_array($e, array('en_proveedor', 'con_observaciones')) && $responsable && self::_esDelProveedor($s);
			case 'reasignar': return (in_array($e, array('pendiente_proveedor', 'en_proveedor', 'revision_opain', 'con_observaciones')) || self::_esBorradorDelProveedor($s)) && $p('solicitud.reasignar') && self::_esDelProveedor($s);
			case 'revisar': return $e === 'revision_opain' && $p('solicitud.revisar') && self::_esDeOpain($s);
			case 'transferir': return $e === 'revision_opain' && $s->solicitud_iniciador && $p('solicitud.revisar') && self::_esDeOpain($s);
			case 'decidir': return $e === 'en_comite' && (bool) Core_Model_Comite::misCargos();
			case 'cancelar': return self::_esBorradorDelProveedor($s) ? $responsable || $p('solicitud.reasignar') : Core_Model_Solicitud_Estados::permite($e, 'cancelada') && $p('solicitud.cancelar') && self::_esDeOpain($s);
			case 'ejecutar': return $e === 'aprobada' && ($p('solicitud.cerrar') && self::_esDeOpain($s) || $responsable && $p('solicitud.completar') && self::_esDelProveedor($s));
			case 'cerrar': return $e === 'ejecutada' && $p('solicitud.cerrar') && self::_esDeOpain($s);
			case 'comentar': return !in_array($e, array('borrador', 'cancelada', 'cerrada')) && Core_Model_Permisos::puedeAlguno(array('solicitud.crear', 'solicitud.revisar', 'solicitud.completar', 'comite.asistir', 'comite.decidir', 'comite.sesiones'));
			case 'ticket': return !in_array($e, array('cancelada', 'cerrada')) && Core_Model_Permisos::puedeAlguno(array('solicitud.crear', 'comite.sesiones')) && self::_esDeOpain($s);
		}
		return false;
	}

	public static function puedeEditar($s, array $seccion, $fila)
	{
		$yo = self::_yo();
		if (!$yo) {
			return false;
		}
		$e = $s->solicitud_estado;
		if ($seccion['responsable'] === 'secretario') {
			return $e === 'en_comite' && Core_Model_Permisos::puede('comite.sesiones');
		}
		if (!$fila->solsec_abierta) {
			return false;
		}
		if ($seccion['responsable'] === 'opain') {
			// Si la inicio un proveedor, OPAIN llena su parte al revisarla.
			return in_array($e, $s->solicitud_iniciador ? array('revision_opain', 'con_observaciones') : array('borrador', 'con_observaciones')) && Core_Model_Permisos::puede('solicitud.crear') && self::_esDeOpain($s);
		}
		return (in_array($e, array('en_proveedor', 'con_observaciones')) || self::_esBorradorDelProveedor($s)) && (int) $s->solicitud_responsable === (int) $yo->user_id
			&& Core_Model_Permisos::puede('solicitud.completar') && self::_esDelProveedor($s);
	}

	/* ---------- Piezas comunes ---------- */

	/**
	 * Bloquea la solicitud, comprueba la accion y ejecuta el trabajo en una
	 * transaccion. Los correos salen despues, cuando el cambio ya es definitivo.
	 */
	public static function operar($id, $accion, callable $trabajo)
	{
		Core_Model_Correo::descartar();
		$r = self::_db()->transaccion(function ($db) use ($id, $accion, $trabajo) {
			$s = Core_Model_Alcance::solicitud($id, true);
			if (!$s) {
				throw new Core_Model_Aviso('La solicitud no existe o no tiene acceso a ella.');
			}
			if ($accion !== null && !self::puede($accion, $s)) {
				throw new Core_Model_Aviso('No se pudo: la solicitud está «' . Core_Model_Solicitud_Estados::info($s->solicitud_estado)['nombre'] . '» y esa acción no está disponible para usted.');
			}
			return $trabajo($s, $db);
		});
		Core_Model_Correo::enviarAcumulados();
		return $r;
	}

	/** Cambia de estado. Es el unico lugar que escribe solicitud_estado. */
	public static function cambiar($s, $estado, array $campos = array(), $accion = 'solicitud.estado')
	{
		if (!Core_Model_Solicitud_Estados::permite($s->solicitud_estado, $estado)) {
			throw new Core_Model_Aviso('Una solicitud «' . Core_Model_Solicitud_Estados::info($s->solicitud_estado)['nombre'] . '» no puede pasar a «' . Core_Model_Solicitud_Estados::info($estado)['nombre'] . '».');
		}
		self::_actualizar($s, array('solicitud_estado' => $estado) + $campos, $accion);
	}

	protected static function _actualizar($s, array $campos, $accion)
	{
		$antes = array_intersect_key((array) $s, $campos);
		self::_db()->execute('UPDATE solicitud SET ' . implode(' = ?, ', array_keys($campos)) . ' = ? WHERE solicitud_id = ?', array_merge(array_values($campos), array($s->solicitud_id)));
		if ($accion) {
			Core_Model_Auditoria::registrar($accion, array('entidad' => 'solicitud', 'entidad_id' => $s->solicitud_id, 'solicitud' => $s->solicitud_id, 'antes' => $antes, 'despues' => $campos));
		}
		foreach ($campos as $k => $v) {
			$s->$k = $v;
		}
	}

	public static function avisar($s, array $users, $titulo, $texto)
	{
		Core_Model_Correo::avisar($users, "{$s->solicitud_codigo}: $titulo", "{$s->solicitud_titulo}\n\n$texto", '/page/solicitud/ver?id=' . Core_Model_IdCrypt::encrypt($s->solicitud_id));
	}

	/** Usuarios activos de una empresa con alguno de estos permisos. */
	public static function conPermiso(array $permisos, $empresa)
	{
		$ids = array();
		foreach (self::_db()->execute('SELECT user_id FROM user WHERE user_state = 1 AND user_empresa_id = ?', array($empresa))->fetchAsObject() as $u) {
			if (array_intersect_key(Core_Model_Permisos::de($u->user_id), array_flip($permisos))) {
				$ids[] = (int) $u->user_id;
			}
		}
		return $ids;
	}

	public static function opain()
	{
		return (int) self::_db()->execute("SELECT MIN(empresa_id) AS id FROM empresa WHERE empresa_tipo = 'opain'")->fetchAsObject()[0]->id;
	}

	/** Quien la tiene en el proveedor, o todo su equipo si nadie la ha tomado. */
	public static function delProveedor($s)
	{
		return $s->solicitud_responsable ? array($s->solicitud_responsable) : ($s->solicitud_empresa ? self::conPermiso(array('solicitud.completar'), $s->solicitud_empresa) : array());
	}

	/**
	 * Personas de OPAIN a quienes un proveedor les puede dirigir una solicitud.
	 * Los superadministradores no salen: administran la plataforma.
	 */
	public static function encargados()
	{
		$opain = self::opain();
		$ids = array_diff(array_intersect(self::conPermiso(array('solicitud.crear'), $opain), self::conPermiso(array('solicitud.revisar'), $opain)), self::conPermiso(array(Core_Model_Permisos::SUPER), $opain));
		return $ids ? self::_db()->execute('SELECT user_id, user_names, user_cargo FROM user WHERE user_id IN (' . implode(',', $ids) . ') ORDER BY user_names')->fetchAsObject() : array();
	}

	protected static function _exigirEncargado($persona)
	{
		if (!in_array((int) $persona, array_map(fn($u) => (int) $u->user_id, self::encargados()), true)) {
			throw new Core_Model_Aviso('Elija a una persona de OPAIN de la lista.', array('persona' => 'Elija a una persona de OPAIN de la lista.'));
		}
	}

	/** Datos del perfil que pide una seccion. */
	protected static function _delPerfil(array $seccion, $user)
	{
		$r = array();
		foreach ($seccion['campos'] as $c) {
			if (!empty($c['perfil']) && isset($user->{$c['perfil']})) {
				$r[$c['clave']] = (string) $user->{$c['perfil']};
			}
		}
		return $r;
	}

	/** Precarga las secciones de OPAIN con el perfil de quien queda encargado. Devuelve las columnas por guardar. */
	protected static function _encargar($s, $persona)
	{
		$u = self::_db()->execute('SELECT u.user_id, u.user_names, u.user_cedula, u.user_email, u.user_telefono, u.user_telefono_oficina, u.user_cargo, u.user_area_id, a.area_nombre FROM user u LEFT JOIN area a ON a.area_id = u.user_area_id WHERE u.user_id = ?', array($persona))->fetchAsObject()[0];
		$x = new Core_Model_Solicitud_Expediente($s);
		foreach ($x->formato->secciones as $clave => $sec) {
			if ($sec['responsable'] === 'opain') {
				// Lo que el perfil nuevo no trae queda vacio: no puede seguir siendo de otra persona.
				$perfil = array_column(array_filter($sec['campos'], fn($c) => !empty($c['perfil'])), 'clave');
				$r = self::_delPerfil($sec, $u) + array_diff_key($x->secciones[$clave]->respuestas, array_flip($perfil));
				self::_db()->execute('UPDATE solicitud_seccion SET solsec_respuestas = ?, solsec_version = solsec_version + 1, solsec_user = ?, solsec_fecha = ? WHERE solsec_solicitud = ? AND solsec_clave = ?', array(self::_json($r), self::_yo()->user_id, date('Y-m-d H:i:s'), $s->solicitud_id, $clave));
			}
		}
		return array('solicitud_solicitante' => $u->user_id, 'solicitud_area' => $u->user_area_id);
	}

	/** Abre o cierra la parte de OPAIN en una solicitud que inicio un proveedor. */
	protected static function _parteDeOpain($s, $abierta)
	{
		if (!$s->solicitud_iniciador) {
			return;
		}
		$claves = array_keys(array_filter(Core_Model_Formato::cargar($s->solicitud_version)->secciones, fn($sec) => $sec['responsable'] === 'opain'));
		if (!$abierta) {
			self::_auditarSecciones($s, $claves);
		}
		foreach ($claves as $clave) {
			self::_db()->execute('UPDATE solicitud_seccion SET solsec_abierta = ? WHERE solsec_solicitud = ? AND solsec_clave = ?', array($abierta ? 1 : 0, $s->solicitud_id, $clave));
		}
	}

	/* ---------- Operaciones ---------- */

	/**
	 * Inicia una solicitud. Desde OPAIN, quien la crea la lleva y elige la
	 * empresa. Desde un proveedor, queda a nombre de quien la crea y va dirigida
	 * a la persona de OPAIN que elige; OPAIN la ve cuando se envia.
	 */
	public static function crear(array $d)
	{
		$yo = self::_yo();
		if (!self::puedeIniciar()) {
			throw new Core_Model_Aviso('No tiene permiso para iniciar solicitudes.');
		}
		$opain = $yo->empresa_tipo === 'opain';
		return self::_db()->transaccion(function ($db) use ($d, $yo, $opain) {
			$errores = array();
			if ($d['titulo'] === '') {
				$errores['titulo'] = 'Escriba un título.';
			} elseif (mb_strlen($d['titulo']) > 255) {
				$errores['titulo'] = 'El título admite hasta 255 caracteres.';
			}
			if ($d['encargo'] === '') {
				$errores['encargo'] = $opain ? 'Cuente al proveedor qué se necesita.' : 'Cuente a OPAIN qué se va a cambiar y por qué.';
			}
			if (!$db->execute("SELECT 1 FROM formato_version WHERE version_id = ? AND version_estado = 'publicada'", array($d['version']))->fetchAsObject()) {
				$errores['version'] = 'Elija el formato.';
			}
			if ($opain) {
				self::_proveedor($d['empresa'], $errores);
			} else {
				// La empresa sale de la sesion, nunca de lo que llega en el formulario.
				$d['empresa'] = $yo->user_empresa_id;
				$d['ticket'] = '';
				try {
					self::_exigirEncargado($d['persona'] ?? 0);
				} catch (Core_Model_Aviso $e) {
					$errores += $e->campos;
				}
			}
			if ($errores) {
				throw new Core_Model_Aviso('Revise los datos.', $errores);
			}
			$anio = (int) date('Y');
			$db->execute('INSERT INTO consecutivo VALUES (?, 1) ON DUPLICATE KEY UPDATE consecutivo_numero = consecutivo_numero + 1', array($anio));
			$n = $db->execute('SELECT consecutivo_numero AS n FROM consecutivo WHERE consecutivo_anio = ?', array($anio))->fetchAsObject()[0]->n;
			$fila = array(
				'solicitud_codigo' => sprintf('CC-%d-%04d', $anio, $n), 'solicitud_ticket' => mb_substr($d['ticket'], 0, 60), 'solicitud_version' => $d['version'],
				'solicitud_titulo' => $d['titulo'], 'solicitud_encargo' => $d['encargo'], 'solicitud_empresa' => $d['empresa'],
				'solicitud_area' => $opain ? $yo->user_area_id : null, 'solicitud_solicitante' => $opain ? $yo->user_id : $d['persona'], 'solicitud_fecha' => date('Y-m-d H:i:s'),
			) + ($opain ? array() : array('solicitud_iniciador' => $yo->user_id, 'solicitud_responsable' => $yo->user_id));
			$db->execute('INSERT INTO solicitud (' . implode(', ', array_keys($fila)) . ') VALUES (' . implode(', ', array_fill(0, count($fila), '?')) . ')', array_values($fila));
			$id = $db->getInsertId();
			$formato = Core_Model_Formato::cargar($d['version']);
			foreach ($formato->secciones as $clave => $seccion) {
				$r = $opain && $seccion['responsable'] === 'opain' ? self::_delPerfil($seccion, $yo) : array();
				foreach ($seccion['campos'] as $c) {
					if (!empty($c['papel']) && $c['papel'] === 'titulo') {
						$r[$c['clave']] = $d['titulo'];
					}
				}
				$db->execute("INSERT INTO solicitud_seccion (solsec_solicitud, solsec_clave, solsec_respuestas, solsec_auditada, solsec_abierta) VALUES (?, ?, ?, '{}', ?)", array($id, $clave, self::_json($r), in_array($seccion['responsable'], $opain ? array('opain') : array('proveedor', 'ambos')) ? 1 : 0));
			}
			Core_Model_Auditoria::registrar('solicitud.crear', array('entidad' => 'solicitud', 'entidad_id' => $id, 'solicitud' => $id, 'despues' => $fila));
			return $id;
		});
	}

	protected static function _proveedor($empresa, array &$errores)
	{
		if (!self::_db()->execute("SELECT 1 FROM empresa WHERE empresa_id = ? AND empresa_tipo = 'proveedor' AND empresa_estado = 1", array($empresa))->fetchAsObject()) {
			$errores['empresa'] = 'Elija una empresa proveedora activa.';
		}
	}

	protected static function _json(array $v)
	{
		return $v ? json_encode($v, JSON_UNESCAPED_UNICODE) : '{}';
	}

	/**
	 * Guarda una seccion. El autoguardado no audita cada vez; la diferencia
	 * queda registrada al guardar, liberar o enviar.
	 *
	 * @param int $version la que tenia quien edita: si otra ventana guardo despues, se rechaza
	 * @return int version nueva
	 */
	public static function guardarSeccion($id, $clave, array $entrada, $version, $auto = false)
	{
		return self::operar($id, null, function ($s, $db) use ($clave, $entrada, $version, $auto) {
			$x = new Core_Model_Solicitud_Expediente($s);
			if (!isset($x->formato->secciones[$clave]) || !self::puedeEditar($s, $x->formato->secciones[$clave], $x->secciones[$clave])) {
				throw new Core_Model_Aviso('Esta sección ya no está disponible para editar.');
			}
			$fila = $x->secciones[$clave];
			if ((int) $fila->solsec_version !== (int) $version) {
				throw new Core_Model_Aviso('Esta sección se guardó desde otra ventana. Recargue la página para ver la última versión.', array('conflicto' => ''));
			}
			$r = Core_Model_Formato_Validador::limpiar($x->formato->secciones[$clave], $entrada);
			// Se guardan ya con las horas de los planes, para quien lea la base directamente.
			$todo = Core_Model_Formato_Plan::completar($x->formato->campos, $r + $x->valores);
			$r = array_intersect_key($todo, array_flip(array_column($x->formato->secciones[$clave]['campos'], 'clave')));
			$db->execute('UPDATE solicitud_seccion SET solsec_respuestas = ?, solsec_version = solsec_version + 1, solsec_user = ?, solsec_fecha = ? WHERE solsec_solicitud = ? AND solsec_clave = ?', array(self::_json($r), self::_yo()->user_id, date('Y-m-d H:i:s'), $s->solicitud_id, $clave));
			self::_columnas($s, $x->formato, $todo);
			if (!$auto) {
				self::_auditarSecciones($s, array($clave));
			}
			return (int) $version + 1;
		});
	}

	/** Copia a columnas lo que usan los filtros y el calendario. */
	protected static function _columnas($s, $formato, array $v)
	{
		$de = fn($papel) => ($k = $formato->papel($papel)) && isset($v[$k]) ? $v[$k] : '';
		$campos = array('solicitud_urgencia' => (string) $de('urgencia'), 'solicitud_inicio' => null, 'solicitud_fin' => null);
		if ($de('titulo') !== '') {
			$campos['solicitud_titulo'] = mb_substr(preg_replace('/\s+/', ' ', $de('titulo')), 0, 255);
		}
		$inicio = DateTime::createFromFormat('!Y-m-d H:i', (string) $de('inicio'));
		if ($inicio) {
			$horas = is_numeric($de('duracion')) ? min(8760, max(0, (float) $de('duracion'))) : 0;
			$campos['solicitud_inicio'] = $inicio->format('Y-m-d H:i:s');
			$campos['solicitud_fin'] = date('Y-m-d H:i:s', $inicio->getTimestamp() + (int) round($horas * 3600));
		}
		self::_actualizar($s, $campos, null);
	}

	protected static function _auditarSecciones($s, array $claves)
	{
		foreach ($claves as $clave) {
			$f = self::_db()->execute('SELECT solsec_respuestas AS r, solsec_auditada AS a FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = ?', array($s->solicitud_id, $clave))->fetchAsObject()[0];
			if ($f->r !== $f->a) {
				Core_Model_Auditoria::registrar('solicitud.editar', array('entidad' => 'seccion:' . $clave, 'entidad_id' => $s->solicitud_id, 'solicitud' => $s->solicitud_id, 'antes' => json_decode($f->a, true), 'despues' => json_decode($f->r, true)));
				self::_db()->execute('UPDATE solicitud_seccion SET solsec_auditada = solsec_respuestas WHERE solsec_solicitud = ? AND solsec_clave = ?', array($s->solicitud_id, $clave));
			}
		}
	}

	/** Valida y cierra las secciones que quien envia tiene abiertas. */
	protected static function _cerrarMias($s)
	{
		$x = new Core_Model_Solicitud_Expediente($s);
		$mias = array_values(array_filter($x->editables(), fn($c) => $x->formato->secciones[$c]['responsable'] !== 'secretario'));
		if (!$mias) {
			throw new Core_Model_Aviso('No tiene secciones por enviar.');
		}
		$faltan = array();
		foreach ($mias as $c) {
			if ($n = count($x->errores($c))) {
				$faltan[$c] = $x->formato->secciones[$c]['titulo'] . ': ' . $n . ($n === 1 ? ' campo por corregir' : ' campos por corregir');
			}
		}
		if ($faltan) {
			throw new Core_Model_Aviso('Todavía no se puede enviar.', $faltan);
		}
		self::_auditarSecciones($s, $mias);
		foreach ($mias as $c) {
			self::_db()->execute('UPDATE solicitud_seccion SET solsec_abierta = 0 WHERE solsec_solicitud = ? AND solsec_clave = ?', array($s->solicitud_id, $c));
			self::_db()->execute('UPDATE observacion SET observacion_resuelta = ? WHERE observacion_solicitud = ? AND observacion_seccion = ? AND observacion_resuelta IS NULL', array(date('Y-m-d H:i:s'), $s->solicitud_id, $c));
		}
		return $x;
	}

	/** Cierra la parte de OPAIN y la pasa a la empresa. */
	public static function asignar($id)
	{
		self::operar($id, 'asignar', function ($s, $db) {
			$errores = array();
			self::_proveedor($s->solicitud_empresa, $errores);
			if ($errores) {
				throw new Core_Model_Aviso($errores['empresa']);
			}
			$x = self::_cerrarMias($s);
			foreach ($x->formato->secciones as $clave => $sec) {
				if (in_array($sec['responsable'], array('proveedor', 'ambos'))) {
					$db->execute('UPDATE solicitud_seccion SET solsec_abierta = 1 WHERE solsec_solicitud = ? AND solsec_clave = ?', array($s->solicitud_id, $clave));
				}
			}
			self::cambiar($s, 'pendiente_proveedor', array('solicitud_asignada' => date('Y-m-d H:i:s')), 'solicitud.asignar');
			self::avisar($s, self::conPermiso(array('solicitud.completar', 'usuarios.administrar'), $s->solicitud_empresa), 'OPAIN le asignó una solicitud', "Entre para tomarla y completarla.\n\nQué se necesita: {$s->solicitud_encargo}");
		});
	}

	public static function tomar($id)
	{
		self::operar($id, null, function ($s) {
			$yo = self::_yo();
			if ($s->solicitud_responsable) {
				$quien = Core_Model_Solicitud_Expediente::nombres($s)->responsable;
				throw new Core_Model_Aviso((int) $s->solicitud_responsable === (int) $yo->user_id ? 'Usted ya tiene esta solicitud.' : "$quien ya tomó esta solicitud.");
			}
			if (!self::puede('tomar', $s)) {
				throw new Core_Model_Aviso('Esta solicitud no se puede tomar.');
			}
			$campos = array('solicitud_responsable' => $yo->user_id);
			$s->solicitud_estado === 'pendiente_proveedor' ? self::cambiar($s, 'en_proveedor', $campos, 'solicitud.tomar') : self::_actualizar($s, $campos, 'solicitud.tomar');
			self::avisar($s, array($s->solicitud_solicitante), 'El proveedor tomó la solicitud', "{$yo->user_names}, de {$yo->empresa_nombre}, la está completando.");
		});
	}

	public static function liberar($id)
	{
		self::operar($id, 'liberar', function ($s) {
			self::_auditarSecciones($s, array_keys((new Core_Model_Solicitud_Expediente($s))->secciones));
			$campos = array('solicitud_responsable' => null);
			$s->solicitud_estado === 'en_proveedor' ? self::cambiar($s, 'pendiente_proveedor', $campos, 'solicitud.liberar') : self::_actualizar($s, $campos, 'solicitud.liberar');
		});
	}

	public static function reasignar($id, $userId)
	{
		self::operar($id, 'reasignar', function ($s) use ($userId) {
			if (!in_array((int) $userId, self::conPermiso(array('solicitud.completar'), $s->solicitud_empresa), true)) {
				throw new Core_Model_Aviso('Elija a una persona activa de su empresa que pueda completar solicitudes.');
			}
			self::_auditarSecciones($s, array_keys((new Core_Model_Solicitud_Expediente($s))->secciones));
			$campos = array('solicitud_responsable' => $userId);
			$s->solicitud_estado === 'pendiente_proveedor' ? self::cambiar($s, 'en_proveedor', $campos, 'solicitud.reasignar') : self::_actualizar($s, $campos, 'solicitud.reasignar');
			self::avisar($s, array($userId), 'Le asignaron esta solicitud', self::_yo()->user_names . ' le pasó esta solicitud para que la continúe.');
		});
	}

	/**
	 * Envia a revision lo diligenciado, o las correcciones.
	 *
	 * @param int|null $persona en el primer envio de un proveedor, quien la recibe en OPAIN; null deja la elegida al crearla
	 */
	public static function enviar($id, $persona = null)
	{
		self::operar($id, null, function ($s, $db) use ($persona) {
			$primera = self::_esBorradorDelProveedor($s);
			if (!$primera && !in_array($s->solicitud_estado, array('en_proveedor', 'con_observaciones'))) {
				throw new Core_Model_Aviso('Esta solicitud no está pendiente de envío.');
			}
			if ($primera) {
				// La persona elegida al crearla pudo salir de OPAIN o perder el permiso.
				$persona = $persona ?: $s->solicitud_solicitante;
				self::_exigirEncargado($persona);
			}
			$x = self::_cerrarMias($s);
			foreach ($db->execute('SELECT solsec_clave FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_abierta = 1', array($s->solicitud_id))->fetchAsObject() as $f) {
				if ($x->formato->secciones[$f->solsec_clave]['responsable'] !== 'secretario') {
					return; // falta la otra parte: sigue con observaciones
				}
			}
			$campos = $primera ? self::_encargar($s, $persona) + array('solicitud_asignada' => date('Y-m-d H:i:s')) : array();
			self::cambiar($s, 'revision_opain', $campos, 'solicitud.enviar');
			self::_parteDeOpain($s, true);
			if ($primera) {
				self::avisar($s, array($s->solicitud_solicitante), self::_yo()->empresa_nombre . ' inició una solicitud para su revisión', "Complete los datos de OPAIN y fírmela, o devuélvala con observaciones.\n\nQué se va a cambiar: {$s->solicitud_encargo}");
				return;
			}
			self::avisar($s, array($s->solicitud_solicitante), 'Lista para su revisión', 'El proveedor terminó su parte. Revísela para firmarla o devolverla con observaciones.');
		});
	}

	/** Pasa a otra persona de OPAIN una solicitud que inicio un proveedor. */
	public static function transferir($id, $persona)
	{
		self::operar($id, 'transferir', function ($s) use ($persona) {
			if ((int) $persona === (int) $s->solicitud_solicitante) {
				throw new Core_Model_Aviso('Esa persona ya la tiene. Elija a otra.');
			}
			self::_exigirEncargado($persona);
			self::_actualizar($s, self::_encargar($s, $persona), 'solicitud.transferir');
			self::avisar($s, array($persona), 'Le pasaron una solicitud para su revisión', self::_yo()->user_names . ' le pasó esta solicitud. Complete los datos de OPAIN y fírmela, o devuélvala con observaciones.');
		});
	}

	/**
	 * Reabre secciones con observaciones. La usan la revision de OPAIN y la
	 * decision del comite.
	 *
	 * @param array $obs lista de [seccion, texto, origen]
	 */
	public static function observar($s, array $obs)
	{
		$x = new Core_Model_Solicitud_Expediente($s);
		$ahora = date('Y-m-d H:i:s');
		$avisa = array($s->solicitud_solicitante);
		$detalle = array();
		// Si quedara abierta sin señalarla, el reenvio del proveedor esperaria a OPAIN.
		self::_parteDeOpain($s, false);
		foreach ($obs as list($clave, $texto, $origen)) {
			if (!isset($x->formato->secciones[$clave]) || $x->formato->secciones[$clave]['responsable'] === 'secretario' || trim($texto) === '') {
				throw new Core_Model_Aviso('Cada sección señalada necesita su observación.');
			}
			self::_db()->execute('INSERT INTO observacion (observacion_solicitud, observacion_seccion, observacion_texto, observacion_origen, observacion_user, observacion_fecha) VALUES (?, ?, ?, ?, ?, ?)', array($s->solicitud_id, $clave, trim($texto), $origen, self::_yo()->user_id, $ahora));
			self::_db()->execute('UPDATE solicitud_seccion SET solsec_abierta = 1 WHERE solsec_solicitud = ? AND solsec_clave = ?', array($s->solicitud_id, $clave));
			if ($x->formato->secciones[$clave]['responsable'] !== 'opain') {
				$avisa = array_merge($avisa, self::delProveedor($s));
			}
			$detalle[] = $x->formato->secciones[$clave]['titulo'] . ': ' . trim($texto);
		}
		if (!$detalle) {
			throw new Core_Model_Aviso('Señale al menos una sección y escriba qué se debe corregir.');
		}
		self::cambiar($s, 'con_observaciones', array(), 'solicitud.observar');
		self::avisar($s, $avisa, 'Tiene observaciones por corregir', implode("\n", $detalle));
	}

	public static function devolver($id, array $textos)
	{
		self::operar($id, 'revisar', function ($s) use ($textos) {
			$obs = array();
			$secciones = Core_Model_Formato::cargar($s->solicitud_version)->secciones;
			foreach ($textos as $clave => $texto) {
				if (is_string($texto) && trim($texto) !== '') {
					if ($s->solicitud_iniciador && isset($secciones[$clave]) && $secciones[$clave]['responsable'] === 'opain') {
						throw new Core_Model_Aviso("«{$secciones[$clave]['titulo']}» la completa OPAIN: corríjala directamente, sin devolverla.");
					}
					$obs[] = array($clave, $texto, 'Revisión de OPAIN: ' . self::_yo()->user_names);
				}
			}
			self::observar($s, $obs);
		});
	}

	/**
	 * Lo que pone quien firma de las secciones internas de OPAIN: sus campos
	 * obligatorios (prioridad y tipo de cambio). Lo demas lo completa el secretario.
	 */
	public static function alFirmar($formato)
	{
		$r = array();
		foreach ($formato->secciones as $clave => $sec) {
			if ($sec['responsable'] === 'secretario') {
				$sec['campos'] = array_values(array_filter($sec['campos'], fn($c) => !empty($c['obligatorio']) && empty($c['condicion']['campo']) && !in_array($c['tipo'], array('archivo', 'tabla', 'calculado'))));
				if ($sec['campos']) {
					$r[$clave] = $sec;
				}
			}
		}
		return $r;
	}

	/**
	 * Firma la seccion 7, congela la revision y la pasa a decision del comite.
	 *
	 * @param array $tecnologia campo => valor, de lo que pide alFirmar()
	 */
	public static function firmar($id, $nombre, $rol, $acepta, array $tecnologia = array())
	{
		self::operar($id, 'revisar', function ($s, $db) use ($nombre, $rol, $acepta, $tecnologia) {
			if ($nombre === '' || $rol === '' || !$acepta) {
				throw new Core_Model_Aviso('Para firmar, escriba nombre y rol, y marque la aceptación.');
			}
			$x = new Core_Model_Solicitud_Expediente($s);
			foreach ($x->formato->secciones as $clave => $sec) {
				if ($sec['responsable'] !== 'secretario' && $x->errores($clave)) {
					if ($x->secciones[$clave]->solsec_abierta) {
						throw new Core_Model_Aviso("Antes de firmar, complete «{$sec['titulo']}».");
					}
					throw new Core_Model_Aviso("«{$sec['titulo']}» ya no cumple las reglas (por ejemplo, la fecha propuesta ya pasó). Devuélvala para que la corrijan.");
				}
			}
			$deciden = Core_Model_Comite::quienesDeciden();
			if (!$deciden) {
				throw new Core_Model_Aviso('Nadie puede decidir todavía. Pida que asignen una persona en «Cargos del comité».');
			}
			foreach (self::alFirmar($x->formato) as $clave => $sec) {
				$r = Core_Model_Formato_Validador::limpiar($sec, $tecnologia);
				if ($e = Core_Model_Formato_Validador::validar($sec, $r)) {
					throw new Core_Model_Aviso('Para firmar, complete: ' . implode(', ', array_map(fn($k) => $x->formato->campos[$k]['etiqueta'], array_keys($e))) . '.', $e);
				}
				$db->execute('UPDATE solicitud_seccion SET solsec_respuestas = ?, solsec_version = solsec_version + 1, solsec_user = ?, solsec_fecha = ? WHERE solsec_solicitud = ? AND solsec_clave = ?', array(self::_json($r + $x->secciones[$clave]->respuestas), self::_yo()->user_id, date('Y-m-d H:i:s'), $s->solicitud_id, $clave));
				self::_auditarSecciones($s, array($clave));
				$x->valores = $r + $x->valores;
			}
			self::_parteDeOpain($s, false);
			$ids = array();
			foreach ($x->archivos as $lista) {
				foreach ($lista as $a) {
					$ids[] = (int) $a->adjunto_id;
				}
			}
			$n = $s->solicitud_revision + 1;
			$db->execute('INSERT INTO solicitud_revision (revision_solicitud, revision_numero, revision_contenido, revision_firma_user, revision_firma_nombre, revision_firma_rol, revision_firma_ip, revision_fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array(
				$s->solicitud_id, $n, json_encode(array('valores' => $x->valores, 'adjuntos' => $ids), JSON_UNESCAPED_UNICODE), self::_yo()->user_id, mb_substr($nombre, 0, 190), mb_substr($rol, 0, 190), isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', date('Y-m-d H:i:s'),
			));
			self::cambiar($s, 'en_comite', array('solicitud_revision' => $n), 'solicitud.firmar');
			self::avisar($s, $deciden, 'Espera su decisión en el comité', "La firmó $nombre. Ábrala para aprobarla o devolverla. Basta con que decida una persona.");
		});
	}

	public static function cancelar($id, $motivo)
	{
		self::operar($id, 'cancelar', function ($s) use ($motivo) {
			if ($motivo === '') {
				throw new Core_Model_Aviso('Escriba el motivo de la cancelación.');
			}
			$asignada = $s->solicitud_asignada !== null;
			self::cambiar($s, 'cancelada', array('solicitud_motivo' => $motivo), 'solicitud.cancelar');
			if ($asignada) {
				self::avisar($s, array_merge(self::delProveedor($s), array($s->solicitud_solicitante)), 'Solicitud cancelada', "Motivo: $motivo");
			}
		});
	}

	public static function ejecutar($id, array $d)
	{
		self::operar($id, 'ejecutar', function ($s) use ($d) {
			$i = strtotime(str_replace('T', ' ', $d['inicio']));
			$f = strtotime(str_replace('T', ' ', $d['fin']));
			if (!in_array($d['resultado'], array('exitosa', 'revertida'), true) || !$i || !$f || $f <= $i || $f > time() + 300) {
				throw new Core_Model_Aviso('Indique el resultado y las horas reales. El fin debe ser posterior al inicio y no puede estar en el futuro.');
			}
			if ($d['resultado'] === 'revertida' && $d['nota'] === '') {
				throw new Core_Model_Aviso('Explique por qué se revirtió el cambio.');
			}
			self::cambiar($s, 'ejecutada', array('solicitud_resultado' => $d['resultado'], 'solicitud_resultado_nota' => $d['nota'], 'solicitud_ejecutada_inicio' => date('Y-m-d H:i:s', $i), 'solicitud_ejecutada_fin' => date('Y-m-d H:i:s', $f)), 'solicitud.ejecutar');
			self::avisar($s, array_merge(array($s->solicitud_solicitante), self::delProveedor($s)), 'Cambio ejecutado', ($d['resultado'] === 'exitosa' ? 'Se ejecutó con éxito.' : 'Se revirtió.') . ($d['nota'] !== '' ? "\n{$d['nota']}" : '') . "\nFalta aceptar los entregables para cerrarla.");
		});
	}

	public static function cerrar($id, $nota, $acepta)
	{
		self::operar($id, 'cerrar', function ($s) use ($nota, $acepta) {
			if (!$acepta) {
				throw new Core_Model_Aviso('Marque que revisó los entregables contra sus criterios de aceptación.');
			}
			self::cambiar($s, 'cerrada', array('solicitud_cierre_nota' => $nota), 'solicitud.cerrar');
			self::avisar($s, array_merge(array($s->solicitud_solicitante), self::delProveedor($s)), 'Solicitud cerrada', 'OPAIN aceptó los entregables.' . ($nota !== '' ? "\n$nota" : ''));
		});
	}

	public static function ticket($id, $ticket)
	{
		self::operar($id, 'ticket', fn($s) => self::_actualizar($s, array('solicitud_ticket' => mb_substr($ticket, 0, 60)), 'solicitud.ticket'));
	}

	/** Cambia la empresa mientras sigue en borrador. */
	public static function empresa($id, $empresa)
	{
		self::operar($id, 'asignar', function ($s) use ($empresa) {
			$errores = array();
			self::_proveedor($empresa, $errores);
			if ($errores) {
				throw new Core_Model_Aviso($errores['empresa']);
			}
			self::_actualizar($s, array('solicitud_empresa' => $empresa), 'solicitud.empresa');
		});
	}

	/** Solo quien lleva la solicitud le escribe al proveedor; lo del comite queda en OPAIN. */
	public static function puedeCompartir($s)
	{
		return $s->solicitud_asignada !== null && self::_esDeOpain($s) && Core_Model_Permisos::puede('solicitud.revisar');
	}

	/** Un comentario de OPAIN es interno, salvo que se comparta a proposito. */
	public static function comentar($id, $texto, $compartir = false)
	{
		self::operar($id, 'comentar', function ($s, $db) use ($texto, $compartir) {
			if ($texto === '') {
				throw new Core_Model_Aviso('Escriba el comentario.');
			}
			$opain = self::_yo()->empresa_tipo === 'opain';
			$db->execute('INSERT INTO comentario (comentario_solicitud, comentario_user, comentario_texto, comentario_interno, comentario_fecha) VALUES (?, ?, ?, ?, ?)', array($s->solicitud_id, self::_yo()->user_id, mb_substr($texto, 0, 5000), $opain && !($compartir && self::puedeCompartir($s)) ? 1 : 0, date('Y-m-d H:i:s')));
			Core_Model_Auditoria::registrar('solicitud.comentar', array('entidad' => 'comentario', 'entidad_id' => $db->getInsertId(), 'solicitud' => $s->solicitud_id));
		});
	}
}
