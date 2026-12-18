<div class="banner-principal">
  <?= $this->raw($this->banner) ?>
</div>
<div class="contenido">
  <?= ($this->contenido) ?>
</div>
<?php if ($this->popUp->publicidad_estado == 1) { ?>

  <script>
    // Esta vista tambien llega por htmx (navegacion sin recarga), y en ese caso
    // el documento ya termino de cargar hace rato: DOMContentLoaded no se
    // vuelve a disparar y el popUp no aparecia nunca. Se abre directamente si
    // el documento ya esta listo, y solo se espera al evento en la carga real.
    (function () {
      function abrirPopUp() {
        const popUp = document.getElementById("popUp");
        if (popUp && typeof bootstrap !== "undefined") {
          bootstrap.Modal.getOrCreateInstance(popUp).show();
        }
      }

      if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", abrirPopUp);
      } else {
        abrirPopUp();
      }
    })();
  </script>

  <div class="modal fade" id="popUp" tabindex="-1" aria-labelledby="popUpLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content" style=" border: none;
    background-color: transparent;">
        <button type="button" class="btn-close ms-auto" data-bs-dismiss="modal" aria-label="Close"
          style="filter: invert(1);"></button>
        <div class="modal-body">
          <?php if ($this->popUp->publicidad_video != "") { ?>
            <div class="fondo-video-youtube">
              <div class="banner-video-youtube" id="videobanner<?= (int) $this->popUp->publicidad_id ?> "
                data-video="<?= $this->e($this->id_youtube($this->popUp->publicidad_video)) ?>"></div>
            </div>
          <?php } ?>
          <?php if ($this->popUp->publicidad_imagen != "") { ?>
            <?php if ($this->popUp->publicidad_enlace != "") { ?> <a href="<?= $this->href($this->popUp->publicidad_enlace) ?>"
                <?php if ($this->popUp->publicidad_tipo_enlace == 1) {
                  echo "target='_blank' rel='noopener noreferrer'";
                } ?>> <?php } ?><img
                class="w-100 img-fluid d-none d-md-block img-popUp"
                src="/images/<?= $this->mediaFile($this->popUp->publicidad_imagen) ?>"
                alt="Imagen popUp <?= $this->eText($this->popUp->publicidad_nombre) ?>">
              <img class="w-100 img-fluid d-block d-md-none" src="/images/<?= $this->mediaFile($this->popUp->publicidad_imagenresponsive) ?>"
                alt="Imagen popUp <?= $this->eText($this->popUp->publicidad_nombre) ?>">
              <?php if ($this->popUp->publicidad_enlace != "") { ?>
              </a>
            <?php } ?>
          <?php } ?>
        </div>
      </div>
    </div>
  </div>
<?php } ?>