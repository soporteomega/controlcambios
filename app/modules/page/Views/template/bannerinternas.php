<?php
/*
 * Banner de paginas internas (tabla publicidad, una seccion por pagina).
 *
 * Sin banners cargados no se pinta nada. La franja mide entre 220 y 400px por
 * CSS (--banner-internas-alto), asi que un carrusel sin items dejaba un hueco
 * en blanco arriba de la pagina. Mismo criterio que bannersimple.php.
 */
if (empty($this->banners)) {
  return;
}
?>
<div class="slider-internas">
  <div id="carouselprincipal<?= (int) $this->seccionbanner ?>" class="carousel slide position-relative"
    data-bs-ride="carousel">

    <div class="carousel-inner">
      <?php foreach ($this->banners as $key => $banner) { ?>
        <div class="carousel-item <?php if ($key == 0) { ?>active <?php } ?>">
          <a href="<?= $this->href($banner->publicidad_enlace) ?>" <?php if ($banner->publicidad_tipo_enlace == 1) { ?>
              target="blank" rel="noopener noreferrer" <?php } ?>>
            <?php if ($this->id_youtube($banner->publicidad_video) != false) { ?>
              <div class="fondo-video-youtube">
                <div class="banner-video-youtube" id="videobanner<?= (int) $banner->publicidad_id ?> "
                  data-video="<?= $this->e($this->id_youtube($banner->publicidad_video)) ?>"></div>
              </div>
            <?php } else { ?>

              <div class="fondo-imagen d-none d-sm-flex justify-content-center align-items-center">
                <img src="/images/<?= $this->mediaFile($banner->publicidad_imagen) ?>" alt="">

              </div>

              <div class="fondo-imagen-responsive d-sm-none d-flex justify-content-center align-items-center">
                <img src="/images/<?= $this->mediaFile($banner->publicidad_imagenresponsive) ?>" alt="">

              </div>

            <?php } ?>
          </a>
        </div>
      <?php } ?>
    </div>

    <!-- Indicadores de slides -->
    <?php if (count($this->banners) > 1) { ?>
      <div class="carousel-indicators">
        <?php foreach ($this->banners as $key => $banner) { ?>
          <button type="button" data-bs-target="#carouselprincipal<?= (int) $this->seccionbanner ?>"
            data-bs-slide-to="<?= (int) $key ?>" <?php if ($key == 0) { ?>class="active" aria-current="true" <?php } ?>
            aria-label="Slide <?= (int) $key + 1 ?>"></button>
        <?php } ?>
      </div>
    <?php } ?>

    <!-- Controles de navegación -->
    <?php if (count($this->banners) > 1) { ?>
      <button type="button" class="carousel-control-prev"
        data-bs-target="#carouselprincipal<?= (int) $this->seccionbanner ?>" data-bs-slide="prev">
        <span class="carousel-control-prev-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Previous</span>
      </button>
      <button type="button" class="carousel-control-next"
        data-bs-target="#carouselprincipal<?= (int) $this->seccionbanner ?>" data-bs-slide="next">
        <span class="carousel-control-next-icon" aria-hidden="true"></span>
        <span class="visually-hidden">Next</span>
      </button>
    <?php } ?>
  </div>
</div>