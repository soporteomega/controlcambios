<?php
/*
 * Diseño 17 — Formulario de contacto
 * El mismo formulario de /page/contacto, con los datos del sitio al lado,
 * puesto dentro de una seccion. Es lo que permite que un sitio de una sola
 * pagina termine en su formulario sin mandar al visitante a otra pantalla.
 *
 * No usa ningun campo del contenido: los datos de la izquierda (texto,
 * telefono, WhatsApp, correo y direccion) se cargan en "Informacion de la
 * pagina", igual que para /page/contacto, asi que se editan en un solo lugar.
 * El titulo y la bajada van en la seccion que lo contiene. Ancho "col-sm-12".
 *
 * Uno solo por pagina: el JS que lo envia lo busca por id.
 *
 * El marcado esta en partials/contacto-formulario.php; el CSS propio de este
 * diseño, en public/skins/page/css/disenios.css, seccion "DISEÑO 17".
 */

$csrfContacto = Page_Model_Contacto::prepararFormulario();

// Sin "Volver al formulario" despues de enviar. En /page/contacto ese enlace
// recarga la pagina, que es lo que trae un token nuevo (el usado se invalida
// al salir el correo). Aca el formulario esta en la misma pagina que el
// visitante ya tiene abierta, y un enlace a "#contacto" no recarga nada: el
// formulario volveria con un token muerto. Queda el mensaje de exito.
$cntVolver = '';
?>

<div class="dsn dsn17">
	<?php include(APP_PATH . 'modules/page/Views/partials/contacto-formulario.php'); ?>
</div>
