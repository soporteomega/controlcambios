<?php 
/**
* clase que genera la insercion y edicion  de infopage en la base de datos
*/
class Administracion_Model_DbTable_Informacion extends Db_Table
{
	/**
	 * [ nombre de la tabla actual]
	 * @var string
	 */
	protected $_name = 'info_pagina';

	/**
	 * [ identificador de la tabla actual en la base de datos]
	 * @var string
	 */
	protected $_id = 'info_pagina_id';

	/**
	 * Columnas que se escriben desde el formulario, en el orden en que viajan
	 * a la consulta preparada.
	 */
	private $_campos = array(
		'info_pagina_facebook',
		'info_pagina_instagram',
		'info_pagina_x',
		'info_pagina_pinterest',
		'info_pagina_youtube',
		'info_pagina_tiktok',
		'info_pagina_linkedin',
		'info_pagina_telefono',
		'info_pagina_whatsapp',
		'info_pagina_correos_contacto',
		'info_pagina_direccion_contacto',
		'info_pagina_informacion_contacto',
		'info_pagina_informacion_contacto_footer',
		'info_pagina_descripcion',
		'info_pagina_tags',
		'info_pagina_robot',
		'info_pagina_sitemap',
		'info_pagina_scripts',
		'info_pagina_host',
		'info_pagina_port',
		'info_pagina_username',
		'info_pagina_password',
		'info_pagina_correo_remitente',
		'info_pagina_nombre_remitente',
		'info_pagina_correo_oculto',
		'info_pagina_titulo_legal',
		'info_pagina_descripcion_legal',
		'info_pagina_favicon',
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

	/**
	 * insert recibe la informacion de un infopage y la inserta en la base de datos
	 * @param  array Array array con la informacion con la cual se va a realizar la insercion en la base de datos
	 * @return integer      identificador del  registro que se inserto
	 */
	public function insert($data){
		$columnas = implode(', ', $this->_campos);
		$placeholders = implode(', ', array_fill(0, count($this->_campos), '?'));
		$query = "INSERT INTO info_pagina( " . $columnas . ") VALUES (" . $placeholders . ")";
		$this->_conn->execute($query, $this->getValues($data));
		return $this->_conn->getInsertId();
	}

	/**
	 * update Recibe la informacion de un infopage  y actualiza la informacion en la base de datos
	 * @param  array Array Array con la informacion con la cual se va a realizar la actualizacion en la base de datos
	 * @param  integer    identificador al cual se le va a realizar la actualizacion
	 * @return void
	 */
	public function update($data,$id){
		$asignaciones = array();
		foreach ($this->_campos as $campo) {
			$asignaciones[] = $campo . ' = ?';
		}
		$query = "UPDATE info_pagina SET " . implode(', ', $asignaciones) . " WHERE info_pagina_id = ?";
		$params = $this->getValues($data);
		$params[] = $id;
		$this->_conn->execute($query, $params);
	}
}
