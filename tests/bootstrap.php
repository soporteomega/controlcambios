<?php
/**
 * Las pruebas corren contra la base `cc_pruebas`, nunca contra la de trabajo.
 * Se crea o actualiza con:  db/aplicar-local.sh cc_pruebas
 */
define('DS', DIRECTORY_SEPARATOR);
define('ROOT', dirname(__DIR__) . '/app/');
define('FRAMEWORK_PATH', ROOT . '../framework/');
define('APP_PATH', ROOT);
define('LAYOUTS_PATH', APP_PATH . 'layout/');
define('PUBLIC_PATH', APP_PATH . '../public/');
define('FILE_PATH', PUBLIC_PATH . 'files/');
define('IMAGE_PATH', PUBLIC_PATH . 'images/');
define('LOGS_PATH', sys_get_temp_dir() . '/cc_pruebas_logs/');
define('CACHE_PATH', sys_get_temp_dir() . '/cc_pruebas_cache/');
define('STORAGE_PATH', sys_get_temp_dir() . '/cc_pruebas_storage/');
define('APPLICATION_ENV', 'development');
define('SECRET_KEY', 'pruebas');
define('SECRET_IV', '0000000000000000');
define('DEFAULT_TITLE', 'Pruebas');
date_default_timezone_set('America/Bogota');
$_SESSION = array();
chdir(PUBLIC_PATH);

set_include_path(get_include_path() . PATH_SEPARATOR . FRAMEWORK_PATH);
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once FRAMEWORK_PATH . 'Config/Config.php';
spl_autoload_register(function ($clase) {
	$ruta = explode('_', $clase);
	if (isset($ruta[1]) && $ruta[1] === 'Model') {
		$archivo = APP_PATH . 'modules/' . strtolower($ruta[0]) . '/Models/' . implode('/', array_slice($ruta, 2)) . '.php';
	} else {
		$archivo = FRAMEWORK_PATH . implode('/', $ruta) . '.php';
	}
	if (file_exists($archivo)) {
		require_once $archivo;
	}
});
Config_Config::getInstance()->init(array(
	'db' => array('host' => '127.0.0.1', 'name' => 'cc_pruebas', 'user' => 'root', 'password' => '', 'port' => '3306'),
	'app' => array('url' => 'http://pruebas.local'),
	'correo' => array('enviar' => 0),
));
require_once __DIR__ . '/Caso.php';
require_once __DIR__ . '/CasoSolicitud.php';
