<?php

/**
 *
 */

class App
{
    protected $_config;
    protected $_route;
    protected $_request;
    protected $_response;
    protected $_session;
    protected $_pagina = false;

    function __construct($path, $env, $config)
    {
        $this->_config = Config_Config::getInstance();
        $this->_session = Session::getInstance();
        $this->_config->init($config[$env]);
        $this->_response = new Http_Response();
        $this->_request = new Http_Requests($_GET, $_POST);
        $this->_route = new Http_Routes();
    }

    public function init()
    {
        if (!$this->_resolverRuta()) {
            $this->_handleNotFound();
            return;
        }

        $controllerName = $this->_route->getModuleClass() . "_" . $this->_route->getController() . "Controller";
        $action = $this->_route->getAction() . 'Action';

        $controller = new $controllerName($this->_response, $this->_request, $this->_route);
        if ($this->_pagina) {
            $controller->setPagina($this->_pagina);
        }
        try {
            $controller->$action();
        } catch (\Throwable $e) {
            Log::getInstance()->exception($e, [
                'modulo' => $this->_route->getModule(),
                'controlador' => $this->_route->getController(),
                'accion' => $this->_route->getAction(),
            ]);

            if ($this->_route->getModule() === 'administracion') {
                $this->_handleAdminError($e);
                return;
            }
            throw $e;
        }
        echo $controller->render();
    }

    /**
     * Deja la ruta apuntando a un controlador que exista.
     *
     * Primero el controlador que nombra la URL; si no hay ninguno, la direccion
     * todavia puede ser una pagina creada desde el administrador. Los
     * controladores escritos a mano tienen prioridad, asi que la tabla de
     * paginas solo se consulta cuando ninguno responde.
     *
     * @return bool false si la URL no corresponde a nada: es un 404.
     */
    protected function _resolverRuta()
    {
        if ($this->_existeControlador()) {
            return true;
        }

        // Las paginas del panel viven bajo /page, igual que los controladores del
        // modulo: /page/about y /page/about/vision. Como los controladores se
        // prueban primero, uno escrito a mano siempre le gana a un registro con
        // su mismo nombre.
        $segmentos = $this->_route->getSegments();
        if (!$segmentos || array_shift($segmentos) !== Http_Routes::DEFAULT_MODULE) {
            return false;
        }

        $this->_pagina = Page_Model_DbTable_Pagina::resolver($segmentos);
        if (!$this->_pagina) {
            return false;
        }
        $this->_route->setRuta('page', 'pagina', 'index');
        return true;
    }

    /**
     * ¿Existen la clase del controlador y la accion? Sin esta comprobacion PHP
     * lanza un Error de "Class not found" y la peticion termina en una pantalla
     * de error 500 en vez de un 404.
     */
    protected function _existeControlador()
    {
        $clase = $this->_route->getModuleClass() . "_" . $this->_route->getController() . "Controller";
        return class_exists($clase) && method_exists($clase, $this->_route->getAction() . 'Action');
    }

    /**
     * Evita que un error de base de datos (p.ej. una columna con nombre reservado
     * en una tabla generada por el generator) tumbe la peticion con la pantalla de
     * error fatal. En su lugar, se guarda el mensaje en sesion y se redirige de
     * vuelta a la pagina desde la que se envio el formulario (manage/index).
     */
    protected function _handleAdminError(\Throwable $e)
    {
        Session::getInstance()->set('admin_flash_error', $e->getMessage());

        $refererPath = '';
        $refererQuery = '';
        if (isset($_SERVER['HTTP_REFERER'])) {
            $refererPath = (string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
            $refererQuery = (string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
        }
        $target = (strpos($refererPath, '/administracion/') === 0)
            ? $refererPath . ($refererQuery !== '' ? '?' . $refererQuery : '')
            : '/' . $this->_route->getModule() . '/' . $this->_route->getController();

        if (!headers_sent()) {
            header('Location: ' . $target);
        }
        exit;
    }
    /**
     * Responde con un 404 real (codigo de estado + plantilla propia) para que
     * buscadores y clientes HTTP distingan una pagina inexistente de un fallo
     * del servidor.
     */
    protected function _handleNotFound()
    {
        if (!headers_sent()) {
            http_response_code(404);
        }

        $template = APP_PATH . 'errors' . DS . '404.php';
        if (file_exists($template)) {
            include $template;
            return;
        }

        echo '<!doctype html><html lang="es"><head><meta charset="utf-8">'
            . '<title>Pagina no encontrada</title></head><body>'
            . '<h1>404 - Pagina no encontrada</h1></body></html>';
    }

    public static function getDbConnection()
    {
        return Db_Connection::getInstance();
    }

    public function run()
    {
        $this->init();
    }
}