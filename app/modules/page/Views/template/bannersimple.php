<?php
/*
 * Banner simple (contenido_tipo 1) — carrusel de banners de Bootstrap.
 *
 * Variables que recibe de contenedor.php:
 *   $contenedor    detalle del contenedor
 *   $rescontenido  array con 'detalle' y 'hijos'
 */
$bannerId    = 'banner-' . (int) $contenedor->contenido_id;
$bannerHijos = isset($rescontenido['hijos']) && is_array($rescontenido['hijos'])
	? $rescontenido['hijos']
	: array();

if (!$bannerHijos) {
	return;
}
?>
<div class="slider-simple">
	<div id="<?= $bannerId ?>" class="carousel slide" data-bs-ride="carousel">

		<?php if (count($bannerHijos) > 1): ?>
			<div class="carousel-indicators">
				<?php foreach ($bannerHijos as $key => $resbanner): ?>
					<button type="button" data-bs-target="#<?= $bannerId ?>" data-bs-slide-to="<?= (int) $key ?>"
						<?= $key === 0 ? 'class="active" aria-current="true"' : '' ?>
						aria-label="Slide <?= (int) $key + 1 ?>"></button>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="carousel-inner">
			<?php foreach ($bannerHijos as $key => $resbanner): ?>
				<?php
				$banner = $resbanner['detalle'];

				$bannerEnlace = $this->href($banner->contenido_enlace);
				$bannerBlank  = ($banner->contenido_enlace_abrir == 1);

				// El color del caption viajaba en un <style> acumulado arriba del
				// carrusel, con una regla por slide. Ahora va como custom property en
				// el propio caption.
				$bannerColor = $this->cssColor($banner->contenido_fondo_color);

				// El alt leia $banner->publicidad_titulo: una columna de la tabla de
				// publicidad, que no existe en la de contenido. El atributo salia
				// siempre vacio.
				$bannerAlt = $this->eText($banner->contenido_titulo);

				switch ((int) $banner->contenido_columna_alineacion) {
					case 2:  $bannerAlineacion = 'justify-content-center text-center'; break;
					case 3:  $bannerAlineacion = 'justify-content-end text-end';       break;
					default: $bannerAlineacion = 'justify-content-start text-start';
				}
				?>
				<div class="carousel-item<?= $key === 0 ? ' active' : '' ?>">
					<?php if ($bannerEnlace !== ''): ?>
						<a href="<?= $bannerEnlace ?>"
							<?= $bannerBlank ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
					<?php endif; ?>

					<img class="d-block w-100" src="/images/<?= $this->mediaFile($banner->contenido_fondo_imagen) ?>"
						alt="<?= $bannerAlt ?>"
						<?= $key === 0 ? '' : 'loading="lazy"' ?>>

					<div class="carousel-caption d-flex h-100 align-items-center <?= $bannerAlineacion ?>">
						<div class="<?= $banner->contenido_columna ? $this->e($banner->contenido_columna) : 'col-12' ?>">
							<div class="content-caption"
								<?php if ($bannerColor !== ''): ?>style="--dsn-bg:<?= $bannerColor ?>"<?php endif; ?>>
								<?php if ($banner->contenido_titulo_ver == 1 && $banner->contenido_titulo): ?>
									<h2><?= $this->richText($banner->contenido_titulo) ?></h2>
								<?php endif; ?>
								<div><?= $this->richText($banner->contenido_descripcion) ?></div>
							</div>
						</div>
					</div>

					<?php if ($bannerEnlace !== ''): ?>
						</a>
					<?php endif; ?>
				</div>
			<?php endforeach; ?>
		</div>

		<?php if (count($bannerHijos) > 1): ?>
			<button class="carousel-control-prev" type="button" data-bs-target="#<?= $bannerId ?>"
				data-bs-slide="prev">
				<span class="carousel-control-prev-icon" aria-hidden="true"></span>
				<span class="visually-hidden">Anterior</span>
			</button>
			<button class="carousel-control-next" type="button" data-bs-target="#<?= $bannerId ?>"
				data-bs-slide="next">
				<span class="carousel-control-next-icon" aria-hidden="true"></span>
				<span class="visually-hidden">Siguiente</span>
			</button>
		<?php endif; ?>
	</div>
</div>
