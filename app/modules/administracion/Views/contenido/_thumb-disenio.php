<?php
/*
 * Miniatura dibujada con CSS para los disenios que no tienen PNG.
 *
 * Recibe $disenioId del foreach de manage.php. Cada rama pinta un esquema del
 * layout: no es una captura, es una abstraccion (bloques y lineas) que sirve
 * para que el editor reconozca la forma de un vistazo.
 *
 * Las clases rdth-* viven en el skin de administracion.
 */
?>
<span class="rdth-preview rdth-d<?= (int) $disenioId ?>" aria-hidden="true">
	<?php switch ((int) $disenioId):

		// -------- 5: caja con imagen de fondo --------
		case 5: ?>
			<span class="rdth-bgbox">
				<span class="rdth-panel">
					<span class="rdth-line rdth-line-title"></span>
					<span class="rdth-line rdth-line-sub"></span>
				</span>
			</span>
		<?php break;

		// -------- 6: boton que abre modal --------
		case 6: ?>
			<span class="rdth-modal-trigger">
				<span class="rdth-btn"></span>
			</span>
			<span class="rdth-modal-ghost">
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-sub"></span>
			</span>
		<?php break;

		// -------- 7: hero con overlay --------
		case 7: ?>
			<span class="rdth-h-img"></span>
			<span class="rdth-h-overlay"></span>
			<span class="rdth-h-text">
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-pill"></span>
			</span>
		<?php break;

		// -------- 8: split media --------
		case 8: ?>
			<span class="rdth-s-img"></span>
			<span class="rdth-s-body">
				<span class="rdth-s-bar"></span>
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-line rdth-line-sub rdth-line-short"></span>
			</span>
		<?php break;

		// -------- 9: card blog / noticia --------
		case 9: ?>
			<span class="rdth-b-img">
				<span class="rdth-b-badge"></span>
			</span>
			<span class="rdth-b-body">
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-line rdth-line-sub rdth-line-short"></span>
			</span>
		<?php break;

		// -------- 10: testimonial / quote --------
		case 10: ?>
			<span class="rdth-q-mark">&ldquo;</span>
			<span class="rdth-q-stars">&#9733;&#9733;&#9733;&#9733;&#9733;</span>
			<span class="rdth-line rdth-line-sub"></span>
			<span class="rdth-line rdth-line-sub rdth-line-short"></span>
			<span class="rdth-q-author">
				<span class="rdth-q-avatar"></span>
				<span class="rdth-line rdth-line-title rdth-line-author"></span>
			</span>
		<?php break;

		// -------- 11: numero / estadistica --------
		case 11: ?>
			<span class="rdth-st-icon"></span>
			<span class="rdth-st-num">500<span class="rdth-st-plus">+</span></span>
			<span class="rdth-line rdth-line-sub rdth-line-centered"></span>
		<?php break;

		// -------- 12: feature con barra --------
		case 12: ?>
			<span class="rdth-f-bar"></span>
			<span class="rdth-f-inner">
				<span class="rdth-f-icon"></span>
				<span class="rdth-f-text">
					<span class="rdth-line rdth-line-title"></span>
					<span class="rdth-line rdth-line-sub"></span>
					<span class="rdth-line rdth-line-sub rdth-line-short"></span>
				</span>
			</span>
		<?php break;

		// -------- 13: hero dividido --------
		case 13: ?>
			<span class="rdth-hd-text">
				<span class="rdth-line rdth-line-sub rdth-line-short"></span>
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-hd-btns">
					<span class="rdth-pill"></span>
					<span class="rdth-pill rdth-pill-ghost"></span>
				</span>
			</span>
			<span class="rdth-hd-img"></span>
		<?php break;

		// -------- 14: tarjeta de servicio --------
		case 14: ?>
			<span class="rdth-sv-icon"></span>
			<span class="rdth-line rdth-line-title"></span>
			<span class="rdth-line rdth-line-sub"></span>
			<span class="rdth-line rdth-line-sub rdth-line-short"></span>
		<?php break;

		// -------- 15: paso numerado --------
		case 15: ?>
			<span class="rdth-ps-num">01</span>
			<span class="rdth-line rdth-line-title"></span>
			<span class="rdth-line rdth-line-sub"></span>
			<span class="rdth-line rdth-line-sub rdth-line-short"></span>
		<?php break;

		// -------- 16: caso de cliente --------
		case 16: ?>
			<span class="rdth-cs-logo"></span>
			<span class="rdth-line rdth-line-title rdth-line-short"></span>
			<span class="rdth-cs-item"></span>
			<span class="rdth-cs-item"></span>
			<span class="rdth-cs-item"></span>
		<?php break;

		// -------- 17: formulario de contacto --------
		case 17: ?>
			<span class="rdth-ct-datos">
				<span class="rdth-line"></span>
				<span class="rdth-line rdth-line-short"></span>
			</span>
			<span class="rdth-ct-form">
				<span class="rdth-ct-campo"></span>
				<span class="rdth-ct-campo"></span>
				<span class="rdth-ct-campo rdth-ct-area"></span>
				<span class="rdth-pill"></span>
			</span>
		<?php break;

		// -------- generico --------
		default: ?>
			<span class="rdth-g-body">
				<span class="rdth-line rdth-line-title"></span>
				<span class="rdth-line rdth-line-sub"></span>
				<span class="rdth-line rdth-line-sub rdth-line-short"></span>
			</span>
		<?php break;

	endswitch; ?>
</span>
