<?php
/*
 * Diseño 13 — Hero dividido
 * Texto a la izquierda (eyebrow, titulo, bajada y dos botones), imagen a la
 * derecha. Es la cabecera de una pagina: va una sola vez, arriba de todo, y
 * su titulo es el <h1> de la pagina. Ver DESIGN.md, 5.3.
 *
 * contenido_introduccion -> eyebrow: el texto chico en mayusculas de arriba
 *                           ("Empresa de tecnologia"). Se imprime como texto
 *                           plano aunque el editor le de formato.
 * contenido_titulo       -> el <h1> (se muestra si "Mostrar Titulo" esta activo)
 * contenido_descripcion  -> la bajada, 2 o 3 lineas
 * contenido_imagen       -> la ilustracion de la derecha, proporcion 536x370
 * contenido_imagen_responsive -> la misma para movil (opcional)
 * contenido_enlace       -> URL del boton principal. Para un segundo boton,
 * contenido_vermas          las dos URLs y los dos textos separados por "|":
 *                             enlace  /page/contacto | /page/servicios
 *                             vermas  Hablemos de su proyecto | Ver servicios
 *                           El primero es la accion principal (lleno, con
 *                           flecha); el segundo, la secundaria (contorno).
 *
 * No hay un campo para el segundo boton en la tabla, y sumar una columna para
 * un solo diseño cambiaria el formulario de todos. El "|" es el mismo tipo de
 * convencion que ya usan el 9 ("#categoria") y el 10 (estrellas), y como
 * aquellas esta explicada en la ayuda del administrador.
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 13".
 */

$enlaces = array_map('trim', explode('|', (string) $contenido->contenido_enlace));
$textos = array_map('trim', explode('|', (string) $contenido->contenido_vermas));

// Cada boton necesita una URL que pase href(); el texto cae a uno por defecto.
$botones = array();
foreach (array(0, 1) as $i) {
	$url = isset($enlaces[$i]) ? $this->href($enlaces[$i]) : '';
	if ($url === '') {
		continue;
	}
	$texto = (isset($textos[$i]) && $textos[$i] !== '') ? $textos[$i] : ($i === 0 ? 'Ver más' : 'Conocer más');
	$botones[] = array('url' => $url, 'texto' => $texto, 'principal' => ($i === 0));
}

$eyebrow = $this->eText($contenido->contenido_introduccion);
$imagen = $this->mediaFile($contenido->contenido_imagen);
?>

<div class="dsn dsn13">

	<div class="dsn13-texto">

		<?php if ($eyebrow !== '') { ?>
			<p class="dsn13-eyebrow"><?= $eyebrow ?></p>
		<?php } ?>

		<?php if ($contenido->contenido_titulo_ver == 1 && $contenido->contenido_titulo) { ?>
			<h1 class="dsn13-titulo"><?= $this->richText($contenido->contenido_titulo) ?></h1>
		<?php } ?>

		<?php if ($contenido->contenido_descripcion) { ?>
			<div class="dsn13-bajada"><?= $this->richText($contenido->contenido_descripcion) ?></div>
		<?php } ?>

		<?php if ($botones) { ?>
			<div class="dsn13-botones">
				<?php foreach ($botones as $boton) { ?>
					<a href="<?= $boton['url'] ?>"
						class="btn btn-vermas <?= $boton['principal'] ? 'btn-vermas-principal' : 'btn-vermas-secundario' ?>"
						<?php if ($contenido->contenido_enlace_abrir == 1) { ?>target="_blank" rel="noopener noreferrer"<?php } ?>>
						<?= $this->e($boton['texto']) ?>
						<?php // La unica flecha del sitio (DESIGN.md, 1). ?>
						<?php if ($boton['principal']) { ?><i class="fas fa-arrow-right dsn13-flecha" aria-hidden="true"></i><?php } ?>
					</a>
				<?php } ?>
			</div>
		<?php } ?>

	</div>

	<?php if ($imagen !== '') { ?>
		<div class="dsn13-media">
			<picture><?= $this->raw($this->fuenteMovil($contenido->contenido_imagen_responsive)) ?>
				<?php // Sin loading="lazy": es lo primero que se ve, y diferirla
					// retrasa justo la imagen que define el primer pintado. ?>
				<img src="/images/<?= $imagen ?>" alt="" width="536" height="370"></picture>
		</div>
	<?php } ?>

</div>
