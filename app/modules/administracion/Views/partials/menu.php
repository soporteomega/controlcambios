<?php
/**
 * Menú de /administracion: grupo => lista de array(id del botón, url, icono del
 * sprite, texto, visible). Lo usan botoneralateral.php y el shell nuevo
 * (app/layout/administracion/panel.php). Los módulos del sitio web (páginas,
 * contenidos, publicidad, paleta) siguen por su dirección, pero no son parte
 * de esta plataforma.
 */
$puede = fn(...$p) => Core_Model_Permisos::puedeAlguno($p);
return array(
	'Trabajo' => array(
		array(19, '/administracion/inicio', 'inicio', 'Inicio', true),
		array(30, '/administracion/solicitud', 'lista', 'Solicitudes', $puede('solicitud.ver', 'solicitud.ver_todas')),
		array(20, '/administracion/tablero', 'tablero', 'Tablero', $puede('solicitud.ver_todas')),
		array(21, '/administracion/calendario', 'calendario', 'Calendario', $puede('solicitud.ver_todas')),
		array(31, '/administracion/sesiones', 'comite', 'Sesiones del comité', $puede('comite.sesiones', 'comite.decidir', 'comite.asistir', 'comite.administrar', 'auditoria.ver')),
	),
	'Gestión' => array(
		array(22, '/administracion/empresa', 'empresa', 'Empresas', $puede('empresas.administrar')),
		array(4, '/administracion/usuario', 'equipo', 'Usuarios', $puede('usuarios.administrar', 'usuarios.administrar_todos')),
		array(23, '/administracion/rol', 'llave', 'Roles y permisos', $puede('roles.administrar')),
		array(24, '/administracion/comite', 'escudo', 'Cargos del comité', $puede('comite.administrar')),
		array(25, '/administracion/formato', 'formato', 'Formatos', $puede('formatos.administrar')),
	),
	'Sistema' => array(
		array(26, '/administracion/auditoria', 'historial', 'Auditoría', $puede('auditoria.ver')),
		array(1, '/administracion/informacion', 'ajustes', 'Correo y datos generales', $puede('sitio.administrar')),
	),
);
