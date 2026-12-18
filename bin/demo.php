<?php
/**
 * Datos de demostracion: dos proveedores, un comite completo y solicitudes en
 * distintos estados. Solo en desarrollo. Uso: php bin/demo.php [clave]
 */
require __DIR__ . '/_arranque.php';

use Core_Model_Solicitud_Flujo as Flujo;
use Core_Model_Comite as Comite;

if (APPLICATION_ENV !== 'development') {
	exit("Solo funciona en desarrollo.\n");
}
$db = App::getDbConnection();
if ($db->execute("SELECT 1 FROM user WHERE user_user LIKE '%@demo.local'")->fetchAsObject()) {
	exit("Los datos de demostracion ya estan cargados.\n");
}
$clave = isset($argv[1]) ? $argv[1] : 'Demo-' . bin2hex(random_bytes(4));
$opain = Flujo::opain();

$como = function ($id) use ($db) {
	$_SESSION['kt_login_id'] = $id;
	$_SESSION['tiempo'] = time();
	$_SESSION['sesion_sello'] = hash_hmac('sha256', $db->execute('SELECT user_password AS p FROM user WHERE user_id = ?', array($id))->fetchAsObject()[0]->p, SECRET_KEY);
	Core_Model_Sesion::reiniciar();
};
$empresa = function ($nombre, $nit) use ($db) {
	$db->execute("INSERT INTO empresa (empresa_nombre, empresa_nit, empresa_tipo, empresa_fecha) VALUES (?, ?, 'proveedor', NOW())", array($nombre, $nit));
	return $db->getInsertId();
};
$persona = function ($nombre, $usuario, $empresa, $cargo, array $roles) use ($db, $clave) {
	$db->execute('INSERT INTO user (user_names, user_user, user_email, user_state, user_level, user_password, user_empresa_id, user_cargo, user_cedula, user_telefono, user_date) VALUES (?, ?, ?, 1, 2, ?, ?, ?, ?, ?, NOW())', array($nombre, "$usuario@demo.local", "$usuario@demo.local", password_hash($clave, PASSWORD_DEFAULT), $empresa, $cargo, '1000000000', '3000000000'));
	$id = $db->getInsertId();
	foreach ($roles as $r) {
		$db->execute('INSERT INTO user_rol SELECT ?, rol_id FROM rol WHERE rol_codigo = ?', array($id, $r));
	}
	return $id;
};

$db->transaccion(function ($db) use ($opain, $como, $empresa, $persona) {
	$db->execute("INSERT IGNORE INTO area (area_empresa, area_nombre) VALUES (?, 'Transformación digital')", array($opain));
	$area = $db->execute("SELECT area_id FROM area WHERE area_empresa = ? AND area_nombre = 'Transformación digital'", array($opain))->fetchAsObject()[0]->area_id;
	$redes = $empresa('Redes del Norte', '900100200');
	$web = $empresa('Estudio Web Andino', '900300400');
	$persona('Sara Superadmin', 'super', $opain, 'Administradora', array('superadmin'));
	$sol = $persona('Lucía Solicitante', 'solicitante', $opain, 'Ingeniera de transformación digital', array('solicitante'));
	$db->execute('UPDATE user SET user_area_id = ? WHERE user_id = ?', array($area, $sol));
	$sec = $persona('Marcos Secretario', 'secretario', $opain, 'Secretario del comité', array('secretario'));
	$persona('Aura Auditora', 'auditora', $opain, 'Auditora', array('auditor'));
	$aprueba = array();
	foreach (array('Diana Directora' => 'Dir. Tecnología', 'Iván Infraestructura' => 'Jefe Infraestructura', 'Rita Redes' => 'Jefe Red', 'Samuel Sistemas' => 'Jefe de Sistemas') as $n => $c) {
		$aprueba[] = $persona($n, 'aprobador' . (count($aprueba) + 1), $opain, $c, array('aprobador'));
	}
	$comite = $db->execute('SELECT MIN(comite_id) AS id FROM comite')->fetchAsObject()[0]->id;
	$cargos = Comite::cargos($comite);
	foreach ($cargos as $n => $c) {
		if (isset($aprueba[$n]) && !$c->cargo_titular) {
			$db->execute('UPDATE comite_cargo SET cargo_titular = ? WHERE cargo_id = ?', array($aprueba[$n], $c->cargo_id));
		}
	}
	$norte = $persona('Nora Norte', 'norte', $redes, 'Gerente', array('admin_empresa', 'proveedor'));
	$persona('Nicolás Norte', 'norte2', $redes, 'Ingeniero', array('proveedor'));
	$andino = $persona('Andrés Andino', 'andino', $web, 'Líder técnico', array('admin_empresa', 'proveedor'));
	$db->execute('INSERT IGNORE INTO comite_miembro VALUES (?, ?)', array($comite, $persona('Ana Asistente', 'asistente', $opain, 'Analista', array('asistente'))));

	$version = $db->execute("SELECT MIN(version_id) AS id FROM formato_version WHERE version_estado = 'publicada'")->fetchAsObject()[0]->id;
	$crear = function ($titulo, $emp, $quien, $dias, $urgencia, $hasta) use ($db, $como, $sol, $version) {
		$como($sol);
		$id = Flujo::crear(array('titulo' => $titulo, 'encargo' => "Necesitamos: $titulo. Coordinar la ventana con el área.", 'ticket' => '', 'empresa' => $emp, 'version' => $version));
		$g = function ($clave, $v) use ($db, $id) {
			Flujo::guardarSeccion($id, $clave, $v, $db->execute('SELECT solsec_version AS v FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = ?', array($id, $clave))->fetchAsObject()[0]->v);
		};
		$g('solicitante', array('sol_nombre' => 'Lucía Solicitante', 'sol_identificacion' => '1000000000', 'sol_area' => 'Transformación digital', 'sol_cargo' => 'Ingeniera de transformación digital', 'sol_correo' => 'solicitante@demo.local', 'sol_movil' => '3000000000', 'sol_jefatura' => 'Transformación digital', 'sol_jefe' => 'Jefe de transformación digital'));
		if ($hasta === 0) { return $id; }
		Flujo::asignar($id);
		if ($hasta === 1) { return $id; }
		$como($quien);
		Flujo::tomar($id);
		if ($hasta === 2) { return $id; }
		$t = strtotime("+$dias days 22:00");
		$f = fn($min) => date('Y-m-d\TH:i', $t + $min * 60);
		$fila = fn($tarea, $min) => array('tarea' => $tarea, 'duracion' => (string) $min, 'responsable' => 'Equipo de turno');
		$g('general', array('proyecto' => $titulo, 'elementos' => 'Servidor de aplicaciones y balanceador', 'descripcion' => "$titulo. Incluye respaldo previo y verificación posterior.", 'sistemas' => array('DNE', 'WIFI'), 'producto' => 'Controlador principal'));
		$g('ventana', array('ventana_inicio' => $f(0), 'indisponibilidad' => 'si', 'genera_costo' => 'no'));
		$g('justificacion', array('urgencia' => $urgencia, 'antecedentes' => 'La versión actual termina su soporte este trimestre.', 'justificacion' => 'Evita fallas y mantiene el soporte del fabricante.', 'beneficios' => 'Mejor rendimiento y menos interrupciones.'));
		$g('planes', array('responsables' => array(array('nombre' => 'Equipo de turno', 'celular' => '3001234567')), 'plan_ejecucion' => array($fila('Respaldar la configuración', 30), $fila('Aplicar el cambio', 60)), 'plan_pruebas' => array($fila('Verificar el servicio', 30)), 'plan_reversion' => array($fila('Restaurar el respaldo', 60))));
		$g('riesgos_sec', array('riesgos' => array(array('suceso' => 'Falla del respaldo', 'mitigacion' => 'Validarlo antes de empezar', 'responsable' => 'Equipo de turno', 'celular' => '3001234567'))));
		$g('entregables_sec', array('entregables' => array(array('entregable' => 'Servicio actualizado', 'criterio' => 'Opera 24 horas sin incidentes'))));
		if ($hasta === 3) { return $id; }
		Flujo::enviar($id);
		if ($hasta === 4) { return $id; }
		$como($sol);
		if ($hasta === 'obs') {
			Flujo::devolver($id, array('riesgos_sec' => 'Falta el riesgo de pérdida de energía.'));
			return $id;
		}
		Flujo::firmar($id, 'Lucía Solicitante', 'Ingeniera de transformación digital', true);
		return $id;
	};
	$crear('Ajuste de plantillas de correo', $web, $andino, 12, 'baja', 0);
	$crear('Cámaras nuevas en muelle internacional', $redes, $norte, 12, 'media', 1);
	$crear('Migración del portal de pasajeros', $web, $andino, 14, 'alta', 2);
	$crear('Cambio de enlace de respaldo', $redes, $norte, 9, 'media', 3);
	$crear('Certificados de los servicios web', $web, $andino, 6, 'alta', 4);
	$crear('Segmentación de la red de visitantes', $redes, $norte, 16, 'media', 'obs');
	$crear('Nueva versión de la sala VIP', $web, $andino, 8, 'baja', 5);
	$a = $crear('Actualización de controladores WIFI', $redes, $norte, 5, 'media', 5);
	$b = $crear('Reemplazo del balanceador', $redes, $norte, 7, 'critica', 5);

	$como($sec);
	$sesion = function ($fecha, array $ids) use ($comite) {
		$se = Comite::guardarSesion(0, array('comite' => $comite, 'tipo' => 'ordinaria', 'fecha' => date('Y-m-d\TH:i', strtotime($fecha)), 'lugar' => 'Sala de juntas 2'));
		Comite::agregar($se, $ids);
		Comite::convocar($se);
		Comite::iniciar($se);
		return $se;
	};
	$se = $sesion('-1 day 09:00', array($a));
	Flujo::guardarSeccion($a, 'tecnologia', array('prioridad' => 'media', 'tipo_cambio' => 'estandar', 'resp_nombre' => 'Ingeniero de turno', 'resp_cargo' => 'Infraestructura'), 0);
	$item = Comite::agenda($se)[0]->item_id;
	foreach ($cargos as $n => $c) {
		$como($aprueba[$n]);
		Comite::decidir($se, $item, $c->cargo_id, 'aprobar', $n === 0 ? 'Avisar a operaciones antes de empezar.' : '');
	}
	$como($sec);
	Comite::cerrarItem($se, $item, false, '');
	Comite::asistencia($se, $aprueba, 'Sin novedades.');
	Comite::cerrarSesion($se);
	$se = $sesion('now', array($b));
	Comite::presentar($se, Comite::agenda($se)[0]->item_id);
});
echo "Listo. Usuarios (todos con la clave $clave):\n";
foreach ($db->execute("SELECT user_user, user_names, empresa_nombre FROM user INNER JOIN empresa ON empresa_id = user_empresa_id WHERE user_user LIKE '%@demo.local' ORDER BY user_id")->fetchAsObject() as $u) {
	echo str_pad($u->user_user, 28) . str_pad($u->user_names, 24) . $u->empresa_nombre . "\n";
}
