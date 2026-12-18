<?php
/*
 * Diseño 9 — Card Blog / Noticia
 * Imagen 16:9 con zoom al pasar el mouse, etiqueta de categoria y extracto.
 * Sirve para: noticias, articulos, portafolio, eventos, productos.
 *
 * contenido_imagen      -> imagen principal, se recorta a 16:9
 * contenido_fondo_color -> color de la etiqueta de categoria
 * contenido_borde       -> 1 = sombra mas marcada
 * contenido_titulo      -> titulo, se recorta a 2 lineas (requiere "Mostrar Titulo")
 * contenido_descripcion -> extracto, se recorta a 3 lineas
 * contenido_archivo     -> archivo descargable (opcional)
 * contenido_enlace      -> URL de "Leer mas"
 * contenido_vermas      -> texto del boton. Si empieza con "#" se usa como
 *                          etiqueta de categoria. Ej: "#Tecnologia"
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 9".
 */

// Color de la etiqueta. cssColor() descarta lo que no sea un color.
$acento = $this->cssColor($contenido->contenido_fondo_color);

$enlace = $this->href($contenido->contenido_enlace);

// Si contenido_vermas empieza con "#", es la etiqueta de categoria y el boton
// vuelve a su texto por defecto.
$etiqueta = "";
$boton = $contenido->contenido_vermas ? $contenido->contenido_vermas : "Leer Más";
if ($contenido->contenido_vermas && substr($contenido->contenido_vermas, 0, 1) == "#") {
	$etiqueta = ltrim($contenido->contenido_vermas, "#");
	$boton = "Leer Más";
}
?>

<div class="dsn dsn-superficie dsn9 caja-contenido-simple design-nine <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	<?php if ($acento) { ?>style="--dsn-accent:<?= $acento ?>"<?php } ?>>

	<div class="dsn9-img-wrap">
		<?php if ($contenido->contenido_imagen) { ?>
			<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
				<img class="dsn9-img" src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
					alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
		<?php } else { ?>
			<div class="dsn9-placeholder"><i class="fas fa-image" aria-hidden="true"></i></div>
		<?php } ?>

		<?php if ($etiqueta) { ?>
			<span class="dsn9-badge"><?= $this->e($etiqueta) ?></span>
		<?php } ?>
	</div>

	<div class="dsn9-body">

		<?php if ($contenido->contenido_titulo_ver == 1) { ?>
			<h3 class="dsn9-title dsn-clamp-2"><?= $this->richText($contenido->contenido_titulo) ?></h3>
		<?php } ?>

		<?php if ($contenido->contenido_descripcion) { ?>
			<p class="dsn9-desc dsn-clamp-3"><?= $this->eText($contenido->contenido_descripcion) ?></p>
		<?php } ?>

		<?php if ($contenido->contenido_archivo || $enlace) { ?>
			<div class="dsn9-footer">

				<?php if ($contenido->contenido_archivo) { ?>
					<a href="/files/<?= $this->mediaFile($contenido->contenido_archivo) ?>" class="dsn9-dl" target="_blank"
						rel="noopener noreferrer">
						<i class="fas fa-download" aria-hidden="true"></i> Descargar
					</a>
				<?php } else { ?>
					<span></span>
				<?php } ?>

				<?php if ($enlace) { ?>
					<a href="<?= $enlace ?>" class="dsn9-cta"
						<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
						<?= $this->e($boton) ?>
					</a>
				<?php } ?>

			</div>
		<?php } ?>

	</div>
</div>
