<?php
/*
 * Slider — disenio 1 "Columnas" (contenido_tipo 8).
 *
 * Varias imagenes a la vez en fila, avanzando de a una. Es como se venian
 * pintando todos los sliders antes de que hubiera disenios para elegir, asi
 * que tambien es el que recibe a los que tengan guardado un valor que no
 * corresponde a ningun disenio (ver Page_Model_Slider_Registry::normalizar).
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * La configuracion de Slick no viaja en un <script> por slider: se declara
 * como atributos data- y la lee disenios.js, que inicializa todos los sliders
 * de la pagina de una sola pasada.
 *
 * Para cambiar la cantidad de columnas o la velocidad, editar los valores de
 * $sliderColumnas / $sliderVelocidad de abajo.
 */
$sliderId        = 'slider-' . (int) $columna->contenido_id;
$sliderColumnas  = 4;    // columnas visibles en escritorio
$sliderVelocidad = 2000; // milisegundos entre transiciones del autoplay

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);

// Nunca mas columnas que imagenes: slick reparte el ancho entre slidesToShow
// aunque no tenga con que llenarlas, asi que un slider de dos imagenes con
// cuatro columnas las pintaba a un cuarto del ancho y dejaba media fila vacia.
if ($sliderTotal > 0 && $sliderTotal < $sliderColumnas) {
	$sliderColumnas = $sliderTotal;
}
?>
<div class="row">
	<?php if (!empty($columna->contenido_descripcion)): ?>
		<div class="col-12 mb-3">
			<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
		</div>
	<?php endif; ?>

	<div class="col-12">
		<div id="<?= $sliderId ?>" class="sliderCont w-100" data-dsn-slider="<?= $this->e($sliderModo) ?>"
			data-dsn-slider-show="<?= (int) $sliderColumnas ?>"
			data-dsn-slider-speed="<?= (int) $sliderVelocidad ?>"
			data-dsn-slider-total="<?= (int) $sliderTotal ?>">

			<?php if ($sliderTotal > 0): ?>
				<?php foreach ($sliderItems as $slider): ?>
					<?php
					$sliderEnlace = $this->href($slider->contenido_enlace);
					$sliderAlt    = $slider->contenido_titulo
						? $this->eText($slider->contenido_titulo)
						: 'Imagen del slider';
					?>
					<div class="itemSlider">
						<?php if ($sliderEnlace !== ''): ?>
							<a href="<?= $sliderEnlace ?>"
								<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
								class="slider-link">
								<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
									<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
										alt="<?= $sliderAlt ?>" class="slider-image" loading="lazy"></picture>
							</a>
						<?php else: ?>
							<?php /* Sin enlace no se envuelve en un <a> vacio: antes el item
							   era clicable y no llevaba a ningun lado. */ ?>
							<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
								<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
									alt="<?= $sliderAlt ?>" class="slider-image" loading="lazy"></picture>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			<?php else: ?>
				<div class="slider-empty">
					<p>No hay imágenes para mostrar en este slider</p>
				</div>
			<?php endif; ?>

		</div>
	</div>
</div>
