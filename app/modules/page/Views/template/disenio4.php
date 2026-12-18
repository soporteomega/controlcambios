<?php
/*
 * Diseño 4 — Tarjeta clicable completa
 * Toda la tarjeta es un enlace: imagen, titulo y texto.
 *
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> texto principal
 * contenido_imagen      -> imagen superior
 * contenido_archivo     -> archivo descargable (opcional, va fuera del enlace)
 * contenido_fondo_color -> color de fondo de la caja
 * contenido_borde       -> 1 = borde redondeado, la imagen se recorta al radio
 * contenido_enlace      -> URL a la que apunta toda la tarjeta
 * contenido_vermas      -> texto del boton al pie
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 4".
 */

// Color de la caja: el propio; si no, el del carrusel que lo contiene.
$color = $contenido->contenido_fondo_color;
if (!$color && isset($colorfondo)) {
	$color = $colorfondo;
}
$color = $this->cssColor($color);

$enlace = $this->href($contenido->contenido_enlace);

// Sin enlace la tarjeta no debe envolverse en un <a> vacio.
$etiqueta = $enlace ? "a" : "div";
?>

<div class="dsn dsn-superficie caja-contenido-simple design-four <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	<?php if ($color) { ?>style="--dsn-bg:<?= $color ?>"<?php } ?>>

	<?php // El <a> abria antes de la imagen y cerraba en mitad de los divs del
	      // cuerpo, dejando etiquetas cruzadas. Ahora envuelve un bloque entero. ?>
	<<?= $etiqueta ?> class="dsn4-link"
		<?php if ($enlace) { ?>href="<?= $enlace ?>"<?php } ?>
		<?php if ($enlace && $contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>

		<?php if ($contenido->contenido_imagen) { ?>
			<div class="imagen-contenido">
				<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
					<img src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
						alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
			</div>
		<?php } ?>

		<?php if ($contenido->contenido_titulo_ver == 1) { ?>
			<h2><?= $this->richText($contenido->contenido_titulo) ?></h2>
		<?php } ?>

		<div class="descripcion">
			<?= $this->richText($contenido->contenido_descripcion) ?>
		</div>

	</<?= $etiqueta ?>>

	<?php if ($contenido->contenido_archivo) { ?>
		<div class="archivo">
			<a href="/files/<?= $this->mediaFile($contenido->contenido_archivo) ?>" target="_blank" rel="noopener noreferrer">
				Descargar Archivo <i class="fas fa-download" aria-hidden="true"></i>
			</a>
		</div>
	<?php } ?>

	<?php if ($enlace && $contenido->contenido_vermas) { ?>
		<?php // La condicion era: contenido_enlace && contenido_id == '186'. Un id
		      // concreto, resto de un sitio anterior: el boton al pie aparecia solo
		      // en ese unico registro. Ahora aparece cuando hay texto de boton. ?>
		<div>
			<a href="<?= $enlace ?>" class="btn btn-vermas"
				<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
				<?= $this->e($contenido->contenido_vermas) ?>
			</a>
		</div>
	<?php } ?>

</div>
