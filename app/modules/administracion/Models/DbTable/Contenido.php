<?php
/**
 * clase que genera la insercion y edicion  de Contenidos en la base de datos
 */
class Administracion_Model_DbTable_Contenido extends Db_Table
{
	/**
	 * [ nombre de la tabla actual]
	 * @var string
	 */
	protected $_name = 'contenido';

	/**
	 * [ identificador de la tabla actual en la base de datos]
	 * @var string
	 */
	protected $_id = 'contenido_id';

	/**
	 * insert recibe la informacion de un Contenido y la inserta en la base de datos
	 * @param  array Array array con la informacion con la cual se va a realizar la insercion en la base de datos
	 * @return integer      identificador del  registro que se inserto
	 */
	/**
	 * Columnas que se escriben desde el formulario, en el orden en que viajan
	 * a la consulta preparada.
	 */
	private $_campos = array(
		'contenido_seccion',
		'contenido_tipo',
		'contenido_padre',
		'contenido_columna',
		'contenido_columna_espacios',
		'contenido_disenio',
		'contenido_borde',
		'contenido_estado',
		// Solo significan algo en un contenedor de nivel raiz: lo marcan como
		// opcion del menu del header, le dan el texto corto de esa opcion y el
		// ancla a la que apunta.
		'contenido_menu',
		'contenido_menu_titulo',
		'contenido_ancla',
		'contenido_fecha',
		'contenido_titulo',
		'contenido_titulo_ver',
		'contenido_imagen',
		'contenido_imagen_responsive',
		'contenido_archivo',
		'contenido_fondo_imagen',
		'contenido_fondo_imagen_tipo',
		'contenido_fondo_color',
		'contenido_introduccion',
		'contenido_descripcion',
		'contenido_enlace',
		'contenido_vermas',
		'contenido_columna_alineacion',
		'contenido_enlace_abrir',
	);

	/**
	 * Toma de $data los valores de $_campos, en orden, para enlazarlos a los "?".
	 */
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
		$query = "INSERT INTO contenido( " . $columnas . ") VALUES (" . $placeholders . ")";
		$this->_conn->execute($query, $this->getValues($data));
		return $this->_conn->getInsertId();
	}


	/**
	 * update Recibe la informacion de un Contenido  y actualiza la informacion en la base de datos
	 * @param  array Array Array con la informacion con la cual se va a realizar la actualizacion en la base de datos
	 * @param  integer    identificador al cual se le va a realizar la actualizacion
	 * @return void
	 */
	public function update($data, $id)
	{
		$asignaciones = array();
		foreach ($this->_campos as $campo) {
			$asignaciones[] = $campo . ' = ?';
		}
		$query = "UPDATE contenido SET " . implode(', ', $asignaciones) . " WHERE contenido_id = ?";
		$params = $this->getValues($data);
		$params[] = $id;
		$this->_conn->execute($query, $params);
	}

	/**
	 * Hay otro contenido usando esta ancla?
	 *
	 * Dos <section> con el mismo id hacen que el enlace lleve siempre al
	 * primero, y no hay forma de darse cuenta mirando la pantalla: por eso se
	 * comprueba al guardar.
	 *
	 * @param  string  $ancla
	 * @param  integer $excluirId el contenido que se esta guardando
	 * @return boolean
	 */
	public function anclaOcupada($ancla, $excluirId = 0)
	{
		$query = "SELECT contenido_id FROM " . $this->_name
			. " WHERE contenido_ancla = ? AND contenido_id != ? LIMIT 1";
		$res = $this->_conn->execute($query, array($ancla, (int) $excluirId))->fetchAsObject();
		return isset($res[0]);
	}

	/**
	 * Cuantos hijos directos tiene cada uno de estos contenidos.
	 *
	 * Va en una sola consulta porque el listado necesita el dato en cada fila y
	 * no puede pagar una consulta por fila.
	 *
	 * @param  array $ids identificadores de los contenidos listados
	 * @return array contenido_id => cantidad de hijos (solo los que tienen)
	 */
	public function contarHijos($ids)
	{
		$ids = array_values(array_unique(array_filter(array_map('intval', (array) $ids))));
		if (!$ids) {
			return array();
		}
		$placeholders = implode(', ', array_fill(0, count($ids), '?'));
		$query = "SELECT contenido_padre, COUNT(*) AS total FROM " . $this->_name
			. " WHERE contenido_padre IN (" . $placeholders . ") GROUP BY contenido_padre";
		$res = $this->_conn->execute($query, $ids)->fetchAsObject();
		$total = array();
		foreach ($res as $row) {
			$total[$row->contenido_padre] = (int) $row->total;
		}
		return $total;
	}

	/**
	 * Toda la descendencia de un contenido: hijos, nietos y lo que siga.
	 *
	 * Se recorre nivel por nivel en vez de con WITH RECURSIVE (que pide MySQL 8)
	 * y se lleva registro de lo ya visto, para que un ciclo en contenido_padre
	 * —que la tabla no impide— no deje el proceso dando vueltas.
	 *
	 * @param  integer $id contenido raiz, que no viene incluido en el resultado
	 * @return array filas ordenadas de las mas profundas a las mas cercanas a la raiz
	 */
	public function descendientes($id)
	{
		$descendientes = array();
		$vistos = array((int) $id => true);
		$nivel = array((int) $id);
		while ($nivel) {
			$placeholders = implode(', ', array_fill(0, count($nivel), '?'));
			$query = "SELECT * FROM " . $this->_name
				. " WHERE contenido_padre IN (" . $placeholders . ")";
			$res = $this->_conn->execute($query, $nivel)->fetchAsObject();
			$siguiente = array();
			foreach ($res as $row) {
				$hijo = (int) $row->contenido_id;
				if (isset($vistos[$hijo])) {
					continue;
				}
				$vistos[$hijo] = true;
				$descendientes[] = $row;
				$siguiente[] = $hijo;
			}
			$nivel = $siguiente;
		}
		return array_reverse($descendientes);
	}
}
