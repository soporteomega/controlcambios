<?php

/** Todo lo que se puede poner en un documento de una solicitud, ya en texto. */
class Core_Model_Exportar_Datos
{
	/** Marcadores propios del sistema; los demas son campos del formato. */
	const SISTEMA = array(
		'_codigo' => 'Código de la solicitud, con su ticket', '_fecha' => 'Fecha en que se inició (|fecha |dia |mes |anio)', '_proveedor' => 'Empresa proveedora',
		'_firma_nombre' => 'Nombre de quien firmó', '_firma_rol' => 'Rol de quien firmó', '_firma' => 'Constancia de la firma', '_anexos' => 'Nombres de los archivos',
		'_sesion' => 'Número de la sesión del comité', '_cargo.1' => 'Decisión del cargo 1 (y 2, 3…)', '_aprobada=si' => 'X si el comité la aprobó (o =no)', '_observaciones' => 'Comentarios y notas del comité', '_revision' => 'Número de revisión',
	);

	public $solicitud;
	public $formato;
	public $valores;
	public $archivos;
	public $nombres;
	public $revision = null;
	public $item = null;
	public $cargos = array();
	/** Secciones que se muestran a quien lo descarga */
	public $secciones;

	/** @param int $numero revision firmada; 0 para la version actual */
	public function __construct($s, $numero = 0)
	{
		$db = App::getDbConnection();
		$x = new Core_Model_Solicitud_Expediente($s);
		$this->solicitud = $s;
		$this->formato = $x->formato;
		$this->valores = $x->valores;
		$this->archivos = $x->archivos;
		$this->secciones = $x->visibles();
		$this->nombres = Core_Model_Solicitud_Expediente::nombres($s);
		$abierta = in_array($s->solicitud_estado, array('borrador', 'pendiente_proveedor', 'en_proveedor', 'revision_opain', 'con_observaciones'));
		if (!$numero && ($abierta || !$s->solicitud_revision)) {
			return; // aun no hay nada firmado que mostrar
		}
		$r = $db->execute('SELECT * FROM solicitud_revision WHERE revision_solicitud = ? AND revision_numero = ?', array($s->solicitud_id, $numero ?: $s->solicitud_revision))->fetchAsObject();
		if (!$r) {
			throw new Core_Model_Aviso('Esa revisión no existe.');
		}
		$this->revision = $r[0];
		$c = json_decode($r[0]->revision_contenido, true);
		$secretario = array();
		if ((int) $r[0]->revision_numero === (int) $s->solicitud_revision) {
			// La seccion de Tecnologia se puede completar despues de la firma.
			foreach ($this->secciones as $k => $sec) {
				if ($sec['responsable'] === 'secretario') {
					$secretario += $x->secciones[$k]->respuestas;
				}
			}
		}
		$this->valores = $secretario + $c['valores'];
		$this->archivos = Core_Model_Adjunto::deSolicitud($s->solicitud_id, $c['adjuntos']);
		if (Core_Model_Zona::esProveedor()) {
			// La revision guarda tambien lo interno que puso quien firmo (prioridad, tipo).
			$this->valores = array_filter($this->valores, fn($k) => !isset($this->formato->campos[$k]) || isset($this->secciones[$this->formato->campos[$k]['seccion']]), ARRAY_FILTER_USE_KEY);
			return; // el comite es interno de OPAIN: esa parte queda en blanco
		}
		$i = $db->execute("SELECT i.*, se.sesion_numero, se.sesion_fecha FROM sesion_item i INNER JOIN sesion se ON se.sesion_id = i.item_sesion WHERE i.item_revision = ? AND i.item_resultado NOT IN ('aplazada', 'cancelada') ORDER BY i.item_id DESC LIMIT 1", array($r[0]->revision_id))->fetchAsObject();
		if ($i) {
			$this->item = $i[0];
			$this->cargos = Core_Model_Comite::cargosDe($i[0]->item_id);
		}
	}

	/** Texto de un marcador (sin llaves), o null si no existe. */
	public function valor($marcador)
	{
		if (preg_match('/^([\w.]+)=(\w+)$/', $marcador, $m)) {
			$v = $m[1] === '_aprobada' ? $this->_aprobada() : (isset($this->formato->campos[$m[1]]) ? (isset($this->valores[$m[1]]) ? $this->valores[$m[1]] : '') : null);
			return $v === null ? null : ((is_array($v) ? in_array($m[2], $v, true) : $v === $m[2]) ? 'X' : '');
		}
		list($clave, $filtro) = explode('|', $marcador) + array(1 => '');
		if ($clave[0] === '_') {
			return $this->_sistema($clave, $filtro);
		}
		$p = explode('.', $clave);
		if (!isset($this->formato->campos[$p[0]])) {
			return null;
		}
		$c = $this->formato->campos[$p[0]];
		$v = isset($this->valores[$p[0]]) ? $this->valores[$p[0]] : '';
		if (!Core_Model_Formato::visible($c, $this->valores)) {
			$v = $c['tipo'] === 'tabla' ? array() : '';
		}
		if ($c['tipo'] === 'tabla') {
			if (count($p) !== 3) {
				return null;
			}
			$col = array_values(array_filter($c['columnas'], fn($x) => $x['clave'] === $p[2]));
			if (!$col) {
				return null;
			}
			$fila = is_array($v) && isset($v[$p[1] - 1]) ? $v[$p[1] - 1] : null;
			if (!$fila) {
				return '';
			}
			return $this->_filtrar($col[0], $col[0]['tipo'] === 'calculado' ? Core_Model_Formato::calcular($col[0], $fila) : (isset($fila[$p[2]]) ? $fila[$p[2]] : ''), $filtro);
		}
		return $c['tipo'] === 'archivo' ? $this->_anexos($p[0]) : $this->_filtrar($c, $v, $filtro);
	}

	protected function _filtrar($campo, $v, $filtro)
	{
		$formatos = array('fecha' => 'd/m/Y', 'hora' => 'H:i', 'dia' => 'd', 'mes' => 'm', 'anio' => 'Y');
		if ($filtro !== '' && isset($formatos[$filtro])) {
			$t = is_string($v) && $v !== '' ? strtotime($v) : false;
			return $t ? date($formatos[$filtro], $t) : '';
		}
		return $campo ? Core_Model_Formato::texto($campo, $v) : (string) $v;
	}

	protected function _anexos($campo = null)
	{
		$n = array();
		foreach ($this->archivos as $c => $lista) {
			foreach ($campo === null || $campo === $c ? $lista : array() as $a) {
				$n[] = $a->adjunto_nombre;
			}
		}
		return implode("\n", $n);
	}

	protected function _aprobada()
	{
		if (!$this->item) {
			return '';
		}
		return $this->item->item_resultado === 'aprobada' ? 'si' : 'no';
	}

	protected function _sistema($clave, $filtro)
	{
		$s = $this->solicitud;
		$r = $this->revision;
		if (preg_match('/^_cargo\.(\d+)$/', $clave, $m)) {
			foreach ($this->cargos as $c) {
				if ((int) $c->cargo_orden === (int) $m[1] && $c->aprobacion_id) {
					return Core_Model_Comite::DECISIONES[$c->aprobacion_decision][0] . "\n" . $c->aprobacion_nombre . "\n" . date('d/m/Y', strtotime($c->aprobacion_fecha));
				}
			}
			return '';
		}
		switch ($clave) {
			case '_codigo': return $s->solicitud_codigo . ($s->solicitud_ticket !== '' ? ' / ' . $s->solicitud_ticket : '');
			case '_fecha': return $this->_filtrar(null, $s->solicitud_fecha, $filtro ?: 'fecha');
			case '_proveedor': return (string) $this->nombres->proveedor;
			case '_revision': return $r ? (string) $r->revision_numero : '';
			case '_firma_nombre': return $r ? $r->revision_firma_nombre : '';
			case '_firma_rol': return $r ? $r->revision_firma_rol : '';
			case '_firma': return $r ? 'Aceptada en la plataforma el ' . Core_Model_Ui::fecha($r->revision_fecha) : '';
			case '_anexos': return $this->_anexos();
			case '_sesion': return $this->item ? (string) $this->item->sesion_numero : '';
			case '_observaciones':
				$t = array();
				foreach ($this->cargos as $c) {
					$x = array_merge(array($c->aprobacion_comentario), array_values(json_decode((string) $c->aprobacion_secciones, true) ?: array()));
					if ($x = array_filter($x)) {
						$t[] = $c->cargo_nombre . ': ' . implode(' ', $x);
					}
				}
				if ($this->item && $this->item->item_nota) {
					$t[] = $this->item->item_nota;
				}
				return implode("\n", $t);
		}
		return null;
	}
}
