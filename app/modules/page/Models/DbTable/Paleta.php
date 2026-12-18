<?php

/**
 * Lectura de la paleta para el sitio publico.
 *
 * La tabla solo guarda lo que el editor cambio, asi que leerla nunca alcanza:
 * lo que se usa siempre es la mezcla contra los valores por defecto del
 * registro (Page_Model_Paleta_Registry). De eso se encarga valores().
 *
 * Los dos modos (claro y oscuro) viven en la misma tabla: la clave de una fila
 * dice a que modo pertenece (ver Registry::claveGuardada), asi que agregar el
 * modo oscuro no necesito ni una columna nueva.
 *
 * Se cachea porque esto se consulta una vez por peticion, en el <head> del
 * layout, incluso en las paginas que no tocan la base de datos para nada mas.
 * El cache se vacia solo: el administrador llama a Cache::flush() al final de
 * cualquier accion que escriba (ver Administracion_mainController).
 */
class Page_Model_DbTable_Paleta extends Db_Table
{
    protected $_name = 'paleta';
    protected $_id = 'paleta_clave';

    /**
     * modo => (clave => color), con los defaults ya aplicados.
     */
    public function valores()
    {
        return Cache::getInstance()->remember(Page_Model_Paleta_Registry::CACHE_KEY, function () {
            $porModo = Page_Model_Paleta_Registry::defectosPorModo();

            // Un sitio al que todavia no le corrieron sql/paleta.sql no tiene
            // por que caerse: sin tabla, la paleta es la de fabrica.
            try {
                $filas = $this->getList();
            } catch (\Throwable $e) {
                return $porModo;
            }

            foreach ($filas as $fila) {
                // Una clave que ya no exista en el registro (un color que se
                // saco del sitio) queda en la tabla sin molestar a nadie.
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
        });
    }

    /**
     * Los bloques de variables listos para el <head>: el :root del modo claro y
     * los dos que lo pisan en oscuro.
     */
    public function css()
    {
        return Page_Model_Paleta_Registry::css($this->valores());
    }
}
