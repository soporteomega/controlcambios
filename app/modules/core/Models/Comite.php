<?php

use Core_Model_Solicitud_Flujo as Flujo;

/**
 * Sesiones del comite, agenda, decisiones y resultado. Es interno de OPAIN: a
 * los proveedores solo les llega el estado de su solicitud.
 */
class Core_Model_Comite
{
	const DECISIONES = array('aprobar' => array('Aprueba', 'ok', 'check'), 'observar' => array('Devuelve para corregir', 'warn', 'alerta'));
	const RESULTADOS = array('aprobada' => array('Aprobada', 'ok', 'check'), 'con_observaciones' => array('Devuelta para corregir', 'warn', 'alerta'), 'aplazada' => array('Aplazada', '', 'reloj'), 'cancelada' => array('Solicitud cancelada', '', 'x'));
	const ESTADOS = array('programada' => array('Programada', '', 'calendario'), 'convocada' => array('Convocada', 'cian', 'enviar'), 'en_curso' => array('En curso', 'purple', 'comite'), 'cerrada' => array('Cerrada', 'ok', 'candado'), 'cancelada' => array('Cancelada', 'danger', 'x'));

	protected static function _db()
	{
		return App::getDbConnection();
	}

	/* ---------- Consultas ---------- */

	/** Sesiones que puede ver: todas si las administra, o las de los comites donde participa. */
	protected static function _filtro()
	{
		if (Core_Model_Permisos::puedeAlguno(array('comite.sesiones', 'comite.administrar', 'auditoria.ver'))) {
			return array('1 = 1', array());
		}
		$yo = Core_Model_Sesion::usuario();
		if (!$yo || $yo->empresa_tipo !== 'opain' || !Core_Model_Permisos::puedeAlguno(array('comite.asistir', 'comite.decidir'))) {
			return array('1 = 0', array());
		}
		return array("(se.sesion_estado <> 'programada' AND (EXISTS (SELECT 1 FROM comite_miembro m WHERE m.miembro_comite = se.sesion_comite AND m.miembro_user = ?)
			OR EXISTS (SELECT 1 FROM comite_cargo c WHERE c.cargo_comite = se.sesion_comite AND c.cargo_estado = 1 AND ? IN (c.cargo_titular, c.cargo_suplente))))", array($yo->user_id, $yo->user_id));
	}

	public static function sesiones($extra = '1 = 1', array $p = array(), $orden = 'DESC', $limite = 100)
	{
		list($w, $q) = self::_filtro();
		return self::_db()->execute("SELECT se.*, c.comite_nombre, (SELECT COUNT(*) FROM sesion_item WHERE item_sesion = sesion_id) AS items FROM sesion se INNER JOIN comite c ON c.comite_id = se.sesion_comite WHERE $w AND $extra ORDER BY se.sesion_fecha " . ($orden === 'ASC' ? 'ASC' : 'DESC') . ' LIMIT ' . (int) $limite, array_merge($q, $p))->fetchAsObject();
	}

	public static function proximas()
	{
		return self::sesiones("se.sesion_estado IN ('programada', 'convocada', 'en_curso')", array(), 'ASC', 5);
	}

	public static function sesion($id)
	{
		$r = self::sesiones('se.sesion_id = ?', array((int) $id));
		return $r ? $r[0] : null;
	}

	/** Agenda, solo con las solicitudes que quien consulta puede ver. */
	public static function agenda($sesionId)
	{
		list($w, $p) = Core_Model_Alcance::filtro();
		$items = self::_db()->execute("SELECT i.*, s.*, e.empresa_nombre, r.revision_numero FROM sesion_item i INNER JOIN solicitud s ON s.solicitud_id = i.item_solicitud INNER JOIN solicitud_revision r ON r.revision_id = i.item_revision LEFT JOIN empresa e ON e.empresa_id = s.solicitud_empresa WHERE i.item_sesion = ? AND $w ORDER BY i.item_orden, i.item_id", array_merge(array($sesionId), $p))->fetchAsObject();
		foreach ($items as $i) {
			$i->cargos = self::cargosDe($i->item_id);
		}
		return $items;
	}

	/** Cargos que deciden un punto, con su decision si ya la tomaron. */
	public static function cargosDe($itemId)
	{
		return self::_db()->execute('SELECT c.*, a.*, t.user_names AS titular, u.user_names AS suplente FROM item_cargo ic INNER JOIN comite_cargo c ON c.cargo_id = ic.itemcar_cargo
			LEFT JOIN aprobacion a ON a.aprobacion_item = ic.itemcar_item AND a.aprobacion_cargo = c.cargo_id
			LEFT JOIN user t ON t.user_id = c.cargo_titular LEFT JOIN user u ON u.user_id = c.cargo_suplente
			WHERE ic.itemcar_item = ? ORDER BY c.cargo_orden, c.cargo_id', array($itemId))->fetchAsObject();
	}

	/** Puntos abiertos donde falta la decision de quien consulta. */
	public static function porDecidir()
	{
		if (!Core_Model_Permisos::puede('comite.decidir')) {
			return array();
		}
		$yo = Core_Model_Sesion::usuario()->user_id;
		return self::_db()->execute("SELECT DISTINCT i.item_sesion, i.item_id, s.solicitud_codigo, s.solicitud_titulo FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion INNER JOIN solicitud s ON s.solicitud_id = i.item_solicitud
			INNER JOIN item_cargo ic ON ic.itemcar_item = i.item_id INNER JOIN comite_cargo c ON c.cargo_id = ic.itemcar_cargo AND ? IN (c.cargo_titular, c.cargo_suplente)
			LEFT JOIN aprobacion a ON a.aprobacion_item = i.item_id AND a.aprobacion_cargo = c.cargo_id
			WHERE se.sesion_estado = 'en_curso' AND i.item_estado <> 'cerrado' AND a.aprobacion_id IS NULL", array($yo))->fetchAsObject();
	}

	/** Pasos por el comite de una solicitud. Un proveedor no ve ninguno. */
	public static function historial($solicitudId)
	{
		if (Core_Model_Zona::esProveedor()) {
			return array();
		}
		$h = self::_db()->execute("SELECT i.*, se.sesion_numero, se.sesion_fecha FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion WHERE i.item_solicitud = ? AND se.sesion_estado NOT IN ('cancelada') ORDER BY i.item_id DESC", array($solicitudId))->fetchAsObject();
		foreach ($h as $i) {
			$i->aprobaciones = array_values(array_filter(self::cargosDe($i->item_id), fn($c) => $c->aprobacion_id));
		}
		return $h;
	}

	public static function cargos($comiteId)
	{
		return self::_db()->execute('SELECT c.*, t.user_names AS titular, u.user_names AS suplente FROM comite_cargo c LEFT JOIN user t ON t.user_id = c.cargo_titular LEFT JOIN user u ON u.user_id = c.cargo_suplente WHERE cargo_comite = ? AND cargo_estado = 1 ORDER BY cargo_orden, cargo_id', array($comiteId))->fetchAsObject();
	}

	/** Todos los que participan: cargos y asistentes activos. */
	public static function participantes($sesion)
	{
		return self::_db()->execute("SELECT u.user_id, u.user_names, e.empresa_nombre, COALESCE(asi.asistencia_presente, 0) AS presente,
			(SELECT GROUP_CONCAT(CONCAT(c.cargo_nombre, IF(c.cargo_suplente = u.user_id, ' (suplente)', '')) SEPARATOR ', ') FROM comite_cargo c WHERE c.cargo_comite = ? AND c.cargo_estado = 1 AND u.user_id IN (c.cargo_titular, c.cargo_suplente)) AS cargo
			FROM user u INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id LEFT JOIN sesion_asistencia asi ON asi.asistencia_sesion = ? AND asi.asistencia_user = u.user_id
			WHERE asi.asistencia_presente = 1 OR (u.user_state = 1 AND (EXISTS (SELECT 1 FROM comite_miembro m WHERE m.miembro_comite = ? AND m.miembro_user = u.user_id) OR EXISTS (SELECT 1 FROM comite_cargo c WHERE c.cargo_comite = ? AND c.cargo_estado = 1 AND u.user_id IN (c.cargo_titular, c.cargo_suplente))))
			ORDER BY cargo IS NULL, u.user_names", array($sesion->sesion_comite, $sesion->sesion_id, $sesion->sesion_comite, $sesion->sesion_comite))->fetchAsObject();
	}

	/* ---------- Agenda (secretario) ---------- */

	/** Bloquea la sesion y ejecuta, si esta en uno de los estados dados. */
	protected static function _operar($sesionId, array $estados, callable $trabajo, $permiso = 'comite.sesiones')
	{
		return self::_db()->transaccion(function ($db) use ($sesionId, $estados, $trabajo, $permiso) {
			if ($permiso && !Core_Model_Permisos::puede($permiso)) {
				throw new Core_Model_Aviso('No tiene permiso para administrar la sesión.');
			}
			$r = $db->execute('SELECT * FROM sesion WHERE sesion_id = ? FOR UPDATE', array((int) $sesionId))->fetchAsObject();
			if (!$r || !in_array($r[0]->sesion_estado, $estados, true)) {
				throw new Core_Model_Aviso($r ? 'La sesión está «' . self::ESTADOS[$r[0]->sesion_estado][0] . '» y no permite ese cambio.' : 'La sesión no existe.');
			}
			return $trabajo($r[0], $db);
		});
	}

	protected static function _item($itemId, $sesion)
	{
		$r = self::_db()->execute('SELECT * FROM sesion_item WHERE item_id = ? AND item_sesion = ?', array((int) $itemId, $sesion->sesion_id))->fetchAsObject();
		if (!$r || $r[0]->item_estado === 'cerrado') {
			throw new Core_Model_Aviso($r ? 'Ese punto ya se cerró y su resultado no cambia.' : 'Ese punto no está en la agenda.');
		}
		return $r[0];
	}

	protected static function _auditar($accion, $sesion, array $despues, array $antes = array())
	{
		Core_Model_Auditoria::registrar($accion, array('entidad' => 'sesion', 'entidad_id' => $sesion->sesion_id, 'antes' => $antes, 'despues' => $despues));
	}

	protected static function _estado($sesion, $estado, array $mas = array())
	{
		$campos = array('sesion_estado' => $estado) + $mas;
		self::_db()->execute('UPDATE sesion SET ' . implode(' = ?, ', array_keys($campos)) . ' = ? WHERE sesion_id = ?', array_merge(array_values($campos), array($sesion->sesion_id)));
		self::_auditar('sesion.' . $estado, $sesion, $campos, array_intersect_key((array) $sesion, $campos));
	}

	public static function guardarSesion($id, array $d)
	{
		$t = DateTime::createFromFormat('!Y-m-d H:i', str_replace('T', ' ', $d['fecha']));
		if (!$t) {
			throw new Core_Model_Aviso('Indique la fecha y la hora de la sesión.');
		}
		$campos = array('sesion_tipo' => $d['tipo'] === 'extraordinaria' ? 'extraordinaria' : 'ordinaria', 'sesion_fecha' => $t->format('Y-m-d H:i:s'), 'sesion_lugar' => mb_substr($d['lugar'], 0, 255));
		if ($id) {
			self::_operar($id, array('programada', 'convocada'), function ($s, $db) use ($campos) {
				$db->execute('UPDATE sesion SET sesion_tipo = ?, sesion_fecha = ?, sesion_lugar = ? WHERE sesion_id = ?', array_merge(array_values($campos), array($s->sesion_id)));
				self::_auditar('sesion.editar', $s, $campos, array_intersect_key((array) $s, $campos));
				if ($s->sesion_estado === 'convocada' && ($s->sesion_fecha !== $campos['sesion_fecha'] || $s->sesion_lugar !== $campos['sesion_lugar'])) {
					$cuando = 'Nueva fecha: ' . Core_Model_Ui::fecha($campos['sesion_fecha']) . ($campos['sesion_lugar'] !== '' ? "\nLugar: {$campos['sesion_lugar']}" : '');
					self::_avisarComite($s, "Cambió la sesión {$s->sesion_numero} del comité", $cuando);
					self::_avisarPresentan($s, 'Cambió la sesión donde la presenta', $cuando);
				}
			});
			return $id;
		}
		return self::_db()->transaccion(function ($db) use ($campos, $d) {
			$c = $db->execute('SELECT comite_id FROM comite WHERE comite_id = ? AND comite_estado = 1 FOR UPDATE', array($d['comite']))->fetchAsObject();
			if (!$c || !Core_Model_Permisos::puede('comite.sesiones')) {
				throw new Core_Model_Aviso('Elija un comité activo.');
			}
			$n = $db->execute('SELECT COALESCE(MAX(sesion_numero), 0) + 1 AS n FROM sesion WHERE sesion_comite = ?', array($d['comite']))->fetchAsObject()[0]->n;
			$fila = $campos + array('sesion_comite' => $d['comite'], 'sesion_numero' => $n, 'sesion_user' => Core_Model_Sesion::usuario()->user_id);
			$db->execute('INSERT INTO sesion (' . implode(', ', array_keys($fila)) . ') VALUES (' . implode(', ', array_fill(0, count($fila), '?')) . ')', array_values($fila));
			$id = $db->getInsertId();
			Core_Model_Auditoria::registrar('sesion.crear', array('entidad' => 'sesion', 'entidad_id' => $id, 'despues' => $fila));
			return $id;
		});
	}

	public static function agregar($sesionId, array $solicitudes)
	{
		self::_operar($sesionId, array('programada', 'convocada', 'en_curso'), function ($se, $db) use ($solicitudes) {
			if (!$solicitudes) {
				throw new Core_Model_Aviso('Elija al menos una solicitud.');
			}
			$cargos = array_filter(self::cargos($se->sesion_comite), fn($c) => $c->cargo_requerido);
			if (!$cargos) {
				throw new Core_Model_Aviso('El comité no tiene cargos que decidan. Configúrelos primero.');
			}
			foreach ($solicitudes as $id) {
				Flujo::operar($id, null, function ($s) use ($se, $db, $cargos) {
					if ($db->execute('SELECT 1 FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ?', array($se->sesion_id, $s->solicitud_id))->fetchAsObject()) {
						throw new Core_Model_Aviso("{$s->solicitud_codigo} ya estuvo en esta sesión. Agréguela a otra.");
					}
					Flujo::cambiar($s, 'en_comite', array(), 'solicitud.agendar');
					$rev = $db->execute('SELECT revision_id FROM solicitud_revision WHERE revision_solicitud = ? AND revision_numero = ?', array($s->solicitud_id, $s->solicitud_revision))->fetchAsObject()[0]->revision_id;
					$orden = $db->execute('SELECT COALESCE(MAX(item_orden), 0) + 1 AS n FROM sesion_item WHERE item_sesion = ?', array($se->sesion_id))->fetchAsObject()[0]->n;
					// La presenta la persona de OPAIN que la lleva, no el proveedor.
					$presenta = (string) Core_Model_Solicitud_Expediente::nombres($s)->solicitante;
					$db->execute('INSERT INTO sesion_item (item_sesion, item_solicitud, item_revision, item_orden, item_presentador) VALUES (?, ?, ?, ?, ?)', array($se->sesion_id, $s->solicitud_id, $rev, $orden, $presenta));
					$item = $db->getInsertId();
					foreach ($cargos as $c) {
						$db->execute('INSERT INTO item_cargo VALUES (?, ?)', array($item, $c->cargo_id));
					}
					if ($se->sesion_estado !== 'programada') {
						Flujo::avisar($s, array($s->solicitud_solicitante), 'Va a una sesión del comité', self::_paraPresentar($se));
					}
				});
			}
		});
	}

	/** Presentador y cargos que deciden este punto. */
	public static function editarItem($sesionId, $itemId, $presentador, array $cargos)
	{
		self::_operar($sesionId, array('programada', 'convocada', 'en_curso'), function ($se, $db) use ($itemId, $presentador, $cargos) {
			$i = self::_item($itemId, $se);
			$actuales = self::cargosDe($i->item_id);
			$validos = array_intersect(array_map(fn($c) => (int) $c->cargo_id, self::cargos($se->sesion_comite)), array_map('intval', $cargos));
			if (!$validos) {
				throw new Core_Model_Aviso('Al menos un cargo debe decidir.');
			}
			foreach ($actuales as $c) {
				if ($c->aprobacion_id && !in_array((int) $c->cargo_id, $validos, true)) {
					throw new Core_Model_Aviso("{$c->cargo_nombre} ya decidió: no se puede quitar.");
				}
			}
			$db->execute('UPDATE sesion_item SET item_presentador = ? WHERE item_id = ?', array(mb_substr($presentador, 0, 190), $i->item_id));
			$db->execute('DELETE FROM item_cargo WHERE itemcar_item = ?', array($i->item_id));
			foreach ($validos as $c) {
				$db->execute('INSERT INTO item_cargo VALUES (?, ?)', array($i->item_id, $c));
			}
			self::_auditar('sesion.punto', $se, array('presentador' => $presentador, 'cargos' => array_values($validos)), array('presentador' => $i->item_presentador, 'cargos' => array_map(fn($c) => (int) $c->cargo_id, $actuales)));
		});
	}

	public static function mover($sesionId, $itemId, $paso)
	{
		self::_operar($sesionId, array('programada', 'convocada', 'en_curso'), function ($se, $db) use ($itemId, $paso) {
			$ids = array_map(fn($i) => (int) $i->item_id, $db->execute('SELECT item_id FROM sesion_item WHERE item_sesion = ? ORDER BY item_orden, item_id', array($se->sesion_id))->fetchAsObject());
			$i = array_search((int) $itemId, $ids, true);
			$j = $i === false ? -1 : $i + ($paso < 0 ? -1 : 1);
			if (isset($ids[$j])) {
				list($ids[$i], $ids[$j]) = array($ids[$j], $ids[$i]);
				foreach ($ids as $n => $id) {
					$db->execute('UPDATE sesion_item SET item_orden = ? WHERE item_id = ?', array($n + 1, $id));
				}
			}
		});
	}

	protected static function _devolverALista($i, $accion)
	{
		$s = self::_db()->execute('SELECT * FROM solicitud WHERE solicitud_id = ? FOR UPDATE', array($i->item_solicitud))->fetchAsObject()[0];
		Flujo::cambiar($s, 'lista_comite', array(), $accion);
		return $s;
	}

	public static function quitar($sesionId, $itemId)
	{
		self::_operar($sesionId, array('programada', 'convocada'), function ($se, $db) use ($itemId) {
			$i = self::_item($itemId, $se);
			self::_devolverALista($i, 'solicitud.aplazar');
			$db->execute('DELETE FROM sesion_item WHERE item_id = ?', array($i->item_id));
		});
	}

	protected static function _avisarComite($se, $titulo, $texto)
	{
		Core_Model_Correo::avisar(array_map(fn($p) => $p->user_id, self::participantes($se)), $titulo, $texto, '/page/sesiones/sesion?id=' . Core_Model_IdCrypt::encrypt($se->sesion_id));
	}

	protected static function _paraPresentar($se)
	{
		return "Usted la presenta en la sesión {$se->sesion_numero}.\nFecha: " . Core_Model_Ui::fecha($se->sesion_fecha) . ($se->sesion_lugar !== '' ? "\nLugar: {$se->sesion_lugar}" : '');
	}

	/** Avisa a quien lleva cada solicitud de la agenda: la presenta en la sesion. */
	protected static function _avisarPresentan($se, $titulo, $texto)
	{
		foreach (self::_db()->execute("SELECT s.* FROM sesion_item INNER JOIN solicitud s ON s.solicitud_id = item_solicitud WHERE item_sesion = ? AND s.solicitud_estado = 'en_comite' ORDER BY item_orden", array($se->sesion_id))->fetchAsObject() as $s) {
			Flujo::avisar($s, array($s->solicitud_solicitante), $titulo, $texto);
		}
	}

	public static function convocar($sesionId)
	{
		self::_operar($sesionId, array('programada'), function ($se, $db) {
			$n = count($db->execute('SELECT 1 FROM sesion_item WHERE item_sesion = ?', array($se->sesion_id))->fetchAsObject());
			if (!$n) {
				throw new Core_Model_Aviso('Agregue al menos una solicitud antes de convocar.');
			}
			$vacantes = array();
			foreach (self::cargos($se->sesion_comite) as $c) {
				if (!$c->cargo_titular && !$c->cargo_suplente && $db->execute('SELECT 1 FROM item_cargo INNER JOIN sesion_item ON item_id = itemcar_item WHERE item_sesion = ? AND itemcar_cargo = ?', array($se->sesion_id, $c->cargo_id))->fetchAsObject()) {
					$vacantes[] = $c->cargo_nombre;
				}
			}
			if ($vacantes) {
				throw new Core_Model_Aviso('Asigne una persona a: ' . implode(', ', $vacantes) . '. Sin ella el punto no se podría decidir.');
			}
			self::_estado($se, 'convocada');
			self::_avisarComite($se, "Convocatoria: sesión {$se->sesion_numero} del comité", 'Fecha: ' . Core_Model_Ui::fecha($se->sesion_fecha) . ($se->sesion_lugar !== '' ? "\nLugar: {$se->sesion_lugar}" : '') . "\nSolicitudes en agenda: $n\n\nRevíselas y comente antes de la reunión.");
			self::_avisarPresentan($se, 'Va a una sesión del comité', self::_paraPresentar($se));
		});
	}

	public static function iniciar($sesionId)
	{
		self::_operar($sesionId, array('convocada'), fn($se) => self::_estado($se, 'en_curso', array('sesion_abierta' => date('Y-m-d H:i:s'))));
	}

	public static function cancelarSesion($sesionId)
	{
		self::_operar($sesionId, array('programada', 'convocada'), function ($se, $db) {
			if ($se->sesion_estado === 'convocada') {
				self::_avisarPresentan($se, 'Se canceló la sesión donde la presentaba', 'Pasará a otra sesión.');
			}
			foreach ($db->execute("SELECT * FROM sesion_item WHERE item_sesion = ? AND item_estado <> 'cerrado'", array($se->sesion_id))->fetchAsObject() as $i) {
				self::_devolverALista($i, 'solicitud.aplazar');
				$db->execute("UPDATE sesion_item SET item_estado = 'cerrado', item_resultado = 'aplazada', item_cerrado = ? WHERE item_id = ?", array(date('Y-m-d H:i:s'), $i->item_id));
			}
			if ($se->sesion_estado === 'convocada') {
				self::_avisarComite($se, "Se canceló la sesión {$se->sesion_numero} del comité", 'Estaba programada para el ' . Core_Model_Ui::fecha($se->sesion_fecha) . '.');
			}
			self::_estado($se, 'cancelada');
		});
	}

	/* ---------- Durante la sesion ---------- */

	/** Punto que se proyecta. */
	public static function presentar($sesionId, $itemId)
	{
		self::_operar($sesionId, array('en_curso'), function ($se, $db) use ($itemId) {
			$i = self::_item($itemId, $se);
			$db->execute("UPDATE sesion_item SET item_estado = 'pendiente' WHERE item_sesion = ? AND item_estado = 'presentando'", array($se->sesion_id));
			$db->execute("UPDATE sesion_item SET item_estado = 'presentando' WHERE item_id = ?", array($i->item_id));
		});
	}

	public static function asistencia($sesionId, array $presentes, $notas)
	{
		self::_operar($sesionId, array('en_curso'), function ($se, $db) use ($presentes, $notas) {
			$nombres = array();
			$ids = array_map('intval', $presentes);
			foreach (self::participantes($se) as $p) {
				$esta = in_array((int) $p->user_id, $ids, true);
				$db->execute('INSERT INTO sesion_asistencia VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE asistencia_presente = VALUES(asistencia_presente)', array($se->sesion_id, $p->user_id, $esta ? 1 : 0));
				if ($esta) {
					$nombres[] = $p->user_names;
				}
			}
			$db->execute('UPDATE sesion SET sesion_notas = ? WHERE sesion_id = ?', array($notas, $se->sesion_id));
			self::_auditar('sesion.asistencia', $se, array('presentes' => $nombres, 'notas' => $notas));
		});
	}

	/** ¿Puede decidir por este cargo en este punto? */
	public static function puedeDecidir($cargo)
	{
		$yo = Core_Model_Sesion::usuario();
		if (!$yo || $yo->empresa_tipo !== 'opain' || !Core_Model_Permisos::puede('comite.decidir')) {
			return false;
		}
		$titular = (int) $cargo->cargo_titular === (int) $yo->user_id;
		$suplente = (int) $cargo->cargo_suplente === (int) $yo->user_id;
		// El suplente no cambia lo que ya decidio el titular.
		return $titular || ($suplente && (!$cargo->aprobacion_id || (int) $cargo->aprobacion_user === (int) $yo->user_id));
	}

	/**
	 * Decide por un cargo. Mientras el punto siga abierto se puede corregir.
	 *
	 * @param array $secciones clave => texto; obligatorio al pedir cambios
	 */
	public static function decidir($sesionId, $itemId, $cargoId, $decision, $comentario, array $secciones = array())
	{
		self::_operar($sesionId, array('en_curso'), function ($se, $db) use ($itemId, $cargoId, $decision, $comentario, $secciones) {
			$i = self::_item($itemId, $se);
			$c = array_values(array_filter(self::cargosDe($i->item_id), fn($c) => (int) $c->cargo_id === (int) $cargoId));
			if (!$c || !self::puedeDecidir($c[0])) {
				throw new Core_Model_Aviso('No le corresponde decidir por ese cargo en este punto.');
			}
			if (!isset(self::DECISIONES[$decision])) {
				throw new Core_Model_Aviso('Elija su decisión.');
			}
			$sec = array();
			if ($decision === 'observar') {
				$f = (new Core_Model_Solicitud_Expediente($db->execute('SELECT * FROM solicitud WHERE solicitud_id = ?', array($i->item_solicitud))->fetchAsObject()[0]))->formato;
				foreach ($secciones as $k => $t) {
					if (is_string($t) && trim($t) !== '' && isset($f->secciones[$k]) && $f->secciones[$k]['responsable'] !== 'secretario') {
						$sec[$k] = trim($t);
					}
				}
				if (!$sec) {
					throw new Core_Model_Aviso('Señale al menos una sección y escriba qué se debe corregir.');
				}
			}
			$yo = Core_Model_Sesion::usuario();
			$db->execute('DELETE FROM aprobacion WHERE aprobacion_item = ? AND aprobacion_cargo = ?', array($i->item_id, $cargoId));
			$db->execute('INSERT INTO aprobacion (aprobacion_item, aprobacion_cargo, aprobacion_cargo_nombre, aprobacion_user, aprobacion_nombre, aprobacion_decision, aprobacion_comentario, aprobacion_secciones, aprobacion_ip, aprobacion_fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array(
				$i->item_id, $cargoId, $c[0]->cargo_nombre, $yo->user_id, $yo->user_names, $decision, $comentario, $sec ? json_encode($sec, JSON_UNESCAPED_UNICODE) : null, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', date('Y-m-d H:i:s'),
			));
			Core_Model_Auditoria::registrar('comite.decidir', array('entidad' => 'aprobacion', 'entidad_id' => $db->getInsertId(), 'solicitud' => $i->item_solicitud,
				'antes' => $c[0]->aprobacion_id ? array('decision' => $c[0]->aprobacion_decision, 'comentario' => $c[0]->aprobacion_comentario) : array(),
				'despues' => array('cargo' => $c[0]->cargo_nombre, 'decision' => $decision, 'comentario' => $comentario, 'secciones' => $sec)));
		}, 'comite.decidir');
	}

	/**
	 * Resultado segun lo decidido: se aprueba si todos aprueban; si alguno pide
	 * correcciones, vuelve. Espera a todos para que se corrija de una sola vez.
	 *
	 * @return string|null null si todavia falta alguien
	 */
	public static function resultado(array $cargos)
	{
		$d = array_map(fn($c) => $c->aprobacion_id ? $c->aprobacion_decision : null, $cargos);
		if (!$d || in_array(null, $d, true)) {
			return null;
		}
		return in_array('observar', $d, true) ? 'con_observaciones' : 'aprobada';
	}

	/** Cierra el punto y deja fijo el resultado. $aplazar lo devuelve a la lista. */
	public static function cerrarItem($sesionId, $itemId, $aplazar, $nota)
	{
		self::_operar($sesionId, array('en_curso'), function ($se, $db) use ($itemId, $aplazar, $nota) {
			self::_cerrarItem($se, self::_item($itemId, $se), $aplazar, $nota);
		});
	}

	protected static function _cerrarItem($se, $i, $aplazar, $nota)
	{
		$db = self::_db();
		$cargos = self::cargosDe($i->item_id);
		$r = $aplazar ? 'aplazada' : self::resultado($cargos);
		if ($r === null) {
			throw new Core_Model_Aviso('Falta la decisión de: ' . implode(', ', array_map(fn($c) => $c->cargo_nombre, array_filter($cargos, fn($c) => !$c->aprobacion_id))) . '.');
		}
		$s = $db->execute('SELECT * FROM solicitud WHERE solicitud_id = ? FOR UPDATE', array($i->item_solicitud))->fetchAsObject()[0];
		if ($r === 'aprobada') {
			$x = new Core_Model_Solicitud_Expediente($s);
			foreach ($x->formato->secciones as $k => $sec) {
				if ($sec['responsable'] === 'secretario' && $x->errores($k)) {
					throw new Core_Model_Aviso("Antes de aprobar, complete «{$sec['titulo']}» de {$s->solicitud_codigo}.");
				}
			}
		}
		$db->execute("UPDATE sesion_item SET item_estado = 'cerrado', item_resultado = ?, item_nota = ?, item_cerrado = ? WHERE item_id = ?", array($r, $nota, date('Y-m-d H:i:s'), $i->item_id));
		if ($r === 'aplazada') {
			self::_devolverALista($i, 'solicitud.aplazar');
			Flujo::avisar($s, array($s->solicitud_solicitante), 'El comité la aplazó', "Sesión {$se->sesion_numero}. Pasará a otra sesión." . ($nota !== '' ? "\n$nota" : ''));
		} elseif ($r === 'con_observaciones') {
			$obs = array();
			foreach ($cargos as $c) {
				foreach (json_decode((string) $c->aprobacion_secciones, true) ?: array() as $k => $t) {
					$obs[] = array($k, $t, "Comité, {$c->aprobacion_cargo_nombre}");
				}
			}
			Flujo::observar($s, $obs);
		} else {
			Flujo::cambiar($s, $r, array('solicitud_decidida' => date('Y-m-d H:i:s')), 'solicitud.decidir');
			Flujo::avisar($s, array($s->solicitud_solicitante), 'Aprobada por el comité', 'Se puede ejecutar en la ventana aprobada.' . ($nota !== '' ? "\n$nota" : ''));
			// Al proveedor, solo el estado: ni comite, ni cargos, ni comentarios.
			Flujo::avisar($s, Flujo::delProveedor($s), 'Aprobada', 'Se puede ejecutar en la ventana aprobada.');
		}
	}

	public static function cerrarSesion($sesionId)
	{
		self::_operar($sesionId, array('en_curso'), function ($se, $db) {
			foreach ($db->execute("SELECT * FROM sesion_item WHERE item_sesion = ? AND item_estado <> 'cerrado' FOR UPDATE", array($se->sesion_id))->fetchAsObject() as $i) {
				// Aplazarlo en silencio borraria las decisiones que ya se tomaron
				if (self::resultado(self::cargosDe($i->item_id)) !== null) {
					throw new Core_Model_Aviso('Un punto ya tiene las decisiones completas. Ciérrelo con su resultado, o aplácelo, antes de terminar la sesión.');
				}
				self::_cerrarItem($se, $i, true, 'No alcanzó a tratarse.');
			}
			self::_estado($se, 'cerrada', array('sesion_cerrada' => date('Y-m-d H:i:s')));
			self::_avisarComite($se, "Resultados de la sesión {$se->sesion_numero} del comité", 'La sesión terminó. Consulte los resultados y el acta en la plataforma.');
		});
	}
}
