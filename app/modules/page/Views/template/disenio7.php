<?php
/*
 * Diseño 7 — Hero con Overlay
 * Imagen a sangre completa con degradado oscuro y texto encima.
 * Sirve para: tarjetas destacadas, portafolio, secciones hero.
 *
 * contenido_imagen      -> imagen de fondo
 * contenido_fondo_color -> color del velo sobre la imagen (por defecto negro translucido)
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> bajada, se recorta a 3 lineas
 * contenido_enlace      -> URL del boton
 * contenido_vermas      -> texto del boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 7".
 */

// En este diseño el color del editor es el velo sobre la imagen, no el fondo
// de la caja. cssColor() descarta lo que no sea un color.
$velo = $this->cssColor($contenido->contenido_fondo_color);
$imagen = $this->mediaFile($contenido->contenido_imagen);
// Version movil: el CSS la usa hasta 767.98px y si no esta cae en la normal.
$imagenMovil = $this->mediaFile($contenido->contenido_imagen_responsive);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn dsn7 caja-contenido-simple design-seven"
	style="<?php if ($velo) { ?>--dsn-overlay:<?= $velo ?>;<?php } ?><?php if ($imagen) { ?>--dsn-bg-image:url('/images/<?= $imagen ?>');<?php } ?><?php if ($imagenMovil) { ?>--dsn-bg-movil:url('/images/<?= $imagenMovil ?>')<?php } ?>">

	<div class="dsn7-bg" role="img" aria-label="<?= $this->eText($contenido->contenido_titulo) ?>"></div>
	<div class="dsn7-overlay" aria-hidden="true"></div>

	<div class="dsn7-body">

		<?php if ($contenido->contenido_titulo_ver == 1) { ?>
			<h3 class="dsn7-title"><?= $this->richText($contenido->contenido_titulo) ?></h3>
		<?php } ?>

		<?php if ($contenido->contenido_descripcion) { ?>
			<p class="dsn7-desc dsn-clamp-3"><?= $this->eText($contenido->contenido_descripcion) ?></p>
		<?php } ?>

		<?php if ($enlace) { ?>
			<a href="<?= $enlace ?>" class="dsn7-cta"
				<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
				<?php if ($contenido->contenido_vermas) { ?>
					<?= $this->e($contenido->contenido_vermas) ?>
				<?php } else { ?>
					Ver Más
				<?php } ?>
			</a>
		<?php } ?>

	</div>
</div>
