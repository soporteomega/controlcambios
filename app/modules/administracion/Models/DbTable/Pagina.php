<?php

/**
 * clase que genera la insercion y edicion de Paginas en la base de datos
 */
class Administracion_Model_DbTable_Pagina extends Db_Table
{
	protected $_name = 'paginas';
	protected $_id = 'pagina_id';

	private $_campos = array(
		'pagina_padre',
		'pagina_slug',
		'pagina_titulo',
		'pagina_descripcion',
		'pagina_banner_tipo',
		'pagina_menu',
		'pagina_estado',
	);

	private function getValues($data)
	{
		$values = array();
		foreach ($this->_campos as $campo) {
			$values[] = isset($data[$campo]) ? $data[$campo] : '';
		}
		return $values;
	}

	public function insert($data)
	{
		$columnas = implode(', ', $this->_campos);
		$placeholders = implode(', ', array_fill(0, count($this->_campos), '?'));
		$query = "INSERT INTO paginas( " . $columnas . ") VALUES (" . $placeholders . ")";
		$this->_conn->execute($query, $this->getValues($data));
		return $this->_conn->getInsertId();
	}

	public function update($data, $id)
	{
		$asignaciones = array();
		foreach ($this->_campos as $campo) {
			$asignaciones[] = $campo . ' = ?';
		}
		$query = "UPDATE paginas SET " . implode(', ', $asignaciones) . " WHERE pagina_id = ?";
		$params = $this->getValues($data);
		$params[] = $id;
		$this->_conn->execute($query, $params);
	}

	/**
	 * ¿Hay otra pagina con este slug bajo el mismo padre?
	 */
	public function slugOcupado($slug, $padre, $excluirId = 0)
	{
		$lista = $this->getList(
			"pagina_slug = ? AND pagina_padre = ? AND pagina_id != ?",
			"",
			array($slug, $padre, $excluirId)
		);
		return count($lista) > 0;
	}

	public function raices($excluirId = 0)
	{
		return $this->getList("pagina_padre = 0 AND pagina_id != ?", "orden ASC", array($excluirId));
	}

	/**
	 * Paginas que pueden ser padre de otra. El home queda fuera: su direccion es
	 * la raiz del sitio, no un prefijo del que colgar.
	 */
	public function posiblesPadres($excluirId = 0)
	{
		return $this->getList(
			"pagina_padre = 0 AND pagina_id != ? AND pagina_id != ?",
			"orden ASC",
			array(Page_Model_DbTable_Pagina::HOME_ID, $excluirId)
		);
	}

	/**
	 * Paginas como opciones de un select: id => titulo, con las hijas debajo de
	 * su padre. Es la lista de secciones que ven los administradores de
	 * contenidos y de publicidad.
	 */
	public function opciones()
	{
		$opciones = array();
		foreach ($this->raices() as $raiz) {
			$opciones[$raiz->pagina_id] = $raiz->pagina_titulo;
			$hijas = $this->getList("pagina_padre = ?", "orden ASC", array($raiz->pagina_id));
			foreach ($hijas as $hija) {
				$opciones[$hija->pagina_id] = '— ' . $hija->pagina_titulo;
			}
		}
		return $opciones;
	}
}
