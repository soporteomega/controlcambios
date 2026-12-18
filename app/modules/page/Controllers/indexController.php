<?php

/** La raiz del sitio lleva directo a la aplicacion. */
class Page_indexController extends Controllers_Abstract
{
	public function indexAction()
	{
		header('Location: ' . (Core_Model_Sesion::usuario() ? Core_Model_Sesion::inicio() : '/page/acceso'));
		exit;
	}
}
