<?php
/**
 * Envia los correos pendientes de la cola. En el servidor se programa cada
 * minuto:
 *   * * * * * php /ruta/del/proyecto/bin/correos.php
 */
require __DIR__ . '/_arranque.php';
$r = Core_Model_Correo::procesarCola();
echo date('Y-m-d H:i:s') . " enviados {$r['enviados']}, fallidos {$r['fallidos']}\n";
