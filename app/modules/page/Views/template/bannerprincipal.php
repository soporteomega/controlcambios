<div class="slider-principal">
  <div id="carouselprincipal<?= (int) $this->seccionbanner ?>" class="carousel slide" data-bs-ride="carousel">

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