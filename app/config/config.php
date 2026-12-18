<?php
define('DEFAULT_TITLE', 'Framework Omega');// titulo general para toda la pagina

// Aca van los valores de CADA entorno. Cual de ellos usa este servidor se elige
// en un solo lugar: $config['entorno'] en config.local.php.
$config = array(); //

$config ['production']= array();
// Direccion publica, sin barra final. Es la que llevan los enlaces de los correos.
// Vacia hasta tener el dominio definitivo: mientras tanto los correos fallan con
// un aviso, en vez de llevar un enlace equivocado.
$config ['production']['app']['url'] ='';
$config ['production']['db'] = array();
$config ['production']['db']['host'] ='localhost';
$config ['production']['db']['name'] ='';
$config ['production']['db']['user'] ='';
$config ['production']['db']['password'] ='';
$config ['production']['db']['port'] ='3306';
$config ['production']['db']['engine'] ='mysql';
// Cache de contenido. Ver framework/Cache.php. ttl en segundos.
$config ['production']['cache'] = array('enabled' => 1, 'ttl' => 3600);

$config ['staging']= array();
$config ['staging']['app']['url'] ='https://opaincambios.omegasolucionesweb.com';
$config ['staging']['db'] = array();
$config ['staging']['db']['host'] ='localhost';
// $config ['staging']['db']['name'] ='';
// $config ['staging']['db']['user'] ='';
// $config ['staging']['db']['password'] ='';
$config ['staging']['db']['port'] ='3306';
$config ['staging']['db']['engine'] ='mysql';
$config ['staging']['cache'] = array('enabled' => 1, 'ttl' => 600);

$config ['development']= array();
// Vacia: en desarrollo se usa el host de la peticion.
$config ['development']['app']['url'] ='';
// 0: los correos no salen, quedan en logs_app/app.log. 1: se envian de verdad.
$config ['development']['correo'] = array('enviar' => 0);
$config ['development']['db'] = array();
$config ['development']['db']['host'] ='localhost';
$config ['development']['db']['name'] ='opain_control_de_cambios';
$config ['development']['db']['user'] ='root';
$config ['development']['db']['password'] = '';
$config ['development']['db']['port'] ='3306';
$config ['development']['db']['engine'] ='mysql';
// Apagado en desarrollo: si no, cada cambio de contenido obliga a limpiar el cache.
$config ['development']['cache'] = array('enabled' => 0, 'ttl' => 60);

// Clave y IV para IdCrypt (ver app/modules/core/Models/IdCrypt.php), usados
// para cifrar/descifrar IDs. Valores de desarrollo unicamente: staging y
// produccion los sobreescriben en config.local.php para no exponer el
// secreto real en el repositorio. IV debe tener exactamente 16 caracteres.
$config['secret_key'] = 'DEV_SECRET_KEY_CHANGE_ME';
$config['secret_iv'] = '0000000000000000';

// Credenciales reales por servidor. Este archivo NO viaja por git (ver
// .gitignore): cada entorno (local, staging, produccion) tiene el suyo,
// creado a mano una sola vez. Ver config.local.php.example para el formato.
$localConfigFile = APP_PATH . '/config/config.local.php';
if (file_exists($localConfigFile)) {
  require $localConfigFile;
}else{
  die('Falta el archivo de configuracion en: ' . $localConfigFile);
}

define('SECRET_KEY', $config['secret_key']);
define('SECRET_IV', $config['secret_iv']);

