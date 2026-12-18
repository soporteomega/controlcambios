<?php

use Core_Model_Solicitud_Flujo as Flujo;

/**
 * Decision del comite. Al firmarse, la solicitud les llega a los cargos que
 * pueden decidir, y el primero que decide define el resultado. La sesion solo
 * agrupa lo decidido bajo un numero, para el acta. Es interno de OPAIN: a los
 * proveedores solo les llega el estado de su solicitud.
 */
class Core_Model_Comite
{
	const DECISIONES = array('aprobar' => array('Aprueba', 'ok', 'check'), 'observar' => array('Devuelve para corregir', 'warn', 'alerta'));
	/** Aplazada y cancelada solo existen en sesiones anteriores al comite simple. */
	const RESULTADOS = array('aprobada' => array('Aprobada', 'ok', 'check'), 'con_observaciones' => array('Devuelta para corregir', 'warn', 'alerta'), 'aplazada' => array('Aplazada', '', 'reloj'), 'cancelada' => array('Solicitud cancelada', '', 'x'));
	const MAX_SESION = 999999;

	protected static function _db()
	{
		return App::getDbConnection();
	}

	/* ---------- Consultas ---------- */

	/** SQL: ¿el usuario (dos parametros) es de este comite, por un cargo o como asistente? */
	public static function esParte($comite)
	{
		return "(EXISTS (SELECT 1 FROM comite_miembro m WHERE m.miembro_comite = $comite AND m.miembro_user = ?)
			OR EXISTS (SELECT 1 FROM comite_cargo c WHERE c.cargo_comite = $comite AND c.cargo_estado = 1 AND ? IN (c.cargo_titular, c.cargo_suplente)))";
	}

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
		return array(self::esParte('se.sesion_comite'), array($yo->user_id, $yo->user_id));
	}

	public static function sesiones($extra = '1 = 1', array $p = array())
	{
		list($w, $q) = self::_filtro();
		return self::_db()->execute("SELECT se.*, co.comite_nombre, (SELECT COUNT(*) FROM sesion_item WHERE item_sesion = sesion_id) AS items FROM sesion se INNER JOIN comite co ON co.comite_id = se.sesion_comite WHERE $w AND $extra ORDER BY se.sesion_fecha DESC, se.sesion_id DESC LIMIT 100", array_merge($q, $p))->fetchAsObject();
	}

	public static function sesion($id)
	{
		$r = self::sesiones('se.sesion_id = ?', array((int) $id));
		return $r ? $r[0] : null;
	}

	/** Lo decidido en una sesion, solo con las solicitudes que quien consulta puede ver. */
	public static function decididas($sesionId)
	{
		list($w, $p) = Core_Model_Alcance::filtro();
		$items = self::_db()->execute("SELECT i.*, s.*, e.empresa_nombre, r.revision_numero FROM sesion_item i INNER JOIN solicitud s ON s.solicitud_id = i.item_solicitud INNER JOIN solicitud_revision r ON r.revision_id = i.item_revision LEFT JOIN empresa e ON e.empresa_id = s.solicitud_empresa WHERE i.item_sesion = ? AND $w ORDER BY i.item_cerrado, i.item_id", array_merge(array($sesionId), $p))->fetchAsObject();
		foreach ($items as $i) {
			$i->cargos = self::cargosDe($i->item_id);
		}
		return $items;
	}

	/** Cargos que decidieron un punto, con su decision. */
	public static function cargosDe($itemId)
	{
		return self::_db()->execute('SELECT c.*, a.* FROM item_cargo ic INNER JOIN comite_cargo c ON c.cargo_id = ic.itemcar_cargo
			INNER JOIN aprobacion a ON a.aprobacion_item = ic.itemcar_item AND a.aprobacion_cargo = c.cargo_id
			WHERE ic.itemcar_item = ? ORDER BY c.cargo_orden, c.cargo_id', array($itemId))->fetchAsObject();
	}

	/** Pasos por el comite de una solicitud, el ultimo primero. Un proveedor no ve ninguno. */
	public static function historial($solicitudId)
	{
		if (Core_Model_Zona::esProveedor()) {
			return array();
		}
		$h = self::_db()->execute('SELECT i.*, se.sesion_numero, se.sesion_fecha FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion WHERE i.item_solicitud = ? ORDER BY i.item_id DESC', array($solicitudId))->fetchAsObject();
		foreach ($h as $i) {
			$i->aprobaciones = self::cargosDe($i->item_id);
		}
		return $h;
	}

	public static function cargos($comiteId)
	{
		return self::_db()->execute('SELECT c.*, t.user_names AS titular, u.user_names AS suplente FROM comite_cargo c LEFT JOIN user t ON t.user_id = c.cargo_titular LEFT JOIN user u ON u.user_id = c.cargo_suplente WHERE cargo_comite = ? AND cargo_estado = 1 ORDER BY cargo_orden, cargo_id', array($comiteId))->fetchAsObject();
	}

	/** Cargos que hoy pueden decidir. */
	protected static function _queDeciden($extra = '1 = 1', array $p = array())
	{
		return self::_db()->execute("SELECT c.* FROM comite_cargo c INNER JOIN comite co ON co.comite_id = c.cargo_comite AND co.comite_estado = 1 WHERE c.cargo_estado = 1 AND c.cargo_requerido = 1 AND $extra ORDER BY c.cargo_comite, c.cargo_orden, c.cargo_id", $p)->fetchAsObject();
	}

	/** Cargos por los que puede decidir quien esta conectado, como titular o suplente. */
	public static function misCargos()
	{
		$yo = Core_Model_Sesion::usuario();
		if (!$yo || $yo->empresa_tipo !== 'opain' || !Core_Model_Permisos::puede('comite.decidir')) {
			return array();
		}
		return self::_queDeciden('? IN (c.cargo_titular, c.cargo_suplente)', array($yo->user_id));
	}

	/** Personas activas que pueden decidir: titulares y suplentes con el permiso. */
	public static function quienesDeciden()
	{
		$ids = array();
		foreach (self::_queDeciden() as $c) {
			array_push($ids, (int) $c->cargo_titular, (int) $c->cargo_suplente);
		}
		return array_values(array_intersect(Flujo::conPermiso(array('comite.decidir'), Flujo::opain()), $ids));
	}

	/** Solicitudes que esperan la decision de quien consulta. */
	public static function porDecidir()
	{
		return self::misCargos() ? Core_Model_Solicitud_Consulta::listar(array('estado' => 'en_comite'), 'ventana') : array();
	}

	/** Numero que se sugiere al decidir: el de la sesion que se uso de ultima. */
	public static function ultimoNumero($comiteId)
	{
		$r = self::_db()->execute('SELECT se.sesion_numero AS n FROM sesion se INNER JOIN sesion_item i ON i.item_sesion = se.sesion_id WHERE se.sesion_comite = ? ORDER BY i.item_cerrado DESC, i.item_id DESC LIMIT 1', array($comiteId))->fetchAsObject();
		return $r ? (int) $r[0]->n : 1;
	}

	/* ---------- Operaciones ---------- */

	/** La sesion con ese numero; si no existe, queda creada con la fecha de hoy. */
	protected static function _sesionNumero($comiteId, $numero)
	{
		if (!ctype_digit((string) $numero) || (int) $numero < 1 || (int) $numero > self::MAX_SESION) {
			throw new Core_Model_Aviso('Escriba el número de la sesión del comité.');
		}
		$db = self::_db();
		$r = $db->execute('SELECT sesion_id FROM sesion WHERE sesion_comite = ? AND sesion_numero = ?', array($comiteId, (int) $numero))->fetchAsObject();
		if ($r) {
			return (int) $r[0]->sesion_id;
		}
		$fila = array('sesion_comite' => $comiteId, 'sesion_numero' => (int) $numero, 'sesion_fecha' => date('Y-m-d H:i:s'), 'sesion_user' => Core_Model_Sesion::usuario()->user_id);
		// Si otra decision la crea al mismo tiempo, se usa la misma.
		$db->execute('INSERT INTO sesion (' . implode(', ', array_keys($fila)) . ') VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE sesion_id = LAST_INSERT_ID(sesion_id)', array_values($fila));
		$id = (int) $db->getInsertId();
		Core_Model_Auditoria::registrar('sesion.crear', array('entidad' => 'sesion', 'entidad_id' => $id, 'despues' => $fila));
		return $id;
	}

	/** Por que no se puede decidir una solicitud que ya salio del comite. */
	protected static function _yaDecidida($s)
	{
		$r = self::_db()->execute('SELECT a.aprobacion_nombre, a.aprobacion_cargo_nombre FROM aprobacion a INNER JOIN sesion_item i ON i.item_id = a.aprobacion_item INNER JOIN solicitud_revision r ON r.revision_id = i.item_revision WHERE i.item_solicitud = ? AND r.revision_numero = ? ORDER BY a.aprobacion_id DESC LIMIT 1', array($s->solicitud_id, $s->solicitud_revision))->fetchAsObject();
		return new Core_Model_Aviso($r ? "Ya la decidió {$r[0]->aprobacion_nombre} ({$r[0]->aprobacion_cargo_nombre})." : 'Esta solicitud no está esperando la decisión del comité.');
	}

	/**
	 * Decide por un cargo y deja el resultado: aprobada, o de vuelta para
	 * corregir. Las demas personas ya no deciden esta revision.
	 *
	 * @param array $secciones clave => que corregir; obligatorio al devolver
	 * @param string $numero sesion del comite en que se decidio
	 */
	public static function decidir($solicitudId, $cargoId, $decision, $comentario, array $secciones, $numero)
	{
		Flujo::operar($solicitudId, null, function ($s, $db) use ($cargoId, $decision, $comentario, $secciones, $numero) {
			$c = array_values(array_filter(self::misCargos(), fn($c) => (int) $c->cargo_id === (int) $cargoId));
			if (!$c) {
				throw new Core_Model_Aviso('No le corresponde decidir por ese cargo.');
			}
			if ($s->solicitud_estado !== 'en_comite') {
				throw self::_yaDecidida($s);
			}
			if (!isset(self::DECISIONES[$decision])) {
				throw new Core_Model_Aviso('Elija su decisión.');
			}
			$c = $c[0];
			$x = new Core_Model_Solicitud_Expediente($s);
			$sec = array();
			foreach ($x->formato->secciones as $k => $def) {
				if ($decision === 'aprobar') {
					if ($def['responsable'] === 'secretario' && $x->errores($k)) {
						throw new Core_Model_Aviso("Antes de aprobar, el secretario debe completar «{$def['titulo']}».");
					}
				} elseif ($def['responsable'] !== 'secretario' && isset($secciones[$k]) && is_string($secciones[$k]) && trim($secciones[$k]) !== '') {
					$sec[$k] = trim($secciones[$k]);
				}
			}
			if ($decision === 'observar' && !$sec) {
				throw new Core_Model_Aviso('Señale al menos una sección y escriba qué se debe corregir.');
			}
			$yo = Core_Model_Sesion::usuario();
			$ahora = date('Y-m-d H:i:s');
			$resultado = $decision === 'aprobar' ? 'aprobada' : 'con_observaciones';
			$sesion = self::_sesionNumero($c->cargo_comite, $numero);
			$rev = $db->execute('SELECT revision_id FROM solicitud_revision WHERE revision_solicitud = ? AND revision_numero = ?', array($s->solicitud_id, $s->solicitud_revision))->fetchAsObject()[0]->revision_id;
			// Si alli quedo aplazada sin votos, la decision ocupa su lugar.
			$db->execute("DELETE FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ? AND item_revision = ? AND item_resultado = 'aplazada' AND NOT EXISTS (SELECT 1 FROM aprobacion WHERE aprobacion_item = item_id)", array($sesion, $s->solicitud_id, $rev));
			if ($db->execute('SELECT 1 FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ? AND item_revision = ?', array($sesion, $s->solicitud_id, $rev))->fetchAsObject()) {
				throw new Core_Model_Aviso('Esa sesión ya trató esta solicitud. Escriba otro número.');
			}
			$db->execute('INSERT INTO sesion_item (item_sesion, item_solicitud, item_revision, item_resultado, item_cerrado) VALUES (?, ?, ?, ?, ?)', array($sesion, $s->solicitud_id, $rev, $resultado, $ahora));
			$item = $db->getInsertId();
			$db->execute('INSERT INTO item_cargo VALUES (?, ?)', array($item, $c->cargo_id));
			$db->execute('INSERT INTO aprobacion (aprobacion_item, aprobacion_cargo, aprobacion_cargo_nombre, aprobacion_user, aprobacion_nombre, aprobacion_decision, aprobacion_comentario, aprobacion_secciones, aprobacion_ip, aprobacion_fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', array(
				$item, $c->cargo_id, $c->cargo_nombre, $yo->user_id, $yo->user_names, $decision, $comentario, $sec ? json_encode($sec, JSON_UNESCAPED_UNICODE) : null, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', $ahora,
			));
			Core_Model_Auditoria::registrar('comite.decidir', array('entidad' => 'aprobacion', 'entidad_id' => $db->getInsertId(), 'solicitud' => $s->solicitud_id,
				'despues' => array('cargo' => $c->cargo_nombre, 'decision' => $decision, 'comentario' => $comentario, 'secciones' => $sec, 'sesion' => (int) $numero)));
			if ($sec) {
				Flujo::observar($s, array_map(fn($k) => array($k, $sec[$k], "Comité, {$c->cargo_nombre}"), array_keys($sec)));
				return;
			}
			Flujo::cambiar($s, 'aprobada', array('solicitud_decidida' => $ahora), 'solicitud.decidir');
			Flujo::avisar($s, array($s->solicitud_solicitante), 'Aprobada por el comité', "La aprobó {$yo->user_names} ({$c->cargo_nombre}). Se puede ejecutar en la ventana aprobada." . ($comentario !== '' ? "\n$comentario" : ''));
			// Al proveedor, solo el estado: ni comite, ni cargos, ni comentarios.
			Flujo::avisar($s, Flujo::delProveedor($s), 'Aprobada', 'Se puede ejecutar en la ventana aprobada.');
		});
	}

	/** Bloquea una sesion para cambiarla. */
	protected static function _administrar($sesionId)
	{
		if (!Core_Model_Permisos::puede('comite.sesiones')) {
			throw new Core_Model_Aviso('No tiene permiso para cambiar la sesión.');
		}
		$r = self::_db()->execute('SELECT * FROM sesion WHERE sesion_id = ? FOR UPDATE', array((int) $sesionId))->fetchAsObject();
		if (!$r) {
			throw new Core_Model_Aviso('La sesión no existe.');
		}
		return $r[0];
	}

	/** Asistentes, acuerdos o lo que se quiera dejar en el acta. */
	public static function notas($sesionId, $texto)
	{
		self::_db()->transaccion(function ($db) use ($sesionId, $texto) {
			$se = self::_administrar($sesionId);
			$db->execute('UPDATE sesion SET sesion_notas = ? WHERE sesion_id = ?', array($texto, $se->sesion_id));
			Core_Model_Auditoria::registrar('sesion.notas', array('entidad' => 'sesion', 'entidad_id' => $se->sesion_id, 'antes' => array('notas' => $se->sesion_notas), 'despues' => array('notas' => $texto)));
		});
	}

	/** Pasa una decision a otro numero de sesion, si se escribio mal. Devuelve la sesion donde quedo. */
	public static function mover($sesionId, $itemId, $numero)
	{
		return self::_db()->transaccion(function ($db) use ($sesionId, $itemId, $numero) {
			$se = self::_administrar($sesionId);
			$i = $db->execute('SELECT * FROM sesion_item WHERE item_id = ? AND item_sesion = ? FOR UPDATE', array((int) $itemId, $se->sesion_id))->fetchAsObject();
			if (!$i) {
				throw new Core_Model_Aviso('Esa decisión no está en la sesión.');
			}
			$destino = self::_sesionNumero($se->sesion_comite, $numero);
			if ($destino === (int) $se->sesion_id) {
				return $destino;
			}
			if ($db->execute('SELECT 1 FROM sesion_item WHERE item_sesion = ? AND item_solicitud = ? AND item_revision = ?', array($destino, $i[0]->item_solicitud, $i[0]->item_revision))->fetchAsObject()) {
				throw new Core_Model_Aviso('Esa sesión ya tiene esta solicitud.');
			}
			$db->execute('UPDATE sesion_item SET item_sesion = ? WHERE item_id = ?', array($destino, $i[0]->item_id));
			Core_Model_Auditoria::registrar('sesion.mover', array('entidad' => 'sesion', 'entidad_id' => $destino, 'solicitud' => $i[0]->item_solicitud, 'antes' => array('sesion' => (int) $se->sesion_numero), 'despues' => array('sesion' => (int) $numero)));
			// La que solo existia por el numero equivocado desaparece.
			if ((string) $se->sesion_notas === '') {
				$db->execute('DELETE FROM sesion WHERE sesion_id = ? AND NOT EXISTS (SELECT 1 FROM sesion_item WHERE item_sesion = ?)', array($se->sesion_id, $se->sesion_id));
			}
			return $destino;
		});
	}
}
