<?php

/**
 *
 */
class Administracion_panelController extends Administracion_mainController
{
	public $botonpanel = 1;

	/**
	 * Este controlador era el unico del panel que no declaraba su seccion y se
	 * quedaba con la cadena vacia de Administracion_mainController. Como
	 * _isValidCsrf() rechaza una seccion vacia, ni eliminar un enlace ni
	 * reordenarlos validaban nunca: fallaban en silencio y volvian al listado.
	 */
	protected $_csrf_section = "administracion_enlace";
	public function init()
	{
		$this->mainModel = new Administracion_Model_DbTable_Enlace();
		$this->namefilter = "parametersfilterenlace";
		$this->route = "/administracion/panel";
		$this->namepages = "pages_enlace";
		$this->namepageactual = "page_actual_enlace";
		$this->_view->route = $this->route;
		if (Session::getInstance()->get($this->namepages)) {
			$this->pages = Session::getInstance()->get($this->namepages);
		} else {
			$this->pages = 20;
		}
		parent::init();
	}
	public function indexAction()
	{
		$this->getLayout()->setTitle("Panel Administrativo");
		$infoModel = new Administracion_Model_DbTable_Informacion();
		$this->_view->info = $infoModel->getList("", "")[0];
		$logModel = new Administracion_Model_DbTable_Log();
		$this->_view->log = $logModel->getList(" log_tipo = ? ", " log_fecha DESC LIMIT 10 ", array('LOGIN'));
		$this->filters();
		$this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];
		$filters = (object) Session::getInstance()->get($this->namefilter);
		$this->_view->filters = $filters;
		list($filters, $filterParams) = $this->getFilter();
		$order = "orden ASC";
		$list = $this->mainModel->getList($filters, $order, $filterParams);
		$amount = $this->pages;
		$page = $this->_getSanitizedParam("page");
		if (!$page && Session::getInstance()->get($this->namepageactual)) {
			$page = Session::getInstance()->get($this->namepageactual);
			$start = ($page - 1) * $amount;
		} else if (!$page) {
			$start = 0;
			$page = 1;
			Session::getInstance()->set($this->namepageactual, $page);
		} else {
			Session::getInstance()->set($this->namepageactual, $page);
			$start = ($page - 1) * $amount;
		}
		$this->_view->register_number = count($list);
		$this->_view->pages = $this->pages;
		$this->_view->totalpages = ceil(count($list) / $amount);
		$this->_view->page = $page;
		$this->_view->lists = $this->mainModel->getListPages($filters, $order, $start, $amount, $filterParams);
		$this->_view->csrf_section = $this->_csrf_section;
	}
	public function manageAction()
	{
		$this->_view->route = $this->route;
		$this->_csrf_section = "manage_enlace";
		$this->_csrf->generateCode($this->_csrf_section);
		$this->_view->csrf_section = $this->_csrf_section;
		$this->_view->csrf = Session::getInstance()->get('csrf')[$this->_csrf_section];
		$id = $this->_getDecryptedIdParam("id");
		if ($id > 0) {
			$content = $this->mainModel->getById($id);
			if ($content->enlaces_id) {
				$this->_view->content = $content;
				$this->_view->routeform = $this->route . "/update";
				$title = "Actualizar Enlace";
				$this->getLayout()->setTitle($title);
				$this->_view->titlesection = $title;
			} else {
				$this->_view->routeform = $this->route . "/insert";
				$title = "Crear Enlace";
				$this->getLayout()->setTitle($title);
				$this->_view->titlesection = $title;
			}
		} else {
			$this->_view->routeform = $this->route . "/insert";
			$title = "Crear Enlace";
			$this->getLayout()->setTitle($title);
			$this->_view->titlesection = $title;
		}
	}
	public function insertAction()
	{
		$this->setLayout('blanco');
		$csrf = $this->_getSanitizedParam("csrf");
		if ($this->_isValidCsrf()) {
			$data = $this->getData();
			$id = $this->mainModel->insert($data);
			$this->mainModel->changeOrder($id, $id);
			$data['enlaces_id'] = $id;
			$data['log_log'] = print_r($data, true);
			$data['log_tipo'] = 'CREAR ENLACE';
			$logModel = new Administracion_Model_DbTable_Log();
			$logModel->insert($data);
		}
		header('Location: ' . $this->route . '' . '');
	}
	public function updateAction()
	{
		$this->setLayout('blanco');
		$csrf = $this->_getSanitizedParam("csrf");
		if ($this->_isValidCsrf()) {
			$id = $this->_getDecryptedIdParam("id");
			$content = $this->mainModel->getById($id);
			if ($content->enlaces_id) {
				$data = $this->getData();
				$this->mainModel->update($data, $id);
			}
			$data['enlaces_id'] = $id;
			$data['log_log'] = print_r($data, true);
			$data['log_tipo'] = 'EDITAR ENLACE';
			$logModel = new Administracion_Model_DbTable_Log();
			$logModel->insert($data);
		}
		header('Location: ' . $this->route . '' . '');
	}
	public function deleteAction()
	{
		$this->setLayout('blanco');
		$csrf = $this->_getSanitizedParam("csrf");
		if ($this->_isValidCsrf($this->_csrf_section) ) {
			$id =  $this->_getDecryptedIdParam("id");
			if (isset($id) && $id > 0) {
				$content = $this->mainModel->getById($id);
				if (isset($content)) {
					$this->mainModel->deleteRegister($id);$data = (array)$content;
					$data['log_log'] = print_r($data,true);
					$data['log_tipo'] = 'BORRAR ENLACE';
					$logModel = new Administracion_Model_DbTable_Log();
					$logModel->insert($data); }
			}
		}
		header('Location: /administracion/panel');

		//header('Location: '.$this->route.''.'');
	}
	private function getData()
	{
		$data = array();
		$data['enlaces_titulo'] = $this->_getSanitizedParam("enlaces_titulo");
		$data['enlaces_link'] = $this->_getSanitizedParam("enlaces_link");
		return $data;
	}
	protected function filters()
	{
		if ($this->getRequest()->isPost() == true) {
			Session::getInstance()->set($this->namepageactual, 1);
			$parramsfilter = array();
			$parramsfilter['enlaces_titulo'] =  $this->_getSanitizedParam("enlaces_titulo");
			$parramsfilter['enlaces_link'] =  $this->_getSanitizedParam("enlaces_link");
			Session::getInstance()->set($this->namefilter, $parramsfilter);
		}
		if ($this->_getSanitizedParam("cleanfilter") == 1) {
			Session::getInstance()->set($this->namefilter, '');
			Session::getInstance()->set($this->namepageactual, 1);
		}
	}
	protected function getFilter()
	{
		$filtros = " 1 = 1 ";
		$params = array();
		if (Session::getInstance()->get($this->namefilter) != "") {
			$filters = (object) Session::getInstance()->get($this->namefilter);
			if ($filters->enlaces_titulo != '') {
				$filtros = $filtros . " AND enlaces_titulo LIKE ?";
				$params[] = '%' . $filters->enlaces_titulo . '%';
			}
			if ($filters->enlaces_link != '') {
				$filtros = $filtros . " AND enlaces_link LIKE ?";
				$params[] = '%' . $filters->enlaces_link . '%';
			}
		}
		return array($filtros, $params);
	}
}
