<?php
/*
 * Diseño 1 — Texto con imagen a la derecha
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
// cssColor() descarta lo que no sea un color, porque el valor va dentro de un
// atributo style.
$color = $contenido->contenido_fondo_color;
if (!$color && isset($colorfondo)) {
	$color = $colorfondo;
}
$color = $this->cssColor($color);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn dsn-superficie caja-contenido-simple design-one" <?php if ($color) { ?>style="--dsn-bg:<?= $color ?>"<?php } ?>>

	<?php if ($contenido->contenido_titulo_ver == 1) { ?>
		<h2><?= $this->richText($contenido->contenido_titulo) ?></h2>
	<?php } ?>

	<div class="row">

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
				<?php // El href estaba escrito como href="" fijo: el boton se pintaba
				      // pero no llevaba a ningun lado. ?>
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

		<?php if ($contenido->contenido_imagen) { ?>
			<div class="col-12 col-lg-4">
				<div class="text-center imagen-lateral">
					<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
						<img src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
							alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
				</div>
			</div>
		<?php } ?>

	</div>
</div>
