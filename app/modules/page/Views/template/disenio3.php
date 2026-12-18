<?php
/*
 * Diseño 3 — Imagen arriba, texto abajo
 * Tarjeta vertical clasica.
 *
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> texto principal
 * contenido_imagen      -> imagen superior
 * contenido_fondo_color -> color de fondo de la caja
 * contenido_borde       -> 1 = borde redondeado, la imagen se recorta al radio
 * contenido_enlace      -> URL del boton
 * contenido_vermas      -> texto del boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 3".
 */

// Color de la caja: el propio; si no, el del carrusel que lo contiene.
$color = $contenido->contenido_fondo_color;
if (!$color && isset($colorfondo)) {
	$color = $colorfondo;
}
$color = $this->cssColor($color);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn dsn-superficie caja-contenido-simple design-three <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	<?php if ($color) { ?>style="--dsn-bg:<?= $color ?>"<?php } ?>>

	<?php if ($contenido->contenido_titulo_ver == 1) { ?>
		<h2><?= $this->richText($contenido->contenido_titulo) ?></h2>
	<?php } ?>

	<?php if ($contenido->contenido_imagen) { ?>
		<div class="imagen-contenido">
			<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
				<img src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
					alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
		</div>
	<?php } ?>

	<div>
		<div class="descripcion">
			<?= $this->richText($contenido->contenido_descripcion) ?>
		</div>

		<?php if ($enlace) { ?>
			<div>
				<a href="<?= $enlace ?>" class="btn btn-vermas"
					<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
					<?php if ($contenido->contenido_vermas) { ?>
						<?= $this->e($contenido->contenido_vermas) ?>
					<?php } else { ?>
						Ver Más
					<?php } ?>
				</a>
			</div>
		<?php } ?>
	</div>
</div>
