<?php

/** Solo conserva la salida que usa la barra del panel. */
class Administracion_loginuserController extends Controllers_Abstract
{
	public function indexAction()
	{
		header('Location: /page/acceso');
		exit;
	}

	public function logoutAction()
	{
		if (Core_Model_Sesion::usuario()) {
			Core_Model_Auditoria::registrar('logout');
		}
		Session::getInstance()->destroy();
		header('Location: /page/acceso');
		exit;
	}
}
