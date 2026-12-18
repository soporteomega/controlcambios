<?php

class Db_Result
{
    protected $_res;
    protected $_rows = null;

    /**
     * Acepta tanto un mysqli_result (camino viejo, query()) como un array de
     * filas ya leidas (camino nuevo, execute() con sentencias preparadas).
     */
    function __construct($res)
    {
        if (is_array($res)) {
            $this->_rows = $res;
        } else {
            $this->_res = $res;
        }
    }

    public function fetchAsObject()
    {
        $return = array();
        if ($this->_rows !== null) {
            foreach ($this->_rows as $row) {
                $return[] = (object) $row;
            }
            return $return;
        }
        if($this->_res){
            while ($obj = $this->_res->fetch_object()) {
                $return[] = $obj;
            }
        }
        return $return;
    }

    public function fetchAsArray()
    {
        $return = array();
        if ($this->_rows !== null) {
            return $this->_rows;
        }
        if ($this->_res) {
            while ($obj = $this->_res->fetch_array()) {
                $return[] = $obj;
            }
        }
        return $return;
    }
}
