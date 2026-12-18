<?php

/** Una solicitud con su formato, sus respuestas y sus archivos. */
class Core_Model_Solicitud_Expediente
{
	public $solicitud;
	public $formato;
	/** clave de seccion => fila de solicitud_seccion, con las respuestas ya decodificadas */
	public $secciones = array();
	/** campo => valor, de todas las secciones */
	public $valores = array();
	public $archivos = array();
	public $observaciones = array();

	public function __construct($solicitud)
	{
		$db = App::getDbConnection();
		$this->solicitud = $solicitud;
		$this->formato = Core_Model_Formato::cargar($solicitud->solicitud_version);
		foreach ($db->execute('SELECT * FROM solicitud_seccion WHERE solsec_solicitud = ?', array($solicitud->solicitud_id))->fetchAsObject() as $f) {
			$f->respuestas = json_decode($f->solsec_respuestas, true) ?: array();
			$f->auditada = json_decode($f->solsec_auditada, true) ?: array();
			$this->secciones[$f->solsec_clave] = $f;
			$this->valores = $f->respuestas + $this->valores;
		}
		// Las horas de los planes dependen del inicio de la ventana: se calculan al leer.
		$this->valores = Core_Model_Formato_Plan::completar($this->formato->campos, $this->valores);
		$this->archivos = Core_Model_Adjunto::deSolicitud($solicitud->solicitud_id);
		$this->observaciones = $db->execute('SELECT * FROM observacion WHERE observacion_solicitud = ? ORDER BY observacion_id DESC', array($solicitud->solicitud_id))->fetchAsObject();
		$this->_ocultarComite();
	}

	/**
	 * El comite es interno de OPAIN. El proveedor no ve la seccion que se llena
	 * para el ni de quien vino cada observacion, solo lo que debe corregir.
	 */
	protected function _ocultarComite()
	{
		if (!Core_Model_Zona::esProveedor()) {
			return;
		}
		$ajenos = array_filter($this->formato->campos, fn($c) => $this->formato->secciones[$c['seccion']]['responsable'] === 'secretario');
		$this->valores = array_diff_key($this->valores, $ajenos);
		$this->archivos = array_diff_key($this->archivos, $ajenos);
		foreach ($this->observaciones as $o) {
			$o->observacion_origen = 'Revisión de OPAIN';
		}
	}

	/** Secciones que puede ver quien esta conectado. */
	public function visibles()
	{
		return Core_Model_Zona::esProveedor() ? array_filter($this->formato->secciones, fn($s) => $s['responsable'] !== 'secretario') : $this->formato->secciones;
	}

	/** Errores de una seccion, con todo lo que las reglas necesitan ver. */
	public function errores($clave)
	{
		$papel = $this->formato->papel('urgencia');
		return Core_Model_Formato_Validador::validar($this->formato->secciones[$clave], $this->valores, array(
			'critica' => $papel && isset($this->valores[$papel]) && $this->valores[$papel] === 'critica',
			'archivos' => array_map('count', $this->archivos),
		));
	}

	/** Observaciones sin resolver de una seccion. */
	public function observada($clave)
	{
		return array_filter($this->observaciones, fn($o) => $o->observacion_seccion === $clave && $o->observacion_resuelta === null);
	}

	/** Secciones que quien esta conectado puede editar ahora. */
	public function editables()
	{
		return array_keys(array_filter($this->formato->secciones, fn($s) => Core_Model_Solicitud_Flujo::puedeEditar($this->solicitud, $s, $this->secciones[$s['clave']])));
	}

	/** Datos de la empresa y de las personas, para mostrar y para exportar. */
	public static function nombres($s)
	{
		return App::getDbConnection()->execute('SELECT e.empresa_nombre AS proveedor, a.area_nombre AS area, so.user_names AS solicitante, so.user_state AS solicitante_activo, r.user_names AS responsable, i.user_names AS iniciador
			FROM solicitud s LEFT JOIN empresa e ON e.empresa_id = s.solicitud_empresa LEFT JOIN area a ON a.area_id = s.solicitud_area
			INNER JOIN user so ON so.user_id = s.solicitud_solicitante LEFT JOIN user r ON r.user_id = s.solicitud_responsable LEFT JOIN user i ON i.user_id = s.solicitud_iniciador WHERE s.solicitud_id = ?', array($s->solicitud_id))->fetchAsObject()[0];
	}
}
