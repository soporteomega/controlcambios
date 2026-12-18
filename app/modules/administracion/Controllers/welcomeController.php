<?php

/** Direccion antigua del panel: lleva al tablero. */
class Administracion_welcomeController extends Administracion_mainController
{
	protected $permiso = array();

	protected function _exigirPermiso()
	{
		header('Location: /administracion/tablero');
		exit;
	}

	public function indexAction()
	{
	}
}
