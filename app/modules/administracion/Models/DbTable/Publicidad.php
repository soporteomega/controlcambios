<?php 
/**
* clase que genera la insercion y edicion  de Administrar Banners en la base de datos
*/
class Administracion_Model_DbTable_Publicidad extends Db_Table
{
	/**
	 * [ nombre de la tabla actual]
	 * @var string
	 */
	protected $_name = 'publicidad';

	/**
	 * [ identificador de la tabla actual en la base de datos]
	 * @var string
	 */
	protected $_id = 'publicidad_id';

	/**
	 * insert recibe la informacion de un Banner y la inserta en la base de datos
	 * @param  array Array array con la informacion con la cual se va a realizar la insercion en la base de datos
	 * @return integer      identificador del  registro que se inserto
	 */
	public function insert($data){
		$query = "INSERT INTO publicidad( publicidad_seccion, publicidad_nombre, publicidad_fecha, publicidad_imagen, publicidad_imagenresponsive, publicidad_video, publicidad_color_fondo, publicidad_posicion, publicidad_descripcion, publicidad_estado, publicidad_click, publicidad_enlace, publicidad_tipo_enlace, publicidad_texto_enlace) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$params = array(
			$data['publicidad_seccion'],
			$data['publicidad_nombre'],
			$data['publicidad_fecha'],
			$data['publicidad_imagen'],
			$data['publicidad_imagenresponsive'],
			$data['publicidad_video'],
			$data['publicidad_color_fondo'],
			$data['publicidad_posicion'],
			$data['publicidad_descripcion'],
			$data['publicidad_estado'],
			$data['publicidad_click'],
			$data['publicidad_enlace'],
			$data['publicidad_tipo_enlace'],
			$data['publicidad_texto_enlace'],
		);
		$this->_conn->execute($query, $params);
        return $this->_conn->getInsertId();
	}

	/**
	 * update Recibe la informacion de un Banner  y actualiza la informacion en la base de datos
	 * @param  array Array Array con la informacion con la cual se va a realizar la actualizacion en la base de datos
	 * @param  integer    identificador al cual se le va a realizar la actualizacion
	 * @return void
	 */
	public function update($data,$id){

		$query = "UPDATE publicidad SET  publicidad_seccion = ?, publicidad_nombre = ?, publicidad_fecha = ?, publicidad_imagen = ?, publicidad_imagenresponsive = ?, publicidad_video = ?, publicidad_color_fondo = ?, publicidad_posicion = ?, publicidad_descripcion = ?, publicidad_estado = ?, publicidad_click = ?, publicidad_enlace = ?, publicidad_tipo_enlace = ?, publicidad_texto_enlace = ? WHERE publicidad_id = ?";
		$params = array(
			$data['publicidad_seccion'],
			$data['publicidad_nombre'],
			$data['publicidad_fecha'],
			$data['publicidad_imagen'],
			$data['publicidad_imagenresponsive'],
			$data['publicidad_video'],
			$data['publicidad_color_fondo'],
			$data['publicidad_posicion'],
			$data['publicidad_descripcion'],
			$data['publicidad_estado'],
			$data['publicidad_click'],
			$data['publicidad_enlace'],
			$data['publicidad_tipo_enlace'],
			$data['publicidad_texto_enlace'],
			$id,
		);
		$this->_conn->execute($query, $params);
	}
}
