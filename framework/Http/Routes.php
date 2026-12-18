<?php

/**
 *
 */
class Http_Routes
{
	const DEFAULT_MODULE = 'page';
	const DEFAULT_CONTROLLER = 'index';
	const DEFAULT_ACTION = 'index';

	protected $_module;
	protected $_controller;
	protected $_action;
	protected $_controllername;
	protected $_routs = array();
	protected $_segments = array();

	function __construct()
	{
		$requestPath = explode('?', $_SERVER['REQUEST_URI'])[0];
		$routes = explode('/', $requestPath);
		$this->_segments = array_values(array_filter(array_slice($routes, 1), 'strlen'));

		if (isset($routes[1]) && $routes[1] !== '') {
			$this->_module = $routes[1];
		} else {
			$this->_module = self::DEFAULT_MODULE;
		}

		if (isset($routes[2]) && $routes[2] !== '') {
			$this->_controller = $routes[2];
		} else {
			$this->_controller = self::DEFAULT_CONTROLLER;
		}

		if (isset($routes[3]) && $routes[3] !== '') {
			$this->_action = $routes[3];
		} else {
			$this->_action = self::DEFAULT_ACTION;
		}

		if (count($routes) >= 5) {
			for ($r = 4; $r < count($routes); $r++) {
				if (isset($routes[$r]) && $routes[$r] !== '') {
					array_push($this->_routs, $routes[$r]);
				}
			}
		}
	}

	public function getModule()
	{
		return strtolower($this->_module);
	}

	public function getModuleClass()
	{
		return ucfirst(strtolower($this->_module));
	}

	public function getController()
	{
		return strtolower($this->_controller);
	}
	public function getControllerClass()
	{
		return ucfirst(strtolower($this->_controller));
	}
	public function getAction()
	{
		return strtolower($this->_action);
	}
	public function getRoutes()
	{
		return $this->_routs;
	}

	/**
	 * Segmentos de la URL tal cual, para buscar la ruta en la tabla de paginas.
	 * Una pagina administrable vive en /about, no en /page/about: ese prefijo es
	 * de los controladores.
	 */
	public function getSegments()
	{
		return $this->_segments;
	}

	public function setRuta($module, $controller, $action)
	{
		$this->_module = $module;
		$this->_controller = $controller;
		$this->_action = $action;
	}
}