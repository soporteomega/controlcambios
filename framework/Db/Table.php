<?php

abstract class Db_Table
{
  protected $_conn = null;
  protected $_name = '';
  protected $_id = '';

  /**
   * Cache por tabla de las columnas reales, para validar nombres de campo que
   * llegan desde la request (ver editField).
   */
  protected static $_columnsCache = array();

  function __construct()
  {
    $this->_conn = App::getDbConnection();
    if ($this->_name == '') {
      throw new Exception('Table name not set');
    }
    // El nombre de tabla y de PK no pueden ir como parametro de una sentencia
    // preparada, asi que se validan como identificadores antes de concatenarlos.
    $this->_assertIdentifier($this->_name);
    if ($this->_id != '') {
      $this->_assertIdentifier($this->_id);
    }
  }

  /**
   * Valida que un identificador (tabla o columna) sea solo [A-Za-z0-9_].
   */
  protected function _assertIdentifier($identifier)
  {
    if (!preg_match('/^[A-Za-z0-9_]+$/', (string) $identifier)) {
      throw new Exception('Identificador de base de datos no valido: ' . $identifier);
    }
    return $identifier;
  }

  /**
   * Valida una clausula ORDER BY. No admite parametros preparados, asi que solo
   * se aceptan listas de columnas con ASC/DESC y un LIMIT numerico opcional.
   * Los ORDER BY del sistema son constantes escritas por el desarrollador; si
   * alguna vez llega algo distinto es un error y debe fallar de forma ruidosa.
   */
  protected function _assertOrder($order)
  {
    $order = trim((string) $order);
    if ($order === '') {
      return '';
    }
    $column = '[A-Za-z0-9_]+(\s+(ASC|DESC))?';
    $pattern = '/^' . $column . '(\s*,\s*' . $column . ')*(\s+LIMIT\s+\d+(\s*,\s*\d+)?)?$/i';
    if (!preg_match($pattern, $order)) {
      throw new Exception('Clausula ORDER BY no valida: ' . $order);
    }
    return $order;
  }

  /**
   * Devuelve las columnas reales de la tabla actual.
   */
  protected function _getColumns()
  {
    if (!isset(self::$_columnsCache[$this->_name])) {
      $columns = array();
      $res = $this->_conn->execute('SHOW COLUMNS FROM ' . $this->_name)->fetchAsObject();
      foreach ($res as $row) {
        $columns[] = $row->Field;
      }
      self::$_columnsCache[$this->_name] = $columns;
    }
    return self::$_columnsCache[$this->_name];
  }

  public function getById($id)
  {
    $select = 'SELECT * FROM ' . $this->_name . ' WHERE ' . $this->_id . ' = ?';
    $res = $this->_conn->execute($select, array($id))->fetchAsObject();
    if (isset($res[0])) {
      return $res[0];
    }
    return false;
  }

  public function changeOrder($orden, $id)
  {
    $update = "UPDATE " . $this->_name . " SET orden = ? WHERE " . $this->_id . " = ?";
    $this->_conn->execute($update, array($orden, $id));
  }

  public function deleteRegister($id)
  {
    $update = "DELETE FROM " . $this->_name . " WHERE " . $this->_id . " = ?";
    $this->_conn->execute($update, array($id));
  }

  /**
   * @param string $filters fragmento WHERE, con "?" donde vayan valores variables
   * @param string $order   clausula ORDER BY
   * @param array  $params  valores para los "?" de $filters
   */
  public function getList($filters = '', $order = '', $params = array())
  {
    $filter = '';
    if ($filters != '') {
      $filter = ' WHERE ' . $filters;
    }
    $orders = "";
    $order = $this->_assertOrder($order);
    if ($order != '') {
      $orders = ' ORDER BY ' . $order;
    }
    $select = 'SELECT * FROM ' . $this->_name . ' ' . $filter . ' ' . $orders;
    $res = $this->_conn->execute($select, $params)->fetchAsObject();
    return $res;
  }

  public function getListPages($filters = '', $order = '', $page = 0, $amount = 20, $params = array())
  {
    $filter = '';
    if ($filters != '') {
      $filter = ' WHERE ' . $filters;
    }
    $orders = "";
    $order = $this->_assertOrder($order);
    if ($order != '') {
      $orders = ' ORDER BY ' . $order;
    }
    $select = 'SELECT * FROM ' . $this->_name . ' ' . $filter . ' ' . $orders . ' LIMIT ? , ?';
    $params = array_merge(array_values($params), array((int) $page, (int) $amount));
    $res = $this->_conn->execute($select, $params)->fetchAsObject();
    return $res;
  }

  /**
   * $field es un nombre de columna, no un valor: no puede ir como parametro
   * preparado, asi que se valida contra las columnas reales de la tabla.
   */
  public function editField($id, $field, $value)
  {
    $this->_assertIdentifier($field);
    if (!in_array($field, $this->_getColumns(), true)) {
      throw new Exception('Campo no valido para la tabla ' . $this->_name . ': ' . $field);
    }
    $query = ' UPDATE ' . $this->_name . ' SET ' . $field . ' = ? WHERE ' . $this->_id . ' = ?';
    $this->_conn->execute($query, array($value, $id));
  }

  public function getListCount($filters = "", $order = "", $params = array())
  {
    $filter = '';
    if ($filters != '') {
      $filter = ' WHERE ' . $filters;
    }
    $orders = "";
    $order = $this->_assertOrder($order);
    if ($order != '') {
      $orders = ' ORDER BY ' . $order;
    }
    $select = 'SELECT COUNT(*) AS total FROM ' . $this->_name . ' ' . $filter . ' ' . $orders;
    $res = $this->_conn->execute($select, $params)->fetchAsObject();
    return $res;
  }
}
