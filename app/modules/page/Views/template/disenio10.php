<?php
/*
 * Diseño 10 — Testimonial / Quote
 * Cita con comillas decorativas, estrellas, foto circular del autor y cargo.
 * Sirve para: testimonios de clientes, resenas, frases destacadas.
 *
 * contenido_descripcion -> el texto de la cita
 * contenido_titulo      -> nombre del autor (requiere "Mostrar Titulo")
 * contenido_imagen      -> foto del autor, circular
 * contenido_fondo_color -> color de acento y estrellas
 * contenido_borde       -> 1 = variante oscura
 * contenido_vermas      -> cargo del autor. Si es un numero del 1 al 5, se
 *                          muestran esas estrellas. Ej: "5"
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 10".
 */

// Color de acento. cssColor() descarta lo que no sea un color.
$acento = $this->cssColor($contenido->contenido_fondo_color);

// contenido_vermas puede ser un numero (estrellas) o un cargo.
$estrellas = 0;
$cargo = "";
$vermas = trim($contenido->contenido_vermas);
if ($vermas != "") {
	if (is_numeric($vermas) && $vermas >= 1 && $vermas <= 5) {
		$estrellas = (int) $vermas;
	} else {
		$cargo = $vermas;
	}
}
?>

<div class="dsn dsn-superficie dsn10 caja-contenido-simple design-ten <?php if ($contenido->contenido_borde == '1') { ?>dsn10-dark<?php } ?>"
	<?php if ($acento) { ?>style="--dsn-accent:<?= $acento ?>"<?php } ?>>


	<?php if ($estrellas > 0) { ?>
		<div class="dsn10-stars" aria-label="<?= $estrellas ?> de 5 estrellas">
			<?php for ($i = 1; $i <= 5; $i++) { ?>
				<i class="fas fa-star <?php if ($i > $estrellas) { ?>dsn10-star-empty<?php } ?>" aria-hidden="true"></i>
			<?php } ?>
		</div>
	<?php } ?>

	<?php if ($contenido->contenido_descripcion) { ?>
		<p class="dsn10-text"><?= $this->eText($contenido->contenido_descripcion) ?></p>
	<?php } ?>

	<?php if ($contenido->contenido_titulo_ver == 1) { ?>
		<div class="dsn10-author">

			<?php if ($contenido->contenido_imagen) { ?>
				<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
					<img class="dsn10-photo" src="/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>"
						alt="<?= $this->eText($contenido->contenido_titulo) ?>" loading="lazy"></picture>
			<?php } else { ?>
				<div class="dsn10-avatar" aria-hidden="true"><i class="fas fa-user"></i></div>
			<?php } ?>

			<div class="dsn10-info">
				<p class="dsn10-name"><?= $this->richText($contenido->contenido_titulo) ?></p>
				<?php if ($cargo) { ?>
					<p class="dsn10-role"><?= $this->e($cargo) ?></p>
				<?php } ?>
			</div>

		</div>
	<?php } ?>

</div>
