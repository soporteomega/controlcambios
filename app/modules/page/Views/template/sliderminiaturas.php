<?php
/*
 * Slider — disenio 4 "Imagen con miniaturas" (contenido_tipo 8).
 *
 * Imagen grande arriba y una tira de miniaturas abajo. Al hacer clic en una
 * miniatura cambia la grande, y al avanzar la grande la tira sigue el paso.
 * Es el formato de ficha de producto o galeria: sirve cuando el visitante
 * quiere ir a una imagen puntual en vez de esperar a que pase sola.
 *
 * Son dos carruseles atados con asNavFor; el vinculo lo arma disenios.js, que
 * llega a la tira por data-dsn-slider-tira. Aca solo se emite el markup.
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * La tira solo se dibuja con mas de una imagen: con una sola no hay a donde
 * saltar y quedaria una miniatura suelta debajo de su propia foto.
 */
$sliderId    = 'sliderminiaturas-' . (int) $columna->contenido_id;
$sliderTira  = 'sliderminiaturas-tira-' . (int) $columna->contenido_id;
$sliderThumbs = 5; // miniaturas visibles a la vez en escritorio

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);
?>
<?php if (!empty($columna->contenido_descripcion)): ?>
	<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
<?php endif; ?>

<?php if ($sliderTotal > 0): ?>
	<div class="sliderMin">

		<div id="<?= $sliderId ?>" class="sliderMin-principal" data-dsn-slider="<?= $this->e($sliderModo) ?>"
			data-dsn-slider-total="<?= (int) $sliderTotal ?>"
			<?php if ($sliderTotal > 1): ?>data-dsn-slider-tira="#<?= $sliderTira ?>"<?php endif; ?>>

			<?php foreach ($sliderItems as $slider): ?>
				<?php
				$sliderEnlace = $this->href($slider->contenido_enlace);
				$sliderAlt    = $slider->contenido_titulo
					? $this->eText($slider->contenido_titulo)
					: 'Imagen del slider';
				?>
				<div class="itemSliderMin">
					<?php if ($sliderEnlace !== ''): ?>
						<a href="<?= $sliderEnlace ?>"
							<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
							class="sliderMin-link">
							<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
								<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
									alt="<?= $sliderAlt ?>" class="sliderMin-image" loading="lazy"></picture>
						</a>
					<?php else: ?>
						<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
								alt="<?= $sliderAlt ?>" class="sliderMin-image" loading="lazy"></picture>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>

		</div>

		<?php if ($sliderTotal > 1): ?>
			<?php /* La tira no lleva data-dsn-slider: la inicializa el slider grande
			   al resolver su data-dsn-slider-tira. Si la iniciara la pasada
			   general, el orden entre los dos no estaria garantizado y asNavFor
			   necesita que la tira ya sea un slider. */ ?>
			<div id="<?= $sliderTira ?>" class="sliderMin-tira" data-dsn-slider-show="<?= (int) $sliderThumbs ?>">
				<?php foreach ($sliderItems as $slider): ?>
					<?php /* aria-hidden y alt vacio: la miniatura repite la imagen de
					   arriba, asi que para un lector de pantalla es ruido. */ ?>
					<div class="itemSliderMinThumb">
						<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
								alt="" aria-hidden="true" class="sliderMin-thumb" loading="lazy"></picture>
					</div>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

	</div>
<?php else: ?>
	<div class="slider-empty">
		<p>No hay imágenes para mostrar en este slider</p>
	</div>
<?php endif; ?>
