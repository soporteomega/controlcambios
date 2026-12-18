<?php

/** Calendario de cambios por mes o semana, con un color y un texto por estado. */
class Administracion_calendarioController extends Administracion_mainController
{
	public $botonpanel = 21;
	protected $permiso = 'solicitud.ver_todas';
	protected $_csrf_section = 'administracion_calendario';

	public function indexAction()
	{
		$this->_titulo('Calendario de cambios');
		$dia = DateTime::createFromFormat('!Y-m-d', $this->_getRawParam('dia')) ?: new DateTime('today');
		$semana = $this->_getRawParam('vista') === 'semana';
		$fecha = isset(Core_Model_Solicitud_Consulta::FECHAS[$this->_getRawParam('fecha')]) ? $this->_getRawParam('fecha') : 'ejecucion';
		$ini = $semana ? (clone $dia)->modify('monday this week') : (clone $dia)->modify('first day of this month')->modify('monday this week');
		$fin = $semana ? (clone $ini)->modify('+6 days') : (clone $dia)->modify('last day of this month')->modify('sunday this week');
		$f = array('empresa' => $this->_getDecryptedIdParam('empresa'), 'estado' => $this->_getRawParam('estado'), 'urgencia' => '', 'fecha' => $fecha);
		// Un cambio que empezo antes del rango puede seguir en curso: se busca con margen y se recorta abajo.
		$lista = Core_Model_Solicitud_Consulta::listar($f + array('desde' => (clone $ini)->modify($fecha === 'ejecucion' ? '-31 days' : '0 days')->format('Y-m-d'), 'hasta' => $fin->format('Y-m-d')), 'ventana', 2000);
		$dias = array();
		foreach ($lista as $s) {
			$col = array('ejecucion' => 'solicitud_inicio', 'creacion' => 'solicitud_fecha', 'comite' => 'comite_fecha')[$fecha];
			$a = substr($s->$col, 0, 10);
			$b = $fecha === 'ejecucion' && $s->solicitud_fin ? date('Y-m-d', strtotime($s->solicitud_fin) - 1) : $a;
			$s->momento = $s->$col;
			for ($d = new DateTime(max($a, $ini->format('Y-m-d'))); $d->format('Y-m-d') <= min(max($a, $b), $fin->format('Y-m-d')); $d->modify('+1 day')) {
				$dias[$d->format('Y-m-d')][] = $s;
			}
		}
		$v = $this->_view;
		$v->dias = $dias;
		$v->ini = $ini;
		$v->fin = $fin;
		$v->dia = $dia;
		$v->semana = $semana;
		$v->filtro = $f;
		$v->empresas = App::getDbConnection()->execute("SELECT empresa_id, empresa_nombre FROM empresa WHERE empresa_tipo = 'proveedor' ORDER BY empresa_nombre")->fetchAsObject();
	}
}
