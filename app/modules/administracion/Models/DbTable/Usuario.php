<?php 
/**
* clase que genera la insercion y edicion  de Usuarios en la base de datos
*/
class Administracion_Model_DbTable_Usuario extends Db_Table
{
	/**
	 * [ nombre de la tabla actual]
	 * @var string
	 */
	protected $_name = 'user';

	/**
	 * [ identificador de la tabla actual en la base de datos]
	 * @var string
	 */
	protected $_id = 'user_id';

	/**
	 * insert recibe la informacion de un Usuario y la inserta en la base de datos
	 * @param  array Array array con la informacion con la cual se va a realizar la insercion en la base de datos
	 * @return integer      identificador del  registro que se inserto
	 */
	public function insert($data){
		$query = "INSERT INTO user(user_state, user_date, user_names, user_cedula, user_email, user_telefono, user_level, user_user, user_password, user_delete, user_current_user, user_empresa) VALUES ( ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
		$params = array(
			$data['user_state'],
			$data['user_date'],
			$data['user_names'],
			$data['user_cedula'],
			$data['user_email'],
			$data['user_telefono'],
			$data['user_level'],
			$data['user_user'],
			password_hash($data['user_password'], PASSWORD_DEFAULT),
			$data['user_delete'],
			$data['user_current_user'],
			$data['user_empresa'],
		);
		$this->_conn->execute($query, $params);
		return $this->_conn->getInsertId();
	}

	/**
	 * update Recibe la informacion de un Usuario  y actualiza la informacion en la base de datos
	 * @param  array Array Array con la informacion con la cual se va a realizar la actualizacion en la base de datos
	 * @param  integer    identificador al cual se le va a realizar la actualizacion
	 * @return void
	 */
	public function update($data,$id){

		$params = array(
			$data['user_state'],
			$data['user_names'],
			$data['user_cedula'],
			$data['user_email'],
			$data['user_telefono'],
			$data['user_level'],
			$data['user_user'],
			$data['user_delete'],
			$data['user_current_user'],
			$data['user_empresa'],
		);
		$changepasword = '';
        if($data['user_password']!=''){
            $changepasword = " , user_password = ?";
            $params[] = password_hash($data['user_password'], PASSWORD_DEFAULT);
        }
		$params[] = $id;
		$query = "UPDATE user SET  user_state = ?, user_names = ?, user_cedula = ?, user_email = ?, user_telefono = ?, user_level = ?, user_user = ?, user_delete = ?, user_current_user = ?, user_empresa = ? $changepasword WHERE user_id = ?";
		$this->_conn->execute($query, $params);
	}
}