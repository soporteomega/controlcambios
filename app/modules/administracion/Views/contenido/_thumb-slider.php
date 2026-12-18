<?php
/*
 * Miniatura dibujada con CSS de cada disenio de slider.
 *
 * Mismo criterio que _thumb-disenio.php: no es una captura sino un esquema
 * (bloques y lineas) que sirve para reconocer la forma de un vistazo, y que no
 * envejece cuando cambia el template.
 *
 * Recibe $sliderId del foreach de manage.php. Las clases rdth-* viven en el
 * skin de administracion (css/contenido.css).
 */
?>
<span class="rdth-preview rdth-sld<?= (int) $sliderId ?>" aria-hidden="true">
	<?php switch ((int) $sliderId):

		// -------- 1: columnas --------
		case 1: ?>
			<span class="rdth-sldc-img"></span>
			<span class="rdth-sldc-img"></span>
			<span class="rdth-sldc-img"></span>
			<span class="rdth-sldc-img"></span>
		<?php break;

		// -------- 2: ancho completo --------
		case 2: ?>
			<span class="rdth-slda-img"></span>
			<span class="rdth-slda-img"></span>
			<span class="rdth-slda-img"></span>
		<?php break;

		// -------- 3: una imagen a la vez --------
		case 3: ?>
			<span class="rdth-sldf-img"></span>
			<span class="rdth-sldf-dots">
				<span></span><span class="on"></span><span></span>
			</span>
		<?php break;

		// -------- 4: imagen con miniaturas --------
		case 4: ?>
			<span class="rdth-sldm-big"></span>
			<span class="rdth-sldm-thumbs">
				<span></span><span class="on"></span><span></span><span></span>
			</span>
		<?php break;

		// -------- 5: marquesina continua --------
		case 5: ?>
			<span class="rdth-sldq-row">
				<span></span><span></span><span></span><span></span><span></span>
			</span>
		<?php break;

		// -------- 6: imagen con panel de texto --------
		case 6: ?>
			<span class="rdth-sldp-img"></span>
			<span class="rdth-sldp-panel">
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-line rdth-line-sub rdth-line-short"></span>
			</span>
			<span class="rdth-sldp-btn"></span>
		<?php break;

	endswitch; ?>
</span>
