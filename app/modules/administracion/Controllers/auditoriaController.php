<?php

/** Visor de auditoria: solo lectura. */
class Administracion_auditoriaController extends Administracion_mainController
{
	public $botonpanel = 26;
	protected $permiso = 'auditoria.ver';
	protected $_csrf_section = 'administracion_auditoria';

	public function indexAction()
	{
		$this->_titulo('Auditoría');
		$f = array();
		foreach (array('usuario', 'accion', 'desde', 'hasta', 'ip') as $c) {
			$f[$c] = trim($this->_getRawParam($c));
		}
		$f['empresa'] = $this->_getDecryptedIdParam('empresa');
		$f['solicitud'] = trim($this->_getRawParam('solicitud'));
		$w = array('1 = 1');
		$p = array();
		$reglas = array('usuario' => array('auditoria_usuario LIKE ?', "%{$f['usuario']}%"), 'accion' => array('auditoria_accion = ?', $f['accion']), 'ip' => array('auditoria_ip = ?', $f['ip']),
			'desde' => array('auditoria_fecha >= ?', $f['desde'] . ' 00:00:00'), 'hasta' => array('auditoria_fecha <= ?', $f['hasta'] . ' 23:59:59'), 'empresa' => array('auditoria_empresa = ?', $f['empresa']),
			'solicitud' => array('auditoria_solicitud IN (SELECT solicitud_id FROM solicitud WHERE solicitud_codigo = ?)', $f['solicitud']));
		foreach ($reglas as $c => list($sql, $valor)) {
			if ($f[$c] && !(in_array($c, array('desde', 'hasta')) && !preg_match('/^\d{4}-\d\d-\d\d$/', $f[$c]))) {
				$w[] = $sql;
				$p[] = $valor;
			}
		}
		$where = implode(' AND ', $w);
		$db = App::getDbConnection();
		$desde = $this->_paginar($db->execute("SELECT COUNT(*) AS n FROM auditoria WHERE $where", $p)->fetchAsObject()[0]->n, 50);
		$this->_view->lista = $db->execute("SELECT a.*, e.empresa_nombre, s.solicitud_codigo FROM auditoria a LEFT JOIN empresa e ON e.empresa_id = a.auditoria_empresa LEFT JOIN solicitud s ON s.solicitud_id = a.auditoria_solicitud WHERE $where ORDER BY auditoria_id DESC LIMIT $desde, 50", $p)->fetchAsObject();
		$this->_view->acciones = $db->execute('SELECT DISTINCT auditoria_accion AS a FROM auditoria ORDER BY 1')->fetchAsObject();
		$this->_view->empresas = $db->execute('SELECT empresa_id, empresa_nombre FROM empresa ORDER BY empresa_nombre')->fetchAsObject();
		$this->_view->filtro = $f;
	}
}
