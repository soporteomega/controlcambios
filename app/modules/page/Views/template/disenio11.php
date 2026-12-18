<?php
/*
 * Diseño 11 — Numero / Estadistica
 * Numero grande centrado con etiqueta debajo. El contador se anima al entrar
 * en pantalla; de eso se encarga public/skins/page/js/disenios.js leyendo el
 * atributo data-dsn-count.
 * Sirve para: "Sobre Nosotros", logros, metricas, indicadores.
 *
 * contenido_titulo      -> el numero a mostrar. Admite prefijo y sufijo:
 *                          "$ 500", "98 %", "15+" (requiere "Mostrar Titulo")
 * contenido_descripcion -> etiqueta debajo del numero
 * contenido_imagen      -> icono, se tine del color de acento
 * contenido_fondo_color -> color de acento del numero y el icono
 * contenido_borde       -> 1 = fondo con degradado suave
 * contenido_enlace      -> URL. Sin texto de boton, toda la tarjeta es clicable
 * contenido_vermas      -> texto del boton (opcional)
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 11".
 */

// Color de acento. cssColor() descarta lo que no sea un color.
$acento = $this->cssColor($contenido->contenido_fondo_color);

$enlace = $this->href($contenido->contenido_enlace);

// Se separa el numero del texto para poder animarlo.
// Ej: "500+" -> prefijo="", numero=500, sufijo="+"
//     "$ 1.200" -> prefijo="$ ", numero=1200, sufijo=""
$titulo = trim(html_entity_decode(strip_tags($contenido->contenido_titulo), ENT_QUOTES, 'UTF-8'));
$numero = 0;
$prefijo = "";
$sufijo = "";
if (preg_match('/^(.*?)(\d[\d.,]*)(.*)$/', $titulo, $partes)) {
	$prefijo = $partes[1];
	$numero = (int) str_replace(array(".", ","), "", $partes[2]);
	$sufijo = $partes[3];
} else {
	$prefijo = $titulo; // texto puro, sin numero que animar
}

// Si hay enlace pero no texto de boton, toda la tarjeta es el enlace.
$etiqueta = ($enlace && !$contenido->contenido_vermas) ? "a" : "div";
?>

<<?= $etiqueta ?> class="dsn dsn-superficie dsn11 caja-contenido-simple design-eleven <?php if ($contenido->contenido_borde == '1') { ?>dsn-borde<?php } ?>"
	<?php if ($acento) { ?>style="--dsn-accent:<?= $acento ?>"<?php } ?>
	<?php if ($etiqueta == "a") { ?>href="<?= $enlace ?>"<?php } ?>
	<?php if ($etiqueta == "a" && $contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>
	<?php if ($numero > 0) { ?>data-dsn-count="<?= $numero ?>" data-dsn-count-locale="es"<?php } ?>>

	<?php if ($contenido->contenido_imagen) { ?>
		<?php // El icono va como mascara y no como <img>: asi toma el color de
			// acento sea cual sea el color del archivo que subio el editor (antes
			// se lo invertia a blanco, que solo servia sobre el bloque solido).
			// mediaFile() ya deja pasar solo un nombre de archivo, que es lo que
			// hace seguro interpolarlo dentro de url(). ?>
		<?php $iconoMovil = $this->mediaFile($contenido->contenido_imagen_responsive); ?>
		<div class="dsn11-icon-wrap" aria-hidden="true">
			<span class="dsn11-icon-img"
				style="--dsn-icono:url('/images/<?= $this->mediaFile($contenido->contenido_imagen) ?>');<?php if ($iconoMovil) { ?>--dsn-icono-movil:url('/images/<?= $iconoMovil ?>')<?php } ?>"></span>
		</div>
	<?php } ?>

	<?php if ($contenido->contenido_titulo_ver == 1) { ?>
		<?php if ($numero > 0) { ?>
			<span class="dsn11-number" aria-label="<?= $this->e($titulo) ?>">
				<?= $this->e($prefijo) ?><span class="dsn11-count">0</span><?= $this->e($sufijo) ?>
			</span>
		<?php } else { ?>
			<span class="dsn11-number"><?= $this->e($titulo) ?></span>
		<?php } ?>
	<?php } ?>

	<?php if ($contenido->contenido_descripcion) { ?>
		<div class="dsn11-label"><?= $this->eText($contenido->contenido_descripcion) ?></div>
	<?php } ?>

	<?php if ($enlace && $contenido->contenido_vermas) { ?>
		<a href="<?= $enlace ?>" class="dsn11-cta"
			<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
			<?= $this->e($contenido->contenido_vermas) ?>
		</a>
	<?php } ?>

</<?= $etiqueta ?>>
