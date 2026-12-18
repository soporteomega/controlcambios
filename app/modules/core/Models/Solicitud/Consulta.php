<?php

/** Busqueda de solicitudes con filtros, siempre dentro del alcance de quien consulta. */
class Core_Model_Solicitud_Consulta
{
	const FROM = 'FROM solicitud s
		LEFT JOIN empresa e ON e.empresa_id = s.solicitud_empresa
		LEFT JOIN area a ON a.area_id = s.solicitud_area
		INNER JOIN user so ON so.user_id = s.solicitud_solicitante
		LEFT JOIN user r ON r.user_id = s.solicitud_responsable';
	const ORDENES = array('reciente' => 's.solicitud_id DESC', 'ventana' => 's.solicitud_inicio IS NULL, s.solicitud_inicio', 'codigo' => 's.solicitud_codigo');
	/** Fecha por la que se filtra o se ubica en el calendario. */
	const FECHAS = array(
		'ejecucion' => 's.solicitud_inicio',
		'creacion' => 's.solicitud_fecha',
		'comite' => "(SELECT MAX(se.sesion_fecha) FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion WHERE i.item_solicitud = s.solicitud_id AND se.sesion_estado <> 'cancelada')",
	);

	/**
	 * @param array $f q, estado (texto o arreglo), empresa, area, urgencia, fecha (clave de FECHAS), desde, hasta
	 * @return array [where, parametros]
	 */
	public static function where(array $f)
	{
		list($sql, $p) = Core_Model_Alcance::filtro();
		$w = array($sql);
		if (!empty($f['q'])) {
			$w[] = '(s.solicitud_codigo LIKE ? OR s.solicitud_titulo LIKE ? OR s.solicitud_ticket LIKE ?)';
			$q = '%' . addcslashes($f['q'], '%_\\') . '%';
			array_push($p, $q, $q, $q);
		}
		$estados = Core_Model_Solicitud_Estados::reales(isset($f['estado']) ? (array) $f['estado'] : array());
		if ($estados) {
			$w[] = 's.solicitud_estado IN (' . implode(',', array_fill(0, count($estados), '?')) . ')';
			$p = array_merge($p, $estados);
		}
		foreach (array('empresa' => 's.solicitud_empresa', 'area' => 's.solicitud_area', 'urgencia' => 's.solicitud_urgencia', 'responsable' => 's.solicitud_responsable', 'solicitante' => 's.solicitud_solicitante') as $k => $col) {
			if (!empty($f[$k])) {
				$w[] = "$col = ?";
				$p[] = $f[$k];
			}
		}
		$fecha = self::FECHAS[isset($f['fecha'], self::FECHAS[$f['fecha']]) ? $f['fecha'] : 'ejecucion'];
		foreach (array('desde' => array('>=', ' 00:00:00'), 'hasta' => array('<=', ' 23:59:59')) as $k => list($op, $hora)) {
			if (!empty($f[$k]) && preg_match('/^\d{4}-\d\d-\d\d$/', $f[$k])) {
				$w[] = "$fecha $op ?";
				$p[] = $f[$k] . $hora;
			}
		}
		return array(implode(' AND ', $w), $p);
	}

	public static function contar(array $f)
	{
		list($w, $p) = self::where($f);
		return (int) App::getDbConnection()->execute('SELECT COUNT(*) AS n ' . self::FROM . " WHERE $w", $p)->fetchAsObject()[0]->n;
	}

	public static function listar(array $f, $orden = 'reciente', $limite = 1000, $desde = 0)
	{
		list($w, $p) = self::where($f);
		return App::getDbConnection()->execute('SELECT s.*, e.empresa_nombre, a.area_nombre, so.user_names AS solicitante, r.user_names AS responsable, ' . self::FECHAS['comite'] . ' AS comite_fecha ' . self::FROM . " WHERE $w ORDER BY " . (isset(self::ORDENES[$orden]) ? self::ORDENES[$orden] : self::ORDENES['reciente']) . ' LIMIT ' . (int) $desde . ', ' . (int) $limite, $p)->fetchAsObject();
	}

	/** estado => cantidad, con los estados que conoce quien consulta */
	public static function porEstado(array $f = array())
	{
		list($w, $p) = self::where($f);
		$n = array();
		foreach (App::getDbConnection()->execute('SELECT s.solicitud_estado AS e, COUNT(*) AS n ' . self::FROM . " WHERE $w GROUP BY s.solicitud_estado", $p)->fetchAsObject() as $x) {
			$e = Core_Model_Solicitud_Estados::visible($x->e);
			$n[$e] = (isset($n[$e]) ? $n[$e] : 0) + (int) $x->n;
		}
		return $n;
	}

	/** Lo que espera a quien esta conectado: titulo => solicitudes. */
	public static function pendientes()
	{
		$yo = Core_Model_Sesion::usuario();
		$puede = fn($c) => Core_Model_Permisos::puede($c);
		$g = array();
		if ($yo->empresa_tipo !== 'opain') {
			if ($puede('solicitud.completar')) {
				$g['Para completar'] = self::listar(array('estado' => array('en_proveedor', 'con_observaciones'), 'responsable' => $yo->user_id));
				$g['Sin tomar en su empresa'] = array_values(array_filter(self::listar(array('estado' => array('pendiente_proveedor', 'con_observaciones'))), fn($s) => !$s->solicitud_responsable));
			}
		} else {
			$mias = array('solicitante' => $yo->user_id);
			if ($puede('solicitud.crear')) {
				$g['Borradores por asignar'] = self::listar($mias + array('estado' => 'borrador'));
			}
			if ($puede('solicitud.revisar')) {
				$g['Por revisar y firmar'] = self::listar($mias + array('estado' => 'revision_opain'));
				$g['Con observaciones'] = self::listar($mias + array('estado' => 'con_observaciones'));
			}
			if ($puede('solicitud.cerrar')) {
				$g['Por ejecutar o cerrar'] = self::listar($mias + array('estado' => array('aprobada', 'ejecutada')));
			}
			if ($puede('comite.sesiones')) {
				$g['Listas para una sesión'] = self::listar(array('estado' => 'lista_comite'));
			}
		}
		return array_filter($g);
	}
}
