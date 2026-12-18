<?php

/**
 * 
 */
class Page_Model_Template_Template
{

	protected $_view;

	function __construct($view)
	{
		$this->_view = $view;
	}


	/**
	 * Arma el arbol de contenidos de una seccion y lo pinta.
	 *
	 * El arbol se cachea, no el HTML: se ahorran las consultas (una por
	 * contenedor, hijo y nieto) pero cualquier cambio en las plantillas se ve
	 * al instante.
	 */
	public function getContentseccion($seccion)
	{
		$cache = Cache::getInstance();
		$key = 'contenido_seccion_' . $seccion;

		$contenidos = $cache->remember($key, function () use ($seccion) {
			return $this->buildContentseccion($seccion);
		});

		$this->_view->contenidos = $contenidos;
		return $this->_view->getRoutPHP("modules/page/Views/template/contenedor.php");
	}

	/**
	 * Consulta jerarquica: contenedores, sus hijos y sus nietos.
	 *
	 * Una consulta por nivel y por rama: contenedores, despues los hijos de cada
	 * contenedor, despues los nietos de cada hijo. Una seccion con diez bloques
	 * puede pasar de treinta consultas.
	 *
	 * Eso lo cubre el cache: getContentseccion() guarda el arbol ya armado y
	 * solo se rehace cuando alguien guarda algo en el administrador. Si el cache
	 * esta apagado (desarrollo, o una instalacion sin la clave en config.php),
	 * las consultas se hacen en cada carga.
	 */
	protected function buildContentseccion($seccion)
	{
		$contenidoModel = new Page_Model_DbTable_Contenido();
		$contenidos = [];

		$rescontenidos = $contenidoModel->getList("contenido_estado='1' AND contenido_seccion = ? AND contenido_padre = '0' ", "orden ASC", array($seccion));
		foreach ($rescontenidos as $key => $contenido) {
			$contenidos[$key] = [];
			$contenidos[$key]['detalle'] = $contenido;
			$contenidos[$key]['hijos'] = [];
			$padre = $contenido->contenido_id;

			$hijos = $contenidoModel->getList("contenido_estado='1' AND contenido_padre = ? ", "orden ASC", array($padre));
			foreach ($hijos as $key2 => $hijo) {
				$padre = $hijo->contenido_id;
				$contenidos[$key]['hijos'][$key2] = [];
				$contenidos[$key]['hijos'][$key2]['detalle'] = $hijo;

				// El contenido_estado antes faltaba en este nivel: los items
				// desactivados de un slider o un carrusel se seguian publicando.
				$nietos = $contenidoModel->getList("contenido_estado='1' AND contenido_padre = ? ", "orden ASC", array($padre));
				if ($nietos) {
					$contenidos[$key]['hijos'][$key2]['hijos'] = $nietos;
				}
			}
		}
		return $contenidos;
	}

	public function bannerPrincipal($seccion)
	{
		$this->_view->seccionbanner = $seccion;
		$this->_view->banners = $this->getBanners($seccion);

		return $this->_view->getRoutPHP("modules/page/Views/template/bannerprincipal.php");
	}

	public function bannerInternas($seccion)
	{
		$this->_view->seccionbanner = $seccion;
		$this->_view->banners = $this->getBanners($seccion);

		return $this->_view->getRoutPHP("modules/page/Views/template/bannerinternas.php");
	}

	/**
	 * Banners activos de una seccion, cacheados igual que el contenido.
	 */
	protected function getBanners($seccion)
	{
		return Cache::getInstance()->remember('banners_seccion_' . $seccion, function () use ($seccion) {
			$publicidadModel = new Page_Model_DbTable_Publicidad();
			return $publicidadModel->getList("publicidad_seccion = ? AND publicidad_estado = '1'", "orden ASC", array($seccion));
		});
	}
}