<?php

/**
 * Vaciado manual del cache del sitio publico.
 *
 * Guardar desde el panel ya vacia el cache solo
 * (Administracion_mainController::_invalidarCacheSiEscribe). Esto es para lo
 * que el panel no ve: cambios hechos directo en la base (phpMyAdmin, un .sql
 * importado) o un despliegue que cambio la forma de los datos cacheados. Sin
 * este boton la unica salida era borrar cache/ a mano o esperar el TTL.
 *
 * Lo puede usar cualquier usuario del panel: vaciar no borra datos, solo hace
 * que las proximas visitas vuelvan a consultar la base.
 */
class Administracion_cacheController extends Administracion_mainController
{
	protected $_csrf_section = 'administracion_cache';

	public function vaciarAction()
	{
		$this->setLayout('blanco');

		if ($this->_isValidCsrf($this->_csrf_section)) {
			if (Cache::getInstance()->flush()) {
				Session::getInstance()->set('admin_flash_ok', 'Cache vaciado: el sitio ya muestra los datos actuales.');
			} elseif (defined('CACHE_PATH') && is_dir(CACHE_PATH)) {
				Session::getInstance()->set('admin_flash_error', 'No se pudo vaciar el cache. Revise los permisos de la carpeta cache/ (el detalle quedo en el log).');
			} else {
				// Sin carpeta no hay nada cacheado: no es un error.
				Session::getInstance()->set('admin_flash_ok', 'El cache ya estaba vacio.');
			}
		}

		header('Location: ' . $this->_volverA());
		exit;
	}

	/**
	 * La pantalla desde la que se apreto el boton, si es del panel.
	 */
	private function _volverA()
	{
		if (isset($_SERVER['HTTP_REFERER'])) {
			$path = (string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
			$query = (string) parse_url($_SERVER['HTTP_REFERER'], PHP_URL_QUERY);
			if (strpos($path, '/administracion/') === 0) {
				return $path . ($query !== '' ? '?' . $query : '');
			}
		}
		return '/administracion/panel';
	}
}
