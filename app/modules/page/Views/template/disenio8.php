<?php
/*
 * Diseño 8 — Split Media
 * Imagen a la izquierda y contenido a la derecha, lado a lado.
 * Sirve para: servicios, caracteristicas con imagen, articulos.
 *
 * contenido_imagen      -> imagen del panel izquierdo
 * contenido_fondo_color -> color de acento (linea y boton)
 * contenido_borde       -> 1 = agrega borde y sombra a la tarjeta
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> texto del panel derecho
 * contenido_archivo     -> archivo descargable (opcional)
 * contenido_enlace      -> URL del boton
 * contenido_vermas      -> texto del boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 8".
 */

// Color de acento. cssColor() descarta lo que no sea un color.
$acento = $this->cssColor($contenido->contenido_fondo_color);
$imagen = $this->mediaFile($contenido->contenido_imagen);
// Version movil: el CSS la usa hasta 767.98px y si no esta cae en la normal.
$imagenMovil = $this->mediaFile($contenido->contenido_imagen_responsive);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn dsn8 caja-contenido-simple design-eight <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	style="<?php if ($acento) { ?>--dsn-accent:<?= $acento ?>;<?php } ?><?php if ($imagen) { ?>--dsn-bg-image:url('/images/<?= $imagen ?>');<?php } ?><?php if ($imagenMovil) { ?>--dsn-bg-movil:url('/images/<?= $imagenMovil ?>')<?php } ?>">

	<?php if ($imagen) { ?>
		<div class="dsn8-img" role="img" aria-label="<?= $this->eText($contenido->contenido_titulo) ?>">
			<div class="dsn8-img-inner"></div>
		</div>
	<?php } ?>

	<div class="dsn8-body">

		<?php if ($contenido->contenido_titulo_ver == 1) { ?>
			<h3 class="dsn8-title"><?= $this->richText($contenido->contenido_titulo) ?></h3>
		<?php } ?>

		<?php if ($contenido->contenido_descripcion) { ?>
			<div class="dsn8-desc"><?= $this->richText($contenido->contenido_descripcion) ?></div>
		<?php } ?>

		<?php if ($contenido->contenido_archivo || $enlace) { ?>
			<div class="dsn8-footer">

				<?php if ($contenido->contenido_archivo) { ?>
					<a href="/files/<?= $this->mediaFile($contenido->contenido_archivo) ?>" class="dsn8-dl" target="_blank"
						rel="noopener noreferrer">
						<i class="fas fa-download" aria-hidden="true"></i> Descargar
					</a>
				<?php } ?>

				<?php if ($enlace) { ?>
					<a href="<?= $enlace ?>" class="dsn8-cta"
						<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
						<?php if ($contenido->contenido_vermas) { ?>
							<?= $this->e($contenido->contenido_vermas) ?>
						<?php } else { ?>
							Ver Más
						<?php } ?>
					</a>
				<?php } ?>

			</div>
		<?php } ?>

	</div>
</div>
