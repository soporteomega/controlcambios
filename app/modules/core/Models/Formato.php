<?php

/**
 * Una version de formato. Su definicion es un arreglo de secciones con campos;
 * cada seccion es un paso del wizard y tiene un unico responsable.
 */
class Core_Model_Formato
{
	const TIPOS = array(
		'texto' => 'Texto corto', 'area' => 'Texto largo', 'numero' => 'Número', 'moneda' => 'Moneda', 'fecha' => 'Fecha',
		'hora' => 'Hora', 'fecha_hora' => 'Fecha y hora', 'correo' => 'Correo', 'telefono' => 'Teléfono', 'si_no' => 'Sí / No',
		'lista' => 'Lista', 'multiple' => 'Selección múltiple', 'tabla' => 'Tabla repetible', 'archivo' => 'Archivos',
	);
	const RESPONSABLES = array('opain' => 'OPAIN', 'proveedor' => 'Proveedor', 'ambos' => 'Proveedor', 'secretario' => 'Secretario del comité');
	/** Campos que la plataforma necesita conocer, y los tipos que admite cada uno. */
	const PAPELES = array('titulo' => array('texto', 'area'), 'urgencia' => array('lista'), 'inicio' => array('fecha_hora'), 'duracion' => array('numero'));

	public $version;
	public $secciones = array();
	public $campos = array();
	protected $_papeles = array();

	public function __construct($definicion, $version = null)
	{
		$this->version = $version;
		$def = is_array($definicion) ? $definicion : json_decode($definicion, true);
		foreach ($def['secciones'] as $s) {
			$this->secciones[$s['clave']] = $s;
			foreach ($s['campos'] as $c) {
				$this->campos[$c['clave']] = $c + array('seccion' => $s['clave'], 'obligatorio' => false);
				if (!empty($c['papel'])) {
					$this->_papeles[$c['papel']] = $c['clave'];
				}
			}
		}
	}

	/** @return Core_Model_Formato */
	public static function cargar($versionId)
	{
		$r = App::getDbConnection()->execute('SELECT v.*, f.* FROM formato_version v INNER JOIN formato f ON f.formato_id = v.version_formato WHERE version_id = ?', array($versionId))->fetchAsObject();
		return $r ? new self($r[0]->version_definicion, $r[0]) : null;
	}

	/** Versiones con las que se puede iniciar una solicitud. */
	public static function publicados()
	{
		return App::getDbConnection()->execute("SELECT version_id, version_numero, formato_codigo, formato_nombre FROM formato_version INNER JOIN formato ON formato_id = version_formato WHERE version_estado = 'publicada' ORDER BY formato_nombre, version_id DESC")->fetchAsObject();
	}

	public function papel($papel)
	{
		return isset($this->_papeles[$papel]) ? $this->_papeles[$papel] : null;
	}

	/** @return bool si el campo se muestra con estos valores */
	public static function visible(array $campo, array $valores)
	{
		if (empty($campo['condicion']['campo'])) {
			return true;
		}
		$v = isset($valores[$campo['condicion']['campo']]) ? $valores[$campo['condicion']['campo']] : null;
		return is_array($v) ? in_array($campo['condicion']['valor'], $v, true) : (string) $v === (string) $campo['condicion']['valor'];
	}

	public static function texto(array $campo, $valor)
	{
		if ($valor === null || $valor === '' || $valor === array()) {
			return '';
		}
		$opciones = isset($campo['opciones']) ? array_column($campo['opciones'], 'texto', 'valor') : array();
		switch ($campo['tipo']) {
			case 'si_no': return $valor === 'si' ? 'Sí' : 'No';
			case 'lista': return isset($opciones[$valor]) ? $opciones[$valor] : $valor;
			case 'multiple': return implode(', ', array_map(fn($v) => isset($opciones[$v]) ? $opciones[$v] : $v, $valor));
			case 'fecha': case 'fecha_hora': return Core_Model_Ui::fecha($valor);
			case 'duracion': return Core_Model_Formato_Plan::texto($valor);
			case 'moneda': case 'calculado': return '$ ' . number_format((float) $valor, 2, ',', '.');
			default: return (string) $valor;
		}
	}

	/** Valor de una columna calculada: producto de otras dos. */
	public static function calcular(array $columna, array $fila)
	{
		$total = 1;
		foreach ($columna['producto'] as $c) {
			if (!isset($fila[$c]) || !is_numeric($fila[$c])) {
				return '';
			}
			$total *= $fila[$c];
		}
		return round($total, 2);
	}
}
