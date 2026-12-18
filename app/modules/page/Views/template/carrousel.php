<?php
/*
 * Carrousel horizontal (contenido_tipo 6).
 *
 * Variables que llegan de seccion.php:
 *   $columna       fila del contenedor del carrusel
 *   $carrousel     items del carrusel
 *   $disenio_ruta  template con el que se pinta cada item
 *
 * $colorfondo es el color del contenedor: los disenios lo usan cuando el item
 * no trae uno propio.
 */
$colorfondo = $columna->contenido_fondo_color;
?>

<?php if ($disenio_ruta && $carrousel) { ?>
	<div class="carouselsection">

		<div class="left_scroll caja-control" role="button" tabindex="0" aria-label="Anterior">
			<i class="fas fa-chevron-circle-left fa-2x" aria-hidden="true"></i>
		</div>

		<div class="carousel_inner">
			<ul>
				<?php foreach ($carrousel as $contenido) { ?>
					<li>
						<?php include($disenio_ruta); ?>
					</li>
				<?php } ?>
			</ul>
		</div>

		<div class="right_scroll caja-control" role="button" tabindex="0" aria-label="Siguiente">
			<i class="fas fa-chevron-circle-right fa-2x" aria-hidden="true"></i>
		</div>

	</div>
<?php } ?>
