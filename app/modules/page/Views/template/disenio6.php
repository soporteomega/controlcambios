<?php
/*
 * Diseño 6 — Tarjeta que abre un modal con mas detalle
 * La tarjeta muestra un adelanto (icono, titulo y un extracto corto); al
 * hacer clic se abre el contenido completo en una ventana modal.
 *
 * Pensado para contenido que no entra comodo en una tarjeta chica: una
 * pregunta frecuente larga, el detalle de un cargo, los terminos de una
 * promocion. La tarjeta engancha con poco texto, el modal tiene el espacio
 * para el resto.
 *
 * contenido_titulo      -> titulo, en la tarjeta y en el modal (requiere "Mostrar Titulo")
 * contenido_descripcion -> extracto en la tarjeta (2 lineas) y texto completo en el modal
 * contenido_imagen      -> imagen: miniatura en la tarjeta, a media pantalla en el modal (opcional)
 * contenido_fondo_color -> color de acento (icono, "Leer mas", borde con Diseño con Borde)
 * contenido_borde       -> 1 = borde solido en vez de punteado
 * contenido_enlace      -> URL del boton dentro del modal
 * contenido_vermas      -> texto de ese boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 6".
 */

$acento = $this->cssColor($contenido->contenido_fondo_color);
$enlace = $this->href($contenido->contenido_enlace);
$imagen = $this->mediaFile($contenido->contenido_imagen);
$imagenMovil = $this->fuenteMovil($contenido->contenido_imagen_responsive);

// Id del modal. Tiene que ser unico en la pagina: se arma con el id del contenido.
$modal = "dsn6-modal-" . (int) $contenido->contenido_id;
?>

<div class="dsn dsn-superficie dsn6 caja-contenido-simple design-six <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	<?php if ($acento) { ?>style="--dsn-accent:<?= $acento ?>"<?php } ?>>

	<button type="button" class="dsn6-trigger" data-bs-toggle="modal" data-bs-target="#<?= $modal ?>">

		<?php if ($imagen) { ?>
			<span class="dsn6-thumb">
				<picture><?= $this->raw($imagenMovil) ?>
					<img src="/images/<?= $imagen ?>" alt="" loading="lazy"></picture>
			</span>
		<?php } ?>

		<?php if ($contenido->contenido_titulo_ver == 1) { ?>
			<span class="dsn6-title"><?= $this->richText($contenido->contenido_titulo) ?></span>
		<?php } ?>

		<?php if ($contenido->contenido_descripcion) { ?>
			<span class="dsn6-preview dsn-clamp-2"><?= $this->eText($contenido->contenido_descripcion) ?></span>
		<?php } ?>

		<span class="dsn6-cta">
			Leer más
		</span>

	</button>

</div>

<div class="modal fade dsn6-modal" id="<?= $modal ?>" tabindex="-1" aria-labelledby="<?= $modal ?>-titulo"
	aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered modal-lg">
		<div class="modal-content <?php if ($imagen) { ?>dsn6-modal-con-imagen<?php } ?>">

			<button type="button" class="btn-close dsn6-modal-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>

			<?php if ($imagen) { ?>
				<div class="dsn6-modal-media">
					<picture><?= $this->raw($imagenMovil) ?>
						<img src="/images/<?= $imagen ?>" alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
				</div>
			<?php } ?>

			<div class="dsn6-modal-body">

				<?php if ($contenido->contenido_titulo_ver == 1) { ?>
					<h3 class="dsn6-modal-title" id="<?= $modal ?>-titulo">
						<?= $this->richText($contenido->contenido_titulo) ?>
					</h3>
				<?php } ?>

				<div class="descripcion">
					<?= $this->richText($contenido->contenido_descripcion) ?>
				</div>

				<?php if ($enlace) { ?>
					<div class="dsn6-modal-footer">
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
</div>
