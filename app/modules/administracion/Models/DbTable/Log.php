<?php 
/**
* clase que genera la insercion y edicion  de logs en la base de datos
*/
class Administracion_Model_DbTable_Log extends Db_Table
{
	/**
	 * [ nombre de la tabla actual]
	 * @var string
	 */
	protected $_name = 'log';

	/**
	 * [ identificador de la tabla actual en la base de datos]
	 * @var string
	 */
	protected $_id = 'log_id';

	/**
	 * insert recibe la informacion de un log y la inserta en la base de datos
	 * @param  array Array array con la informacion con la cual se va a realizar la insercion en la base de datos
	 * @return integer      identificador del  registro que se inserto
	 */
	public function insert($data){
		$log_usuario = isset($data['log_usuario']) ? $data['log_usuario'] : '';
		$log_tipo = isset($data['log_tipo']) ? $data['log_tipo'] : '';
		$log_log = isset($data['log_log']) ? $data['log_log'] : '';
		$log_fecha = date("Y-m-d H:i:s");
		if(isset($_SESSION['kt_login_user']) && $_SESSION['kt_login_user']!=""){
			$log_usuario = $_SESSION['kt_login_user'];
		}
		// log_log suele traer un print_r de una fila que ya venia de la base
		// (texto crudo, sin escapar): va como parametro, nunca concatenado.
		$query = "INSERT INTO log( log_usuario, log_tipo, log_fecha, log_log) VALUES ( ?, ?, ?, ?)";
		$this->_conn->execute($query, array($log_usuario, $log_tipo, $log_fecha, $log_log));
		return $this->_conn->getInsertId();
	}

	/**
	 * update Recibe la informacion de un log  y actualiza la informacion en la base de datos
	 * @param  array Array Array con la informacion con la cual se va a realizar la actualizacion en la base de datos
	 * @param  integer    identificador al cual se le va a realizar la actualizacion
	 * @return void
	 */
	public function update($data,$id){
		$query = "UPDATE log SET  log_usuario = ?, log_tipo = ?, log_fecha = ?, log_log = ? WHERE log_id = ?";
		$params = array($data['log_usuario'], $data['log_tipo'], $data['log_fecha'], $data['log_log'], $id);
		$this->_conn->execute($query, $params);
	}

    public function getTipos($filters = '',$order = '', $params = array())
    {
        $filter = '';
        if($filters != ''){
            $filter = ' WHERE '.$filters;
        }
        $orders ="";
        $order = $this->_assertOrder($order);
        if($order != ''){
            $orders = ' ORDER BY '.$order;
        }
        $select = 'SELECT log_tipo FROM '.$this->_name.' '.$filter.' GROUP BY log_tipo '.$orders;
        $res = $this->_conn->execute($select, $params)->fetchAsObject();
        return $res;
    }

}