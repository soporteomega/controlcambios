<?php

/** Vista previa de un formato, tal como lo vera quien lo diligencie. */
class Administracion_previaController extends Page_appController
{
	protected $vistas = 'previa';
	protected $botonpanel = 25;
	protected $permiso = 'formatos.administrar';

	public function indexAction()
	{
		$f = Core_Model_Formato::cargar($this->id());
		if (!$f) {
			$this->noEncontrado();
		}
		$this->titulo('Vista previa');
		$this->_view->f = $f;
	}
}
