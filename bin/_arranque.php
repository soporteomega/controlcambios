<?php
/** Arranque comun de los scripts de consola. */
if (PHP_SAPI !== 'cli') {
	exit;
}
chdir(dirname(__DIR__) . '/public');
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_PATH . 'config/config.php';
new App(APP_PATH, APPLICATION_ENV, $config);
