<?php
/*
 * Diseño 16 — Caso de cliente
 * Logo del cliente, su nombre y la lista de lo que se le hizo. Para una
 * grilla de clientes de a cuatro (ancho "col-sm-3").
 *
 * contenido_imagen       -> logo del cliente. Ocupa la cabecera de la
 *                           tarjeta, sobre blanco en los dos modos (los
 *                           logos vienen dibujados para fondo blanco), en
 *                           grises hasta que se pasa el mouse por la tarjeta.
 * contenido_titulo       -> nombre del cliente (requiere "Mostrar Titulo")
 * contenido_introduccion -> nota corta bajo el nombre, opcional ("En alianza").
 *                           Texto plano
 * contenido_descripcion  -> lo que se le hizo. Una lista con viñetas del
 *                           editor se ve como lista
 * contenido_enlace       -> URL opcional, por ejemplo el sitio del cliente:
 *                           el nombre pasa a ser el enlace
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 16".
 */

$logo = $this->mediaFile($contenido->contenido_imagen);
$nota = $this->eText($contenido->contenido_introduccion);
$enlace = $this->href($contenido->contenido_enlace);
?>

<article class="dsn dsn-superficie dsn16">

	<?php if ($logo !== '') { ?>
		<?php // alt vacio: el nombre del cliente esta escrito justo debajo, y un
			// lector de pantalla lo leeria dos veces. ?>
		<div class="dsn16-logo">
			<img src="/images/<?= $logo ?>" alt="" loading="lazy">
		</div>
	<?php } ?>

	<div class="dsn16-cuerpo">

	<?php if ($contenido->contenido_titulo_ver == 1 && $contenido->contenido_titulo) { ?>
		<h3 class="dsn16-titulo">
			<?php if ($enlace) { ?>
				<a href="<?= $enlace ?>"<?php if ($contenido->contenido_enlace_abrir == 1) { ?> target="_blank" rel="noopener noreferrer"<?php } ?>><?= $this->eText($contenido->contenido_titulo) ?></a>
			<?php } else { ?>
				<?= $this->richText($contenido->contenido_titulo) ?>
			<?php } ?>
		</h3>
	<?php } ?>

	<?php if ($nota !== '') { ?>
		<p class="dsn16-nota"><?= $nota ?></p>
	<?php } ?>

	<?php if ($contenido->contenido_descripcion) { ?>
		<div class="dsn16-texto"><?= $this->richText($contenido->contenido_descripcion) ?></div>
	<?php } ?>

	</div>

</article>
