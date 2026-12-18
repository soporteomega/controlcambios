<?php

/**
*
*/

class Core_Model_DbTable_User extends Db_Table
{
	protected $_name = 'user';
    protected $_id = 'user_id';

     public function changePassword($id, $password)
    {
        $password = password_hash($password, PASSWORD_DEFAULT);
        $edit = "UPDATE ".$this->_name." SET user_password = ?  WHERE user_id = ?";
        $this->_conn->execute($edit, array($password, $id));
    }

    public function searchUser($id)
    {
        $res = $this->_conn->execute('SELECT * FROM '.$this->_name.' WHERE user_id = ?', array($id))->fetchAsObject();
        return $res;
    }

	public function searchUserByUser($user)
    {
        $res = $this->_conn->execute('SELECT * FROM '.$this->_name.' WHERE user_user = ?', array($user))->fetchAsObject();
        if(isset($res[0])){
            $res = $res[0];
        } else {
            $res = false;
        }
        return $res;
    }

    public function autenticateUser($user,$password){
        $resUser=$this->searchUserByUser($user);
        if (!$resUser) {
            // Se hace el mismo trabajo que con una cuenta real: si no, el
            // tiempo de respuesta delata que usuarios existen.
            password_hash($password, PASSWORD_DEFAULT);
            return false;
        }
        return password_verify($password,$resUser->user_password);
    }

    public function loginUser($user,$password)
    {
        $res = $this->_conn->execute('SELECT * FROM '.$this->_name.' WHERE user_id = ?', array($user))->fetchAsObject();
        return $res[0];
    }

}
