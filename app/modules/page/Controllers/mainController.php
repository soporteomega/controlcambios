<?php

/**
 *
 */

class Page_mainController extends Controllers_Abstract
{

	public $template;

	public $editarpage = 0;

	public function init()
	{
		$this->setLayout('page_page');
		$this->template = new Page_Model_Template_Template($this->_view);

		/*
		  Estas consultas se hacian en cada carga de cada pagina del sitio: los
		  datos generales, el pop-up, los botones flotantes, los botones de la
		  seccion 3 y los enlaces del footer. Son datos que solo cambian cuando
		  alguien guarda en el administrador, asi que van al cache.
		  No hay que invalidarlo a mano: Administracion_mainController vacia el
		  cache entero despues de cualquier accion que escriba.
		  Lo unico que queda fuera es usuario(), que depende de la sesion.
		*/
		$cache = Cache::getInstance();
		$publicidadModel = new Page_Model_DbTable_Publicidad();

		$informacion = $cache->remember('page_informacion', function () {
			$infopageModel = new Page_Model_DbTable_Informacion();
			return $infopageModel->getById(1);
		});
		$this->_view->infopage = $informacion;

		$popUps = $cache->remember('page_popup', function () use ($publicidadModel) {
			return $publicidadModel->getList("publicidad_seccion='101' AND publicidad_estado='1'", "orden ASC");
		});
		$this->_view->popUp = isset($popUps[0]) ? $popUps[0] : null;

		// El nombre debe coincidir con el que espera Views/partials/adicionales.php.
		$this->_view->botonesFlotantes = $cache->remember('page_botones_flotantes', function () use ($publicidadModel) {
			return $publicidadModel->getList("publicidad_seccion='100' AND publicidad_estado='1'", "orden ASC");
		});

		$this->_view->botones = $cache->remember('page_botones', function () use ($publicidadModel) {
			return $publicidadModel->getList("publicidad_seccion='3' AND publicidad_estado='1'", "orden ASC");
		});

		$this->usuario();

		// Navegacion htmx: solo se reemplaza el <main>, asi que el head, el
		// header, el footer y los botones flotantes siguen montados en el DOM
		// del visitante. Armarlos de nuevo seria renderizar tres parciales y
		// consultar la tabla de enlaces para tirar el resultado a la basura.
		if ($this->_esPeticionParcial()) {
			return;
		}

		$this->getLayout()->setData("meta_description", "$informacion->info_pagina_descripcion");
		$this->getLayout()->setData("meta_keywords", "$informacion->info_pagina_tags");
		$this->getLayout()->setData("scripts", "$informacion->info_pagina_scripts");
		// El layout necesita el favicon. Antes lo consultaba el mismo, con lo cual
		// info_pagina se pedia dos veces por pagina: aca y en el layout.
		$this->getLayout()->setData("infopage", $informacion);

		// Las paginas del panel, las secciones marcadas como ancla, o las dos:
		// lo decide MENU_MODO en app/bootstrap.php. Todas llegan con la misma
		// forma (url, pagina_titulo, hijos, ancla), asi que el header no sabe de
		// donde vino cada opcion.
		$this->_view->menu = Page_Model_Menu::opciones();
		$header = $this->_view->getRoutPHP('modules/page/Views/partials/header.php');
		$this->getLayout()->setData("header", $header);
		$this->_view->enlaces = $cache->remember('page_enlaces', function () {
			$enlaceModel = new Page_Model_DbTable_Enlace();
			return $enlaceModel->getList("", "orden ASC");
		});
		$footer = $this->_view->getRoutPHP('modules/page/Views/partials/footer.php');
		$this->getLayout()->setData("footer", $footer);
		$adicionales = $this->_view->getRoutPHP('modules/page/Views/partials/adicionales.php');
		$this->getLayout()->setData("adicionales", $adicionales);
	}


	public function usuario()
	{
		$userModel = new Core_Model_DbTable_User();
		$user = $userModel->getById(Session::getInstance()->get("kt_login_id"));
		if ($user->user_id == 1) {
			$this->editarpage = 1;
		}
	}

}