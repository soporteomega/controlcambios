<?php

/** El ingreso es uno solo para toda la plataforma: Page_accesoController. */
class Administracion_indexController extends Controllers_Abstract
{
	public function indexAction()
	{
		header('Location: ' . (Core_Model_Sesion::usuario() ? Core_Model_Sesion::inicio() : '/page/acceso'));
		exit;
	}
}
