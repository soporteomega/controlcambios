<?php
$puede = fn(...$p) => Core_Model_Permisos::puedeAlguno($p);
$sitio = $puede('sitio.administrar');
$opciones = array(
	array(19, '/administracion/inicio', 'fas fa-house', 'Inicio', true),
	array(30, '/administracion/solicitud', 'fas fa-list-check', 'Solicitudes', $puede('solicitud.ver', 'solicitud.ver_todas')),
	array(31, '/administracion/sesiones', 'fas fa-gavel', 'Sesiones del comité', $puede('comite.sesiones', 'comite.decidir', 'comite.asistir', 'comite.administrar', 'auditoria.ver')),
	array(20, '/administracion/tablero', 'fas fa-gauge-high', 'Tablero', $puede('solicitud.ver_todas')),
	array(21, '/administracion/calendario', 'far fa-calendar-alt', 'Calendario', $puede('solicitud.ver_todas')),
	array(22, '/administracion/empresa', 'far fa-building', 'Empresas', $puede('empresas.administrar')),
	array(4, '/administracion/usuario', 'fas fa-users', 'Usuarios', $puede('usuarios.administrar', 'usuarios.administrar_todos')),
	array(23, '/administracion/rol', 'fas fa-user-shield', 'Roles y permisos', $puede('roles.administrar')),
	array(24, '/administracion/comite', 'fas fa-people-group', 'Cargos del comité', $puede('comite.administrar')),
	array(25, '/administracion/formato', 'fas fa-file-lines', 'Formatos', $puede('formatos.administrar')),
	array(26, '/administracion/auditoria', 'fas fa-clock-rotate-left', 'Auditoría', $puede('auditoria.ver')),
	array(1, '/administracion/informacion', 'fas fa-gear', 'Correo y datos generales', $sitio),
);
// Los modulos del sitio web (paginas, contenidos, publicidad, paleta) siguen
// funcionando por su direccion, pero no son parte de esta plataforma.
?>
<ul>
	<?php foreach ($opciones as list($id, $url, $icono, $texto, $visible)) {
		if (!$visible) { continue; } ?>
		<li <?= $id && $this->botonpanel == $id ? 'class="activo"' : '' ?>><a href="<?= $url ?>"><i class="<?= $icono ?>"></i> <?= $texto ?></a></li>
	<?php } ?>
</ul>
