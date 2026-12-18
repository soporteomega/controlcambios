<?php
/**
 * Datos de demostracion: dos proveedores, un comite completo y solicitudes en
 * distintos estados. Solo en desarrollo. Uso: php bin/demo.php [clave] [--limpiar]
 *
 * --limpiar borra antes todas las solicitudes, sesiones, avisos, correos,
 * auditoria y cuentas @demo.local. Conserva las demas cuentas con su empresa,
 * los roles, los formatos y la configuracion. Saque antes una copia de la base.
 */
require __DIR__ . '/_arranque.php';

use Core_Model_Solicitud_Flujo as Flujo;
use Core_Model_Comite as Comite;

if (APPLICATION_ENV !== 'development') {
	exit("Solo funciona en desarrollo.\n");
}
// Nada de esto se envia por correo: hay cuentas reales entre los destinatarios.
Core_Model_Correo::$simular = true;
$db = App::getDbConnection();
$limpiar = in_array('--limpiar', $argv, true);
$argv = array_values(array_diff($argv, array('--limpiar')));
if ($limpiar) {
	$archivos = $db->execute('SELECT adjunto_archivo AS a FROM adjunto')->fetchAsObject();
	$db->execute('SET FOREIGN_KEY_CHECKS = 0');
	foreach (array('acceso_intento', 'adjunto', 'aprobacion', 'auditoria', 'comentario', 'consecutivo', 'correo_cola', 'item_cargo', 'log', 'notificacion', 'observacion', 'sesion', 'sesion_item', 'solicitud', 'solicitud_revision', 'solicitud_seccion', 'user_recuperacion') as $tabla) {
		$db->execute("TRUNCATE TABLE $tabla");
	}
	$db->execute('SET FOREIGN_KEY_CHECKS = 1');
	$db->transaccion(function ($db) {
		$demo = "(SELECT user_id FROM user WHERE user_user LIKE '%@demo.local')";
		foreach (array('titular', 'suplente') as $k) {
			$db->execute("UPDATE comite_cargo SET cargo_$k = NULL WHERE cargo_$k IN $demo");
		}
		$db->execute("DELETE FROM comite_miembro WHERE miembro_user IN $demo");
		$db->execute("DELETE FROM user_rol WHERE userrol_user IN $demo");
		$db->execute("DELETE FROM user_permiso WHERE userper_user IN $demo");
		$db->execute("DELETE FROM user WHERE user_user LIKE '%@demo.local'");
		$vacias = "empresa_tipo = 'proveedor' AND empresa_id NOT IN (SELECT user_empresa_id FROM user WHERE user_empresa_id IS NOT NULL)";
		$db->execute("DELETE FROM area WHERE area_empresa IN (SELECT empresa_id FROM empresa WHERE $vacias)");
		$db->execute("DELETE FROM empresa WHERE $vacias");
	});
	foreach ($archivos as $x) {
		@unlink(STORAGE_PATH . 'adjuntos/' . $x->a);
	}
	echo "Base limpia.\n";
}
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
	$norte2 = $persona('Nicolás Norte', 'norte2', $redes, 'Ingeniero', array('proveedor'));
	$andino = $persona('Andrés Andino', 'andino', $web, 'Líder técnico', array('admin_empresa', 'proveedor'));
	$db->execute('INSERT IGNORE INTO comite_miembro VALUES (?, ?)', array($comite, $persona('Ana Asistente', 'asistente', $opain, 'Analista', array('asistente'))));

	$correos = (int) $db->execute('SELECT COALESCE(MAX(correo_id), 0) AS n FROM correo_cola')->fetchAsObject()[0]->n;
	$version = $db->execute("SELECT MIN(version_id) AS id FROM formato_version WHERE version_estado = 'publicada'")->fetchAsObject()[0]->id;
	// Con $inicia, la inicia el proveedor: $hasta 2 la deja en borrador, 3 completa y 4 enviada.
	$crear = function ($titulo, $emp, $quien, $dias, $urgencia, $hasta, $tipo = 'estandar', $inicia = false) use ($db, $como, $sol, $version) {
		$como($inicia ? $quien : $sol);
		$id = Flujo::crear(array('titulo' => $titulo, 'encargo' => ($inicia ? 'Proponemos' : 'Necesitamos') . ": $titulo. Coordinar la ventana con el área.", 'ticket' => '', 'empresa' => $emp, 'persona' => $sol, 'version' => $version));
		$g = function ($clave, $v) use ($db, $id) {
			Flujo::guardarSeccion($id, $clave, $v, $db->execute('SELECT solsec_version AS v FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = ?', array($id, $clave))->fetchAsObject()[0]->v);
		};
		if (!$inicia) {
			$g('solicitante', array('sol_nombre' => 'Lucía Solicitante', 'sol_identificacion' => '1000000000', 'sol_area' => 'Transformación digital', 'sol_cargo' => 'Ingeniera de transformación digital', 'sol_correo' => 'solicitante@demo.local', 'sol_movil' => '3000000000', 'sol_jefatura' => 'Transformación digital', 'sol_jefe' => 'Jefe de transformación digital'));
			if ($hasta === 0) { return $id; }
			Flujo::asignar($id);
			if ($hasta === 1) { return $id; }
			$como($quien);
			Flujo::tomar($id);
		}
		if ($hasta === 2) { return $id; }
		$t = strtotime(sprintf('%+d days 22:00', $dias));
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
		Flujo::firmar($id, 'Lucía Solicitante', 'Ingeniera de transformación digital', true, array('prioridad' => $urgencia, 'tipo_cambio' => $tipo));
		return $id;
	};
	// Decide el cargo numero $n; con $corregir, la devuelve.
	$decidir = function ($id, $n, $sesion, $comentario = '', array $corregir = array()) use ($como, $aprueba, $cargos) {
		$como($aprueba[$n]);
		Comite::decidir($id, $cargos[$n]->cargo_id, $corregir ? 'observar' : 'aprobar', $comentario, $corregir, (string) $sesion);
	};
	$ejecutar = function ($id, $quien, $dias, $resultado, $nota = '') use ($como) {
		$como($quien);
		$t = strtotime("-$dias days 22:00");
		Flujo::ejecutar($id, array('resultado' => $resultado, 'inicio' => date('Y-m-d\TH:i', $t), 'fin' => date('Y-m-d\TH:i', $t + 6300), 'nota' => $nota));
	};

	// Ya terminadas. Son criticas: solo esas admiten una ventana que ya paso.
	$cerrada = $crear('Reemplazo del firewall perimetral', $redes, $norte, -6, 'critica', 5, 'emergencia');
	$decidir($cerrada, 0, 1, 'Avisar a operaciones antes de empezar.');
	$ejecutar($cerrada, $norte, 6, 'exitosa');
	$como($sol);
	Flujo::cerrar($cerrada, 'Entregables revisados.', true);
	$revertida = $crear('Parche de seguridad del portal de pasajeros', $web, $andino, -4, 'critica', 5, 'emergencia');
	$decidir($revertida, 3, 1);
	$ejecutar($revertida, $andino, 4, 'revertida', 'El portal no cargó con el parche. Se restauró el respaldo.');
	$ejecutada = $crear('Cambio de la fuente de poder del núcleo', $redes, $norte2, -2, 'critica', 5, 'emergencia');
	$decidir($ejecutada, 1, 2);
	$ejecutar($ejecutada, $norte2, 2, 'exitosa');

	// En cada paso del tramite
	$crear('Ajuste de plantillas de correo', $web, $andino, 12, 'baja', 0);
	$crear('Cámaras nuevas en muelle internacional', $redes, $norte, 12, 'media', 1);
	$crear('Migración del portal de pasajeros', $web, $andino, 14, 'alta', 2);
	$crear('Cambio de enlace de respaldo', $redes, $norte, 9, 'media', 3);
	$rev = $crear('Certificados de los servicios web', $web, $andino, 6, 'alta', 4);
	$como($andino);
	Flujo::comentar($rev, 'Los certificados vencen el último día del mes.');
	$crear('Ampliación de la red WIFI en salas de espera', $redes, $norte2, 18, 'media', 4);
	$crear('Segmentación de la red de visitantes', $redes, $norte, 16, 'media', 'obs');
	$x = $crear('Cambio de proveedor de SMS', $web, $andino, 20, 'baja', 2);
	$como($sol);
	Flujo::cancelar($x, 'El área decidió mantener el proveedor actual.');

	// Iniciadas por el proveedor: en borrador y ya enviada
	$crear('Renovación de equipos de red en bodega', $redes, $norte, 22, 'baja', 2, 'estandar', true);
	$crear('Actualización del motor de base de datos', $web, $andino, 17, 'media', 4, 'estandar', true);

	// Comite: aprobada, devuelta, corregida que espera de nuevo, y por decidir
	$decidir($crear('Actualización de controladores WIFI', $redes, $norte, 5, 'media', 5), 0, 2, 'Avisar a operaciones antes de empezar.');
	$decidir($crear('Integración con la aerolínea nueva', $web, $andino, 10, 'alta', 5, 'no_estandar'), 2, 2, '', array('riesgos_sec' => 'Falta el riesgo de datos duplicados.', 'planes' => 'La reversión debe decir quién la autoriza.'));
	$x = $crear('Cambio de switches del terminal 2', $redes, $norte, 11, 'alta', 5, 'no_estandar');
	$decidir($x, 1, 2, '', array('entregables_sec' => 'Agregue el inventario de equipos.'));
	$como($norte);
	$g = $db->execute("SELECT solsec_version AS v FROM solicitud_seccion WHERE solsec_solicitud = ? AND solsec_clave = 'entregables_sec'", array($x))->fetchAsObject()[0]->v;
	Flujo::guardarSeccion($x, 'entregables_sec', array('entregables' => array(array('entregable' => 'Servicio actualizado', 'criterio' => 'Opera 24 horas sin incidentes'), array('entregable' => 'Inventario de equipos', 'criterio' => 'Incluye serial y ubicación'))), $g);
	Flujo::enviar($x);
	$como($sol);
	Flujo::firmar($x, 'Lucía Solicitante', 'Ingeniera de transformación digital', true, array('prioridad' => 'alta', 'tipo_cambio' => 'no_estandar'));
	$crear('Nueva versión de la sala VIP', $web, $andino, 8, 'baja', 5);
	$x = $crear('Reemplazo del balanceador', $redes, $norte, 7, 'critica', 5, 'emergencia');
	$como($aprueba[0]);
	Flujo::comentar($x, '¿Se puede hacer antes del fin de semana?');

	$como($sec);
	foreach ($db->execute('SELECT sesion_id, sesion_numero FROM sesion ORDER BY sesion_numero')->fetchAsObject() as $se) {
		Comite::notas($se->sesion_id, (int) $se->sesion_numero === 1 ? 'Asistieron los cuatro jefes. Sin novedades.' : 'Se pidió revisar los planes de reversión.');
	}

	// Una por tomar para cada proveedor real, si lo hay
	foreach ($db->execute("SELECT empresa_id FROM empresa WHERE empresa_tipo = 'proveedor' AND empresa_estado = 1 AND empresa_id NOT IN (?, ?)", array($redes, $web))->fetchAsObject() as $e) {
		$crear('Actualización del sitio web corporativo', $e->empresa_id, null, 15, 'media', 1);
	}
	// Figurarian como enviados y no salieron.
	$db->execute('DELETE FROM correo_cola WHERE correo_id > ?', array($correos));
	$_SESSION = array();
});
echo "Listo. Usuarios (todos con la clave $clave):\n";
foreach ($db->execute("SELECT user_user, user_names, empresa_nombre FROM user INNER JOIN empresa ON empresa_id = user_empresa_id WHERE user_user LIKE '%@demo.local' ORDER BY user_id")->fetchAsObject() as $u) {
	echo str_pad($u->user_user, 28) . str_pad($u->user_names, 24) . $u->empresa_nombre . "\n";
}
