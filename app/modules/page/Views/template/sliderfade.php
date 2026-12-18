<?php
/*
 * Slider — disenio 3 "Una imagen a la vez" (contenido_tipo 8).
 *
 * El mas clasico: una sola imagen ocupando la columna, que cambia con un
 * fundido, y puntos de navegacion abajo. No recorta nada — en este disenio la
 * imagen es el contenido, asi que se muestra entera — y se queda dentro de la
 * columna elegida, a diferencia del disenio 2.
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * data-dsn-slider-total le dice a disenios.js cuantos items hay: con uno solo
 * apaga autoplay, flechas y puntos, que sin nada a donde ir sobran.
 */
$sliderId        = 'sliderfade-' . (int) $columna->contenido_id;
$sliderVelocidad = 5000; // milisegundos que queda cada imagen

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);
?>
<?php if (!empty($columna->contenido_descripcion)): ?>
	<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
<?php endif; ?>

<?php if ($sliderTotal > 0): ?>
	<div id="<?= $sliderId ?>" class="sliderFade" data-dsn-slider="<?= $this->e($sliderModo) ?>"
		data-dsn-slider-speed="<?= (int) $sliderVelocidad ?>"
		data-dsn-slider-total="<?= (int) $sliderTotal ?>">

		<?php foreach ($sliderItems as $slider): ?>
			<?php
			$sliderEnlace = $this->href($slider->contenido_enlace);
			$sliderAlt    = $slider->contenido_titulo
				? $this->eText($slider->contenido_titulo)
				: 'Imagen del slider';
			?>
			<div class="itemSliderFade">
				<?php if ($sliderEnlace !== ''): ?>
					<a href="<?= $sliderEnlace ?>"
						<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
						class="sliderFade-link">
						<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
								alt="<?= $sliderAlt ?>" class="sliderFade-image" loading="lazy"></picture>
					</a>
				<?php else: ?>
					<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
						<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
							alt="<?= $sliderAlt ?>" class="sliderFade-image" loading="lazy"></picture>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

	</div>
<?php else: ?>
	<div class="slider-empty">
		<p>No hay imágenes para mostrar en este slider</p>
	</div>
<?php endif; ?>
