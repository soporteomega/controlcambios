<?php
/*
 * Acordeon (contenido_tipo 7).
 *
 * Variables que recibe de seccion.php:
 *   $columna          detalle del contenedor del acordeon
 *   $acordioncontent  items del acordeon
 */
$acordionId = 'acordion-' . (int) $columna->contenido_id;
?>
<div class="accordion" id="<?= $acordionId ?>">
	<?php foreach ($acordioncontent as $key => $acordion): ?>
		<?php
		$acordionItem   = 'acordion-item-' . (int) $acordion->contenido_id;
		$acordionAbierto = ($key === 0);
		$acordionEnlace  = $this->href($acordion->contenido_enlace);
		?>
		<div class="accordion-item">
			<h2 class="accordion-header" id="<?= $acordionItem ?>-header">
				<?php /* Era un div con data-parent (Bootstrap 4). En Bootstrap 5 el
				   atributo es data-bs-parent y va en el panel, no en la cabecera: sin
				   eso los paneles no se cierran entre si. */ ?>
				<button class="accordion-button<?= $acordionAbierto ? '' : ' collapsed' ?>" type="button"
					data-bs-toggle="collapse" data-bs-target="#<?= $acordionItem ?>"
					aria-expanded="<?= $acordionAbierto ? 'true' : 'false' ?>"
					aria-controls="<?= $acordionItem ?>">
					<?php if ($acordion->contenido_imagen): ?>
						<picture><?= $this->raw($this->fuenteMovil($acordion->contenido_imagen_responsive)) ?>
							<img src="/images/<?= $this->mediaFile($acordion->contenido_imagen) ?>" class="acordion-img" alt=""
								loading="lazy"></picture>
					<?php endif; ?>
					<?= $this->richText($acordion->contenido_titulo) ?>
				</button>
			</h2>

			<div id="<?= $acordionItem ?>" class="accordion-collapse collapse<?= $acordionAbierto ? ' show' : '' ?>"
				aria-labelledby="<?= $acordionItem ?>-header" data-bs-parent="#<?= $acordionId ?>">
				<div class="accordion-body">
					<div class="descripcion">
						<?= $this->richText($acordion->contenido_descripcion) ?>
					</div>

					<?php if ($acordionEnlace !== ''): ?>
						<?php /* Faltaba el echo dentro del href: el enlace salia vacio. */ ?>
						<div class="mt-2">
							<a href="<?= $acordionEnlace ?>"
								<?= $acordion->contenido_enlace_abrir == 1 ? 'target="_blank" rel="noopener noreferrer"' : '' ?>
								class="btn btn-vermas">
								<?= $acordion->contenido_vermas ? $this->e($acordion->contenido_vermas) : 'Ver Más' ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</div>
	<?php endforeach; ?>
</div>
