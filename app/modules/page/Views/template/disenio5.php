<?php
/*
 * Diseño 5 — Caja con imagen de fondo
 * Imagen de fondo con un panel de texto encima.
 *
 * contenido_titulo       -> titulo (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion  -> texto principal
 * contenido_imagen       -> imagen superior (opcional)
 * contenido_fondo_imagen -> imagen de fondo de la caja
 * contenido_fondo_color  -> color detras de la imagen
 * contenido_borde        -> 1 = borde redondeado
 * contenido_enlace       -> URL del boton
 * contenido_vermas       -> texto del boton
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 5".
 */

$color = $this->cssColor($contenido->contenido_fondo_color);

// La imagen de fondo solo se declara si existe. Antes se emitia siempre
// "background: url(/images/)", que dispara una peticion a la raiz de /images/
// en cada tarjeta sin imagen.
$fondo = $this->mediaFile($contenido->contenido_fondo_imagen);

$enlace = $this->href($contenido->contenido_enlace);
?>

<div class="dsn design-five <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>">

	<div class="dsn5-inner"
		style="<?php if ($color) { ?>--dsn-bg:<?= $color ?>;<?php } ?><?php if ($fondo) { ?>--dsn-bg-image:url('/images/<?= $fondo ?>')<?php } ?>">

		<?php if ($contenido->contenido_imagen) { ?>
			<div class="dsn5-topimg">
				<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
					<img src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
						alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
			</div>
		<?php } ?>

		<div class="dsn5-panel">

			<?php if ($contenido->contenido_titulo_ver == 1) { ?>
				<h2><?= $this->richText($contenido->contenido_titulo) ?></h2>
			<?php } ?>

			<div class="descripcion">
				<?= $this->richText($contenido->contenido_descripcion) ?>
			</div>

			<?php if ($enlace) { ?>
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
	</div>
</div>
