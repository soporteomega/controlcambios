<?php
/*
 * Diseño 15 — Paso numerado
 * Un paso de un proceso: numero, titulo y texto corto, sin caja. Pensado para
 * ir de a tres o cuatro en una fila ("Asi trabajamos").
 *
 * El numero no se carga: lo pone el CSS con un contador, en el orden en que
 * estan los contenidos. Reordenar en el administrador renumera solo, y no hay
 * un "03" escrito a mano que quede desfasado.
 *
 * No lleva borde ni fondo a proposito: al lado de una fila de tarjetas de
 * servicio (diseño 14) otra fila de tarjetas se leeria como mas de lo mismo.
 * Un paso es texto en secuencia, y lo separa una linea arriba.
 *
 * contenido_titulo      -> titulo del paso (requiere "Mostrar Titulo")
 * contenido_descripcion -> texto, 2 o 3 lineas
 *
 * El CSS esta en public/skins/page/css/disenios.css, en la seccion "DISEÑO 15".
 */
?>

<div class="dsn dsn15">
	<?php // El numero es solo el orden visual de algo que ya esta en orden en
		// el documento: no se lee en voz alta. ?>
	<span class="dsn15-numero" aria-hidden="true"></span>

	<?php if ($contenido->contenido_titulo_ver == 1 && $contenido->contenido_titulo) { ?>
		<h3 class="dsn15-titulo"><?= $this->richText($contenido->contenido_titulo) ?></h3>
	<?php } ?>

	<?php if ($contenido->contenido_descripcion) { ?>
		<div class="dsn15-texto"><?= $this->richText($contenido->contenido_descripcion) ?></div>
	<?php } ?>
</div>
