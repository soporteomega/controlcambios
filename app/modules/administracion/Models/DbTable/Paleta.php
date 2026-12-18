<?php

/**
 * Escritura de la paleta de colores desde el administrador.
 *
 * No hay insert/update por registro como en el resto de los administradores:
 * el formulario manda los dos modos completos y esto los guarda de una vez.
 */
class Administracion_Model_DbTable_Paleta extends Db_Table
{
    protected $_name = 'paleta';
    protected $_id = 'paleta_clave';

    /**
     * Guarda los colores recibidos del formulario, los dos modos.
     *
     * Solo se escriben las claves que existen en el registro y cuyo valor es un
     * hexadecimal valido. Un color que llega vacio o que quedo igual al valor
     * por defecto de su modo se borra en vez de guardarse: asi la tabla siempre
     * contiene unicamente lo que de verdad se aparta del diseño original, y
     * cambiar un default en el registro alcanza para repintar los sitios que
     * nunca lo tocaron.
     *
     * @param array $porModo modo => (clave => color)
     */
    public function guardar(array $porModo)
    {
        foreach (Page_Model_Paleta_Registry::defectosPorModo() as $modo => $defectos) {
            $valores = isset($porModo[$modo]) ? $porModo[$modo] : array();

            foreach ($defectos as $clave => $defecto) {
                $valor = isset($valores[$clave]) ? trim((string) $valores[$clave]) : '';
                $claveGuardada = Page_Model_Paleta_Registry::claveGuardada($clave, $modo);

                $esDefault = strcasecmp($valor, $defecto) === 0;
                if ($valor === '' || $esDefault || !Page_Model_Paleta_Registry::esValido($valor)) {
                    $this->deleteRegister($claveGuardada);
                    continue;
                }

                $this->_conn->execute(
                    'INSERT INTO paleta (paleta_clave, paleta_valor) VALUES (?, ?)
                     ON DUPLICATE KEY UPDATE paleta_valor = VALUES(paleta_valor)',
                    array($claveGuardada, strtolower($valor))
                );
            }
        }
    }

    /**
     * Deja el sitio con los colores de fabrica, los dos modos.
     */
    public function restaurar()
    {
        $this->_conn->execute('DELETE FROM paleta');
    }

    /**
     * modo => (clave => color), con los defaults aplicados. Sin cache: el
     * administrador tiene que ver lo que hay guardado, no lo que se sirvio hace
     * un rato.
     */
    public function valores()
    {
        $porModo = Page_Model_Paleta_Registry::defectosPorModo();

        foreach ($this->getList() as $fila) {
            $ubicacion = Page_Model_Paleta_Registry::desdeClaveGuardada($fila->paleta_clave);
            if (!$ubicacion) {
                continue;
            }
            list($clave, $modo) = $ubicacion;

            if (Page_Model_Paleta_Registry::esValido($fila->paleta_valor)) {
                $porModo[$modo][$clave] = $fila->paleta_valor;
            }
        }

        return $porModo;
    }
}
