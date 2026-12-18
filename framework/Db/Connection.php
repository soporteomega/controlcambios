<?php

final class Db_Connection
{
    protected $_conn = null;
    protected $_host = null;
    protected $_user = null;
    protected $_dbname = null;
    protected $_password = null;
    protected $_port = null;
    protected $_insertId = 0;
    protected $_affectedRows = 0;

    protected $_nivel = 0;
    protected $_abortada = false;

    private static $_instance = null;

    private function __construct()
    {
        $this->_host = Config_Config::getInstance()->getValue('db/host');
        $this->_dbname = Config_Config::getInstance()->getValue('db/name');
        $this->_user = Config_Config::getInstance()->getValue('db/user');
        $this->_password = Config_Config::getInstance()->getValue('db/password');
        $this->_port = Config_Config::getInstance()->getValue('db/port');
    }

    public function getConnection()
    {
        if (null == $this->_conn) {
            $this->_conn = new mysqli($this->_host, $this->_user, $this->_password, $this->_dbname, $this->_port);
            if ($this->_conn->connect_error) {
                throw new Exception('Could not connect to database');
            }
            // El charset debe fijarse aca y no con "SET NAMES": mysqli_real_escape_string
            // y el driver necesitan conocerlo para escapar correctamente.
            $this->_conn->set_charset('utf8mb4');
        }

        return $this->_conn;
    }

    public function query($query)
    {

        return new Db_Result($this->getConnection()->query($query));
    }

    /**
     * Ejecuta una consulta con sentencias preparadas. Es la unica forma correcta
     * de meter datos variables en una consulta: los valores viajan separados del
     * SQL, asi que nunca pueden cambiar la estructura de la consulta.
     *
     * @param  string $sql    SQL con placeholders "?"
     * @param  array  $params valores a enlazar, en el mismo orden que los "?"
     * @return Db_Result
     */
    public function execute($sql, array $params = array())
    {
        $conn = $this->getConnection();
        $stmt = $conn->prepare($sql);
        if ($stmt === false) {
            throw new Exception('Error al preparar la consulta: ' . $conn->error);
        }

        $params = array_values($params);
        if (!empty($params)) {
            $types = '';
            foreach ($params as $param) {
                if (is_int($param) || is_bool($param)) {
                    $types .= 'i';
                } elseif (is_float($param)) {
                    $types .= 'd';
                } else {
                    $types .= 's';
                }
            }
            $stmt->bind_param($types, ...$params);
        }

        $stmt->execute();

        $this->_insertId = $conn->insert_id;
        $this->_affectedRows = $stmt->affected_rows;

        $rows = null;
        $result = $stmt->get_result();
        if ($result instanceof mysqli_result) {
            // Se materializan las filas antes de cerrar el statement, porque al
            // cerrarlo el result set deja de ser valido.
            $rows = $result->fetch_all(MYSQLI_ASSOC);
            $result->free();
        }
        $stmt->close();

        return new Db_Result($rows);
    }

    /**
     * Id autoincremental generado por el ultimo execute() de tipo INSERT.
     */
    public function getInsertId()
    {
        return $this->_insertId;
    }

    /**
     * Filas afectadas por el ultimo execute().
     */
    public function getAffectedRows()
    {
        return $this->_affectedRows;
    }

    /**
     * Ejecuta un trabajo completo o no ejecuta nada: si $trabajo lanza cualquier
     * error, se deshace todo lo que haya escrito y el error sigue su curso.
     *
     * Se puede anidar. La transaccion real es la exterior, asi que un metodo que
     * ya usa transaccion() puede llamarse desde otro que tambien la usa. Si el de
     * adentro falla, se deshace todo aunque el de afuera atrape el error.
     *
     * Solo protege tablas InnoDB. La tabla `log` es MyISAM: no se deshace.
     *
     * @param  callable $trabajo
     * @return mixed lo que devuelva $trabajo
     */
    public function transaccion(callable $trabajo)
    {
        $conn = $this->getConnection();
        if ($this->_nivel === 0) {
            $conn->begin_transaction();
            $this->_abortada = false;
        }
        $this->_nivel++;

        try {
            $resultado = $trabajo($this);
        } catch (\Throwable $e) {
            $this->_nivel--;
            $this->_abortada = true;
            if ($this->_nivel === 0) {
                $conn->rollback();
            }
            throw $e;
        }

        $this->_nivel--;
        if ($this->_nivel === 0) {
            if ($this->_abortada) {
                $conn->rollback();
                throw new Exception('La transaccion se deshizo porque una operacion interna fallo');
            }
            $conn->commit();
        }
        return $resultado;
    }

    public static function getInstance()
    {
        if (null == self::$_instance) {
            self::$_instance = new Db_Connection();
        }
        return self::$_instance;
    }
}