<?php
/*
 * Diseño 2 — Texto con imagen a la izquierda
 * Igual que el 1 pero con la imagen del otro lado.
 *
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> texto principal
 * contenido_imagen      -> imagen lateral (opcional)
 * contenido_archivo     -> archivo descargable (opcional)
 * contenido_fondo_color -> color de fondo de la caja
 * contenido_enlace      -> URL del boton
 * contenido_vermas      -> texto del boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 1 y 2".
 */

// Color de la caja: el propio; si no, el del carrusel que lo contiene.
$color = $contenido->contenido_fondo_color;
if (!$color && isset($colorfondo)) {
	$color = $colorfondo;
}
$color = $this->cssColor($color);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn dsn-superficie caja-contenido-simple design-two" <?php if ($color) { ?>style="--dsn-bg:<?= $color ?>"<?php } ?>>

	<?php if ($contenido->contenido_titulo_ver == 1) { ?>
		<h2><?= $this->richText($contenido->contenido_titulo) ?></h2>
	<?php } ?>

	<div class="row">

		<?php if ($contenido->contenido_imagen) { ?>
			<div class="col-12 col-lg-4">
				<div class="text-center imagen-lateral">
					<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
						<img src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
							alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
				</div>
			</div>
		<?php } ?>

		<div class="col-12 <?php if ($contenido->contenido_imagen) { ?>col-lg-8<?php } ?>">

			<div class="descripcion">
				<?= $this->richText($contenido->contenido_descripcion) ?>
			</div>

			<?php if ($contenido->contenido_archivo) { ?>
				<div class="archivo">
					<a href="/files/<?= $this->mediaFile($contenido->contenido_archivo) ?>" target="_blank" rel="noopener noreferrer">
						Descargar Archivo <i class="fas fa-download" aria-hidden="true"></i>
					</a>
				</div>
			<?php } ?>

			<?php if ($enlace) { ?>
				<?php // La condicion era "if ($contenido_enlace)": una variable suelta
				      // que no existe, no la propiedad del objeto. El boton no se
				      // pintaba nunca. Y su href estaba ademas fijo en "". ?>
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
</div>
