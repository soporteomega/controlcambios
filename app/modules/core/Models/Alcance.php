<?php

/**
 * Que solicitudes puede ver quien esta conectado. Toda consulta de solicitudes
 * pasa por aqui: es el unico lugar donde se decide el aislamiento.
 */
class Core_Model_Alcance
{
	/**
	 * @return array [sql, parametros] para el WHERE, con `solicitud` con alias s
	 */
	public static function filtro()
	{
		$yo = Core_Model_Sesion::usuario();
		if (!$yo) {
			return array('1 = 0', array());
		}
		// Lo que inicia un proveedor no existe para OPAIN hasta que lo envia.
		$enviada = '(s.solicitud_iniciador IS NULL OR s.solicitud_asignada IS NOT NULL)';
		if (Core_Model_Permisos::puede('solicitud.ver_todas')) {
			return array($enviada, array());
		}
		$o = array();
		$p = array();
		$opain = $yo->empresa_tipo === 'opain';
		if ($opain) {
			if (Core_Model_Permisos::puedeAlguno(array('solicitud.ver', 'solicitud.crear'))) {
				$o[] = "(s.solicitud_solicitante = ? AND $enviada)";
				$p[] = $yo->user_id;
			}
		} elseif (Core_Model_Permisos::puedeAlguno(array('solicitud.ver', 'solicitud.completar'))) {
			$o[] = '(s.solicitud_empresa = ? AND (s.solicitud_asignada IS NOT NULL OR s.solicitud_iniciador IS NOT NULL))';
			$p[] = $yo->user_empresa_id;
		}
		if ($opain && Core_Model_Permisos::puedeAlguno(array('comite.asistir', 'comite.decidir'))) {
			// Lo que espera decision en su comite y lo que ya se decidio en el.
			$o[] = "(s.solicitud_estado = 'en_comite' AND EXISTS (SELECT 1 FROM comite co WHERE co.comite_estado = 1 AND " . Core_Model_Comite::esParte('co.comite_id') . '))';
			$o[] = '(EXISTS (SELECT 1 FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion WHERE i.item_solicitud = s.solicitud_id AND ' . Core_Model_Comite::esParte('se.sesion_comite') . '))';
			array_push($p, $yo->user_id, $yo->user_id, $yo->user_id, $yo->user_id);
		}
		return $o ? array('(' . implode(' OR ', $o) . ')', $p) : array('1 = 0', array());
	}

	/**
	 * Una solicitud que se puede ver, o null. Un intento sobre una ajena queda
	 * en la auditoria.
	 */
	public static function solicitud($id, $bloquear = false)
	{
		list($sql, $p) = self::filtro();
		$r = App::getDbConnection()->execute("SELECT s.* FROM solicitud s WHERE s.solicitud_id = ? AND $sql" . ($bloquear ? ' FOR UPDATE' : ''), array_merge(array((int) $id), $p))->fetchAsObject();
		if ($r) {
			return $r[0];
		}
		if ($id) {
			Core_Model_Auditoria::registrar('acceso.denegado', array('entidad' => 'solicitud', 'entidad_id' => (int) $id));
		}
		return null;
	}
}
