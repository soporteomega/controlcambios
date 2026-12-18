<?php
/*
 * Diseño 12 — Feature con Barra
 * Barra de acento a la izquierda, icono, titulo y descripcion.
 * Sirve para: listas de caracteristicas, ventajas, pasos de un proceso, FAQ.
 *
 * contenido_imagen      -> icono, se tine del color de acento (opcional)
 * contenido_fondo_color -> color de la barra y del icono
 * contenido_borde       -> 1 = variante "paso numerado". Toma el numero del
 *                          inicio del titulo. Ej: "1. Diagnostico"
 * contenido_titulo      -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion -> detalle
 * contenido_archivo     -> archivo descargable (opcional)
 * contenido_enlace      -> URL del enlace al pie
 * contenido_vermas      -> texto de ese enlace
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 12".
 */

// Color de acento. cssColor() descarta lo que no sea un color.
$acento = $this->cssColor($contenido->contenido_fondo_color);

$enlace = $this->href($contenido->contenido_enlace);

// Variante numerada: el numero sale del inicio del titulo.
$numero = "";
if ($contenido->contenido_borde == '1' && $contenido->contenido_titulo) {
	if (preg_match('/^(\d+)[.\)\-\s]/', $contenido->contenido_titulo, $partes)) {
		$numero = $partes[1];
	}
}
?>

<div class="dsn dsn-superficie dsn12 caja-contenido-simple design-twelve"
	<?php if ($acento) { ?>style="--dsn-accent:<?= $acento ?>"<?php } ?>>

	<div class="dsn12-inner">

		<?php if ($numero != "") { ?>
			<div class="dsn12-step-num" aria-hidden="true"><?= $this->e($numero) ?></div>
		<?php } else if ($contenido->contenido_imagen) { ?>
			<?php // Mascara y no <img>, mismo motivo que en el diseño 11. ?>
			<?php $iconoMovil = $this->mediaFile($contenido->contenido_imagen_responsive); ?>
			<div class="dsn12-icon-wrap" aria-hidden="true">
				<span class="dsn12-icon-img"
					style="--dsn-icono:url('/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>');<?php if ($iconoMovil) { ?>--dsn-icono-movil:url('/images/<?= $iconoMovil ?>')<?php } ?>"></span>
			</div>
		<?php } else { ?>
			<div class="dsn12-bullet" aria-hidden="true"></div>
		<?php } ?>

		<div class="dsn12-text">

			<?php if ($contenido->contenido_titulo_ver == 1) { ?>
				<h3 class="dsn12-title"><?= $this->richText($contenido->contenido_titulo) ?></h3>
			<?php } ?>

			<?php if ($contenido->contenido_descripcion) { ?>
				<div class="dsn12-desc"><?= $this->richText($contenido->contenido_descripcion) ?></div>
			<?php } ?>

			<?php if ($contenido->contenido_archivo || $enlace) { ?>
				<div class="dsn12-footer">

					<?php if ($contenido->contenido_archivo) { ?>
						<a href="/files/<?= $this->mediaFile($contenido->contenido_archivo) ?>" class="dsn12-dl" target="_blank"
							rel="noopener noreferrer">
							<i class="fas fa-download" aria-hidden="true"></i> Descargar
						</a>
					<?php } ?>

					<?php if ($enlace) { ?>
						<a href="<?= $enlace ?>" class="dsn12-cta"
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
</div>
