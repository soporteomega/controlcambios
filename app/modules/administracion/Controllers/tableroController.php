<?php

/** Panel global: todas las solicitudes de todas las empresas, con filtros y exportacion. */
class Administracion_tableroController extends Administracion_mainController
{
	public $botonpanel = 20;
	protected $permiso = array('solicitud.ver_todas', 'roles.administrar', 'empresas.administrar', 'formatos.administrar', 'comite.administrar', 'auditoria.ver', 'usuarios.administrar_todos');
	protected $_csrf_section = 'administracion_tablero';

	protected function _filtros()
	{
		$f = array('empresa' => $this->_getDecryptedIdParam('empresa'), 'area' => $this->_getDecryptedIdParam('area'));
		foreach (array('q', 'estado', 'urgencia', 'fecha', 'desde', 'hasta') as $c) {
			$f[$c] = trim((string) $this->_getRawParam($c));
		}
		return $f;
	}

	public function indexAction()
	{
		$this->_titulo('Tablero');
		$f = $this->_filtros();
		$db = App::getDbConnection();
		$desde = $this->_paginar(Core_Model_Solicitud_Consulta::contar($f));
		$this->_view->filtro = $f;
		$this->_view->lista = Core_Model_Solicitud_Consulta::listar($f, 'reciente', 25, $desde);
		$this->_view->porEstado = Core_Model_Solicitud_Consulta::porEstado(array('estado' => '') + $f);
		$this->_view->empresas = $db->execute("SELECT empresa_id, empresa_nombre FROM empresa WHERE empresa_tipo = 'proveedor' ORDER BY empresa_nombre")->fetchAsObject();
		$this->_view->areas = $db->execute("SELECT area_id, area_nombre FROM area INNER JOIN empresa ON empresa_id = area_empresa WHERE empresa_tipo = 'opain' ORDER BY area_nombre")->fetchAsObject();
	}

	/** Las columnas de la Hoja2 del formato, mas las de control. */
	public function exportarAction()
	{
		$f = $this->_filtros();
		$filas = array(array('Fecha de Requerimiento', 'Proyecto / Sistema', 'Elementos de Configuración Afectados', 'Descripción Cambio', 'Nombre', 'Área', 'Fecha de Ejecución', 'Acompañó', 'Código', 'Proveedor', 'Estado', 'Urgencia'));
		$lista = Core_Model_Solicitud_Consulta::listar($f, 'reciente', 5000);
		$r = array();
		foreach (array_chunk(array_map(fn($s) => (int) $s->solicitud_id, $lista), 500) as $ids) {
			foreach (App::getDbConnection()->execute('SELECT solsec_solicitud, solsec_respuestas FROM solicitud_seccion WHERE solsec_solicitud IN (' . implode(',', $ids) . ')')->fetchAsObject() as $x) {
				$r[$x->solsec_solicitud] = (json_decode($x->solsec_respuestas, true) ?: array()) + (isset($r[$x->solsec_solicitud]) ? $r[$x->solsec_solicitud] : array());
			}
		}
		foreach ($lista as $s) {
			$v = fn($k) => isset($r[$s->solicitud_id][$k]) && is_string($r[$s->solicitud_id][$k]) ? $r[$s->solicitud_id][$k] : '';
			$filas[] = array(Core_Model_Ui::fecha($s->solicitud_fecha, false), $s->solicitud_titulo, $v('elementos'), $v('descripcion'), $v('sol_nombre') ?: $s->solicitante, $v('sol_area') ?: $s->area_nombre, Core_Model_Ui::fecha($s->solicitud_inicio), $v('resp_nombre'), $s->solicitud_codigo, $s->empresa_nombre, Core_Model_Solicitud_Estados::info($s->solicitud_estado)['nombre'], $s->solicitud_urgencia);
		}
		Core_Model_Auditoria::registrar('tablero.exportar', array('despues' => array('filas' => count($lista)) + array_filter($f)));
		$x = Core_Model_Exportar_Excel::libro('Solicitudes', $filas);
		while (ob_get_level()) {
			ob_end_clean();
		}
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="solicitudes ' . date('Y-m-d') . '.xlsx"');
		header('Content-Length: ' . strlen($x));
		echo $x;
		exit;
	}
}
