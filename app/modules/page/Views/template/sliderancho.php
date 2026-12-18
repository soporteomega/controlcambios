<?php
/*
 * Slider — disenio 2 "Ancho completo" (contenido_tipo 8).
 *
 * Imagenes cuadradas del mismo tamaño, pegadas una al lado de la otra y de
 * borde a borde de la pantalla. Rompe el .container de seccion.php: ver la
 * regla .sliderAncho en disenios.css, que es donde vive todo el estilo.
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * Slick solo clona los items cuando hay MAS items que columnas visibles, y de
 * esos clones dependen el autoplay y el avance infinito: con 3 imagenes y 3
 * columnas el carrusel queda quieto. Por eso se duplica la lista cuando no
 * alcanza. Como se ven 3 consecutivos, nunca se repite una en pantalla.
 */
$sliderId        = 'sliderancho-' . (int) $columna->contenido_id;
$sliderColumnas  = 3;    // imagenes visibles en escritorio
$sliderVelocidad = 4000; // milisegundos entre transiciones del autoplay

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);

// Nunca mas columnas que imagenes: con una sola imagen y tres columnas, slick
// la pinta a un tercio del ancho y deja el resto en blanco, que en un disenio
// que se define por ir de borde a borde es justo lo que no se quiere.
if ($sliderTotal > 0 && $sliderTotal < $sliderColumnas) {
	$sliderColumnas = $sliderTotal;
}

if ($sliderTotal > 1 && $sliderTotal <= $sliderColumnas) {
	$sliderItems = array_merge($sliderItems, $sliderItems);
}
?>
<?php if (!empty($columna->contenido_descripcion)): ?>
	<div class="row">
		<div class="col-12 mb-3">
			<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
		</div>
	</div>
<?php endif; ?>

<?php if ($sliderTotal > 0): ?>
	<div id="<?= $sliderId ?>" class="sliderAncho" data-dsn-slider="<?= $this->e($sliderModo) ?>"
		data-dsn-slider-show="<?= (int) $sliderColumnas ?>"
		data-dsn-slider-speed="<?= (int) $sliderVelocidad ?>"
		data-dsn-slider-total="<?= (int) $sliderTotal ?>">

		<?php foreach ($sliderItems as $slider): ?>
			<?php
			$sliderEnlace = $this->href($slider->contenido_enlace);
			$sliderAlt    = $slider->contenido_titulo
				? $this->eText($slider->contenido_titulo)
				: 'Imagen del slider';
			?>
			<div class="itemSliderAncho">
				<?php if ($sliderEnlace !== ''): ?>
					<a href="<?= $sliderEnlace ?>"
						<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
						class="sliderAncho-link">
						<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
								alt="<?= $sliderAlt ?>" class="sliderAncho-image" loading="lazy"></picture>
					</a>
				<?php else: ?>
					<?php /* Sin enlace no se envuelve en un <a> vacio: seria clicable y no
					   llevaria a ningun lado. */ ?>
					<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
						<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
							alt="<?= $sliderAlt ?>" class="sliderAncho-image" loading="lazy"></picture>
				<?php endif; ?>
			</div>
		<?php endforeach; ?>

	</div>
<?php else: ?>
	<div class="slider-empty">
		<p>No hay imágenes para mostrar en este slider</p>
	</div>
<?php endif; ?>
