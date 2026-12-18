<?php

class Core_Model_DbTable_Notificacion extends Db_Table
{
	protected $_name = 'notificacion';
	protected $_id = 'notificacion_id';

	public function sinLeer($userId)
	{
		return (int) $this->getListCount('notificacion_user = ? AND notificacion_leida IS NULL', '', array($userId))[0]->total;
	}

	public function ultimas($userId, $cuantas)
	{
		return $this->_conn->execute('SELECT * FROM notificacion WHERE notificacion_user = ? ORDER BY notificacion_id DESC LIMIT ' . (int) $cuantas, array($userId))->fetchAsObject();
	}

	/** Marca un aviso propio como leido y devuelve su ruta, o null si no es de esa persona. */
	public function abrir($id, $userId)
	{
		$r = $this->_conn->execute('SELECT notificacion_ruta FROM notificacion WHERE notificacion_id = ? AND notificacion_user = ?', array($id, $userId))->fetchAsObject();
		if (!$r) {
			return null;
		}
		$this->_conn->execute('UPDATE notificacion SET notificacion_leida = ? WHERE notificacion_id = ? AND notificacion_leida IS NULL', array(date('Y-m-d H:i:s'), $id));
		return $r[0]->notificacion_ruta;
	}

	/** Icono y color segun lo que cuenta el titulo: [icono, color]. */
	public static function icono($titulo)
	{
		foreach (array(
			'/cancel/iu' => array('x', 'danger'), '/aprobad|ejecutad|cerrad/iu' => array('check', 'ok'), '/observacion|aplaz/iu' => array('alerta', 'warn'),
			'/sesi[oó]n|comit[eé]/iu' => array('calendario', ''), '/revisi[oó]n/iu' => array('buscar', ''), '/asign/iu' => array('lista', ''), '/tom[oó]/iu' => array('persona', ''),
		) as $patron => $icono) {
			if (preg_match($patron, $titulo)) {
				return $icono;
			}
		}
		return array('campana', '');
	}

	public function marcarLeidas($userId)
	{
		$this->_conn->execute('UPDATE notificacion SET notificacion_leida = ? WHERE notificacion_user = ? AND notificacion_leida IS NULL', array(date('Y-m-d H:i:s'), $userId));
	}
}
