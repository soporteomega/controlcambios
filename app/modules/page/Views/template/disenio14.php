<?php
/*
 * Diseño 14 — Tarjeta de servicio
 * Icono lineal, titulo y descripcion corta, en una tarjeta con borde. Pensada
 * para ir de a cuatro en una fila (ancho "col-sm-3"). Ver DESIGN.md, 5.4.
 *
 * Se diferencia del 12 en que no lleva barra de acento: la tarjeta se separa
 * del fondo por su borde, y el unico color es el del icono.
 *
 * contenido_imagen      -> icono, PNG con fondo transparente. Se tine del
 *                          color de acento (es una mascara), asi que da igual
 *                          de que color venga dibujado.
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> descripcion, 2 o 3 lineas
 * contenido_enlace      -> URL opcional: si la hay, toda la tarjeta es el enlace
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 14".
 */

$enlace = $this->href($contenido->contenido_enlace);
$icono = $this->mediaFile($contenido->contenido_imagen);
$etiqueta = $enlace ? 'a' : 'div';
?>

<<?= $etiqueta ?> class="dsn dsn-superficie dsn14"
	<?php if ($enlace) { ?>href="<?= $enlace ?>"<?php if ($contenido->contenido_enlace_abrir == 1) { ?> target="_blank" rel="noopener noreferrer"<?php } ?><?php } ?>>

	<?php if ($icono !== '') { ?>
		<?php // Mascara y no <img>, mismo motivo que en el diseño 11: el icono
			// toma el color de la paleta y cambia solo con el modo oscuro. ?>
		<span class="dsn14-icono" aria-hidden="true" style="--dsn-icono:url('/images/<?= $icono ?>')"></span>
	<?php } ?>

	<?php if ($contenido->contenido_titulo_ver == 1 && $contenido->contenido_titulo) { ?>
		<h3 class="dsn14-titulo"><?= $this->richText($contenido->contenido_titulo) ?></h3>
	<?php } ?>

	<?php if ($contenido->contenido_descripcion) { ?>
		<div class="dsn14-texto"><?= $this->richText($contenido->contenido_descripcion) ?></div>
	<?php } ?>

</<?= $etiqueta ?>>
