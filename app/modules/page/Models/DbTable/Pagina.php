<?php

/**
 * Paginas creadas desde el administrador.
 *
 * Viven en /page/about, y en /page/about/vision si cuelgan de otra: dos niveles,
 * la misma profundidad que permite el ruteo por convencion. Las paginas
 * programadas a mano estan en el mismo /page/... con su propio controlador, y
 * como los controladores se prueban primero, siempre le ganan a un registro con
 * su mismo nombre.
 */
class Page_Model_DbTable_Pagina extends Db_Table
{
	/** El home: lo sirve indexController, pero su registro nombra la seccion 1. */
	const HOME_ID = 1;

	/**
	 * Secciones de paginas programadas a mano, que no tienen fila en `paginas`.
	 *
	 * Los ids 1 a 9 estan reservados para ellas (ver CLAUDE.md). Sumar una aca es
	 * lo que le permite a sus contenedores salir en el menu como ancla; sin eso
	 * el menu no sabria a que direccion apuntar y los saltea.
	 *
	 * Hoy hay una: la seccion 3 la pinta Page_serviciosController, que llama a
	 * getContentseccion(3) igual que Page_paginaController. La 2 (Contactenos) no
	 * esta porque su controlador solo carga el banner, no contenidos: no hay
	 * ningun <section> ahi al que saltar. El home tiene fila propia (id 1).
	 */
	const SECCIONES_FIJAS = array(3 => '/page/servicios');

	protected $_name = 'paginas';
	protected $_id = 'pagina_id';

	/**
	 * Busca la pagina que corresponde a los segmentos de la URL.
	 *
	 * @param  array $segmentos p.ej. array('about', 'vision')
	 * @return object|false
	 */
	public static function resolver(array $segmentos)
	{
		if (count($segmentos) < 1 || count($segmentos) > 2) {
			return false;
		}

		$model = new self();
		$pagina = $model->porSlug($segmentos[0], 0);
		if (!$pagina || count($segmentos) == 1) {
			return $pagina;
		}

		return $model->porSlug($segmentos[1], $pagina->pagina_id);
	}

	public function porSlug($slug, $padre)
	{
		$lista = $this->getList(
			"pagina_slug = ? AND pagina_padre = ? AND pagina_estado = 1",
			"",
			array($slug, $padre)
		);
		return isset($lista[0]) ? $lista[0] : false;
	}

	/**
	 * Paginas marcadas para el menu, con sus hijas y su URL ya armada.
	 */
	public function menu()
	{
		return Cache::getInstance()->remember('menu_paginas', function () {
			$raices = $this->getList("pagina_padre = 0 AND pagina_estado = 1 AND pagina_menu = 1", "orden ASC");
			foreach ($raices as $raiz) {
				$raiz->url = self::url($raiz->pagina_slug);
				$raiz->hijos = $this->getList(
					"pagina_padre = ? AND pagina_estado = 1 AND pagina_menu = 1",
					"orden ASC",
					array($raiz->pagina_id)
				);
				foreach ($raiz->hijos as $hijo) {
					$hijo->url = self::url($hijo->pagina_slug, $raiz->pagina_slug);
				}
			}
			return $raices;
		});
	}

	/**
	 * A que direccion apunta cada seccion: seccion_id => URL base.
	 *
	 * El numero de seccion es el pagina_id (ver CLAUDE.md), asi que casi todo
	 * sale de esta misma tabla. Las excepciones son las paginas programadas a
	 * mano, que no tienen fila: van en SECCIONES_FIJAS, con el mismo numero que
	 * usa su controlador al llamar a getContentseccion(). Es el mismo trabajo
	 * manual que ya piden los selects del administrador.
	 *
	 * Lo usa el menu de anclas para saber donde vive cada seccion; una seccion
	 * que no este aca no puede convertirse en una opcion del menu.
	 */
	public static function urlPorSeccion()
	{
		$model = new self();
		$urls = self::SECCIONES_FIJAS;

		// Una sola consulta y el arbol se arma en memoria: son pocas filas y
		// esto corre una vez por armado del menu, que ademas va al cache.
		$paginas = $model->getList("pagina_estado = 1", "orden ASC");
		$slugs = array();
		foreach ($paginas as $pagina) {
			$slugs[(int) $pagina->pagina_id] = $pagina;
		}

		foreach ($paginas as $pagina) {
			$id = (int) $pagina->pagina_id;
			if ($id === self::HOME_ID) {
				// El home lo sirve indexController y vive en la raiz, no en
				// /page/<su slug>.
				$urls[$id] = '/';
				continue;
			}
			$padre = (int) $pagina->pagina_padre;
			$slugPadre = ($padre && isset($slugs[$padre])) ? $slugs[$padre]->pagina_slug : '';
			$urls[$id] = self::url($pagina->pagina_slug, $slugPadre);
		}

		return $urls;
	}

	public static function url($slug, $slugPadre = '')
	{
		if ($slug === '') {
			return '/';
		}
		return $slugPadre !== '' ? '/page/' . $slugPadre . '/' . $slug : '/page/' . $slug;
	}
}
