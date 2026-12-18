<?php

/**
*
*/

class Generator_Model_DbTable_Tables extends Db_Table
{
	protected $_name = 'user';
    protected $_id = 'user_id';

    public function getTables()
    {
        $res = $this->_conn->query('SHOW FULL TABLES')->fetchAsObject();
        return $res;
    }

    public function getCampos($table){
      if($table){
        // El nombre de tabla no puede ir como parametro preparado: se valida
        // como identificador antes de concatenarlo.
        $this->_assertIdentifier($table);
        $res = $this->_conn->execute('SHOW FULL COLUMNS FROM ' . $table)->fetchAsObject();
        return $res;
      }
    }


}