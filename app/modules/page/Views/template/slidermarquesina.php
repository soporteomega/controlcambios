<?php
/*
 * Slider — disenio 5 "Marquesina continua" (contenido_tipo 8).
 *
 * Cinta de imagenes chicas que se desplaza sola, sin pausas ni saltos y sin
 * flechas. Es el formato clasico de logos: alianzas, patrocinadores o medios.
 * No compite con el contenido de la seccion, lo acompaña.
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * Slick solo clona los items cuando hay MAS items que columnas visibles, y sin
 * clones no hay desplazamiento continuo: la cinta queda quieta. Por eso se
 * repite la lista hasta superar ese minimo. Como es una cinta de logos, que
 * una marca aparezca dos veces en la vuelta no molesta.
 *
 * El color de fondo de la cinta sale del "Color Fondo" del Slider. Va como
 * variable en el style del contenedor y no como regla suelta: cssColor()
 * descarta lo que no sea un color, que es lo unico que evita que el valor
 * cierre el atributo e inyecte CSS.
 */
$sliderId    = 'slidermarquesina-' . (int) $columna->contenido_id;
$sliderLogos = 6; // logos visibles a la vez en escritorio

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);
if ($sliderTotal > 0 && $sliderTotal <= $sliderLogos) {
	$vueltas = (int) ceil(($sliderLogos + 1) / $sliderTotal);
	$original = $sliderItems;
	for ($v = 1; $v < $vueltas; $v++) {
		$sliderItems = array_merge($sliderItems, $original);
	}
}

$sliderFondo = $this->cssColor($columna->contenido_fondo_color);
?>
<?php if (!empty($columna->contenido_descripcion)): ?>
	<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
<?php endif; ?>

<?php if ($sliderTotal > 0): ?>
	<div class="sliderMarq" <?php if ($sliderFondo): ?>style="--dsn-marq-bg:<?= $sliderFondo ?>"<?php endif; ?>>
		<div id="<?= $sliderId ?>" class="sliderMarq-cinta" data-dsn-slider="<?= $this->e($sliderModo) ?>"
			data-dsn-slider-show="<?= (int) $sliderLogos ?>">

			<?php foreach ($sliderItems as $slider): ?>
				<?php
				$sliderEnlace = $this->href($slider->contenido_enlace);
				$sliderAlt    = $slider->contenido_titulo
					? $this->eText($slider->contenido_titulo)
					: 'Logo';
				?>
				<div class="itemSliderMarq">
					<?php if ($sliderEnlace !== ''): ?>
						<a href="<?= $sliderEnlace ?>"
							<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
							class="sliderMarq-link">
							<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
								<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
									alt="<?= $sliderAlt ?>" class="sliderMarq-image" loading="lazy"></picture>
						</a>
					<?php else: ?>
						<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
								alt="<?= $sliderAlt ?>" class="sliderMarq-image" loading="lazy"></picture>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

		</div>
	</div>
<?php else: ?>
	<div class="slider-empty">
		<p>No hay imágenes para mostrar en esta marquesina</p>
	</div>
<?php endif; ?>
