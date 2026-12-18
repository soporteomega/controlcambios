<?php if (!empty($this->botonesFlotantes)) { ?>
    <!-- Los botones flotantes viven fuera del <main>, asi que no se reemplazan
         al navegar; ademas suelen apuntar a WhatsApp o a otro dominio.
         hx-boost="false" los deja como enlaces normales. -->
    <div class="floating-btn" hx-boost="false">
        <?php foreach ($this->botonesFlotantes as $key => $boton) { ?>
            <a href="<?= $this->href($boton->publicidad_enlace) ?>" <?php echo $boton->publicidad_tipo_enlace == 1 ? 'target="_blank" rel="noopener noreferrer" ' : '' ?>
                <?php $botonColor = $this->cssColor($boton->publicidad_color_fondo); ?><?php echo $botonColor ? 'style="--boton-flotante-tinte: ' . $botonColor . ';"' : '' ?>
                class="<?= $this->e($boton->publicidad_posicion) ?>" data-bs-toggle="tooltip" data-bs-placement="left"
                data-bs-title="<?= $this->eText($boton->publicidad_nombre) ?>">

                <?php if ($boton->publicidad_imagen) { ?>
                    <img src="/images/<?= $this->mediaFile($boton->publicidad_imagen) ?>" alt="<?= $this->eText($boton->publicidad_nombre) ?>">
                <?php } ?>

                <?php if ($boton->publicidad_texto_enlace) { ?>
                    <span><?= $this->e($boton->publicidad_texto_enlace) ?></span>
                <?php } ?>
            </a>
        <?php } ?>
    </div>
<?php } ?>
