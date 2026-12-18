<?php
/*
 * Slider — disenio 6 "Imagen con panel de texto" (contenido_tipo 8).
 *
 * Cada pieza es una caja ancha partida en dos: la imagen a la izquierda y un
 * panel de color con el texto a la derecha, con el boton montado sobre el
 * borde de abajo. Es el formato de agenda o cartelera: la imagen vende y el
 * panel cuenta de que se trata.
 *
 * Variables que recibe de seccion.php:
 *   $columna        detalle del contenedor del slider
 *   $slidercontent  items del slider
 *   $sliderModo     valor de data-dsn-slider, lo resuelve el registro
 *
 * COLOR DEL PANEL
 * Cada pieza puede traer el suyo en su "Color Fondo"; si no tiene, usa el del
 * Slider; y si el Slider tampoco, el acento de la paleta. Como varia pieza por
 * pieza no puede ir en una regla comun: viaja como variable --dsn-panel-bg en
 * el style de cada caja, que ademas evita emitir un <style> por slide.
 *
 * COLOR DEL TEXTO
 * El template no le pone color al texto del panel: se elige desde el editor de
 * contenidos, con su herramienta de color, igual que cualquier otro texto del
 * sitio. Conviene tenerlo en cuenta con un panel oscuro — el texto hay que
 * pintarlo de claro desde el editor o no se va a leer.
 */
$sliderId = 'sliderpanel-' . (int) $columna->contenido_id;
$sliderVelocidad = 6000; // el panel tiene texto para leer: intervalo mas largo

$sliderItems = (!empty($slidercontent) && is_array($slidercontent)) ? $slidercontent : array();
$sliderTotal = count($sliderItems);

$sliderColorDefecto = $this->cssColor($columna->contenido_fondo_color);
?>
<?php if (!empty($columna->contenido_descripcion)): ?>
	<div class="slider-description"><?= $this->richText($columna->contenido_descripcion) ?></div>
<?php endif; ?>

<?php if ($sliderTotal > 0): ?>
	<div class="sliderPanel">
		<div id="<?= $sliderId ?>" class="sliderPanel-pista" data-dsn-slider="<?= $this->e($sliderModo) ?>"
			data-dsn-slider-speed="<?= (int) $sliderVelocidad ?>"
			data-dsn-slider-total="<?= (int) $sliderTotal ?>">

			<?php foreach ($sliderItems as $slider): ?>
				<?php
				$sliderEnlace = $this->href($slider->contenido_enlace);
				$sliderColor  = $this->cssColor($slider->contenido_fondo_color);
				if ($sliderColor === '') {
					$sliderColor = $sliderColorDefecto;
				}
				?>
				<div class="itemSliderPanel">
					<div class="sliderPanel-caja" <?php if ($sliderColor): ?>style="--dsn-panel-bg:<?= $sliderColor ?>"<?php endif; ?>>

						<?php if ($slider->contenido_imagen): ?>
							<div class="sliderPanel-img-wrap">
								<picture><?= $this->raw($this->fuenteMovil($slider->contenido_imagen_responsive)) ?>
									<img src="/images/<?= $this->mediaFile($slider->contenido_imagen) ?>"
										alt="<?= $this->eText($slider->contenido_titulo) ?>" class="sliderPanel-img"
										loading="lazy"></picture>
							</div>
						<?php endif; ?>

						<div class="sliderPanel-texto">
							<?php /* El titulo solo sale con "Mostrar Titulo" marcado. Sin el
							   check, el campo se sigue pudiendo usar como referencia
							   interna para reconocer la pieza en el listado del
							   administrador sin que salga en la pagina. */ ?>
							<?php if ($slider->contenido_titulo_ver == 1 && $slider->contenido_titulo): ?>
								<h3 class="sliderPanel-titulo"><?= $this->richText($slider->contenido_titulo) ?></h3>
							<?php endif; ?>
							<?php if ($slider->contenido_descripcion): ?>
								<div class="sliderPanel-desc"><?= $this->richText($slider->contenido_descripcion) ?></div>
							<?php endif; ?>
						</div>

						<?php /* Sin enlace no se dibuja el boton: seria clicable y no
						   llevaria a ningun lado. */ ?>
						<?php if ($sliderEnlace !== ''): ?>
							<a href="<?= $sliderEnlace ?>"
								<?= $slider->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
								class="sliderPanel-boton">
								<?= $slider->contenido_vermas ? $this->e($slider->contenido_vermas) : 'Ver Más' ?>
							</a>
						<?php endif; ?>

					</div>
				</div>
			<?php endforeach; ?>

		</div>
	</div>
<?php else: ?>
	<div class="slider-empty">
		<p>No hay piezas para mostrar en este slider</p>
	</div>
<?php endif; ?>
