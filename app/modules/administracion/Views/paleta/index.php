<h1 class="titulo-principal"><i class="fas fa-palette"></i> <?php echo $this->titlesection; ?></h1>

<div class="container-fluid">
  <form class="text-left" method="post" action="<?php echo $this->routeform; ?>" id="form-paleta">
    <div class="content-dashboard">
      <input type="hidden" name="csrf" id="csrf" value="<?php echo $this->csrf ?>">
      <input type="hidden" name="csrf_section" id="csrf_section" value="<?php echo $this->csrf_section ?>">
      <?php // Lo lee updateAction para distinguir "guardar" de "restaurar". ?>
      <input type="hidden" name="accion" id="accion" value="guardar">

      <div class="alert alert-info paleta-intro">
        <i class="fas fa-circle-info"></i>
        Estos colores repintan todo el sitio publico: header, contenidos, botones y footer.
        Son dos juegos: el <b>modo claro</b>, que es como se ve el sitio por defecto, y el
        <b>modo oscuro</b>, que recibe el visitante cuyo sistema esta en oscuro o que aprieta
        el boton de la luna en el header. Los dos se guardan juntos con
        <b>Guardar Paleta</b>.
      </div>

      <?php
      /*
        Las dos pestañas. Son botones y no <input type="radio"> ni pestañas de
        Bootstrap: no forman parte de lo que se guarda (el POST siempre lleva los
        dos modos completos, esten visibles o no), solo eligen que juego de
        campos se muestra y con que modo se pinta la vista previa.
      */
      ?>
      <div class="paleta-modos" role="tablist" aria-label="Modo de color a editar">
        <?php foreach ($this->modos as $claveModo => $modo) { ?>
          <button type="button" class="paleta-modo-tab<?= $claveModo === 'claro' ? ' activo' : '' ?>"
            data-modo="<?= $this->e($claveModo) ?>" role="tab"
            aria-selected="<?= $claveModo === 'claro' ? 'true' : 'false' ?>">
            <i class="<?= $this->e($modo['icono']) ?>"></i>
            <?= $this->e($modo['titulo']) ?>
          </button>
        <?php } ?>
      </div>

      <div class="row">
        <div class="col-12 col-xl-7">
          <?php foreach ($this->modos as $claveModo => $modo) { ?>
            <?php // Los dos paneles estan siempre en el DOM: el oculto igual viaja
                  // en el POST, asi que se puede editar uno, cambiar de pestaña,
                  // editar el otro y guardar una sola vez. ?>
            <div class="paleta-panel" data-modo="<?= $this->e($claveModo) ?>"
              <?= $claveModo === 'claro' ? '' : 'hidden' ?>>
              <p class="paleta-panel-ayuda">
                <i class="<?= $this->e($modo['icono']) ?>"></i> <?= $this->e($modo['ayuda']) ?>
              </p>

              <?php foreach ($this->grupos as $claveGrupo => $grupo) { ?>
                <div class="paleta-grupo">
                  <h2>
                    <i class="<?= $this->e($grupo['grupo']['icono']) ?>"></i>
                    <?= $this->e($grupo['grupo']['titulo']) ?>
                  </h2>
                  <p class="paleta-grupo-ayuda"><?= $this->e($grupo['grupo']['ayuda']) ?></p>

                  <div class="row">
                    <?php foreach ($grupo['colores'] as $clave => $color) { ?>
                      <?php
                      $valor = $this->valores[$claveModo][$clave];
                      $defecto = Page_Model_Paleta_Registry::defecto($clave, $claveModo);
                      // El nombre del campo lleva el modo adelante ("claro_acento"),
                      // que es lo que espera leer el controlador.
                      $campo = Page_Model_Paleta_Registry::campo($clave, $claveModo);
                      ?>
                      <div class="col-12 col-md-6 form-group">
                        <label for="<?= $this->e($campo) ?>" class="control-label">
                          <?= $this->e($color['etiqueta']) ?>
                        </label>
                        <?php
                        /*
                          Dos campos para un solo color. El <input type="color"> abre
                          el selector del sistema y siempre devuelve #rrggbb, que es
                          justo el unico formato que acepta el guardado; el de texto
                          esta al lado para pegar un hexadecimal de una marca sin
                          tener que cazarlo en la rueda. El que viaja en el POST es
                          el de texto, y los dos se mantienen sincronizados.

                          No se usa bootstrap-colorpicker como en publicidad: el
                          <input type="color"> nativo ya hace lo mismo y esta
                          pantalla se ahorra cargar la libreria entera.
                        */
                        ?>
                        <label class="input-group">
                          <div class="input-group-prepend">
                            <input type="color" class="paleta-swatch" value="<?= $this->e($valor) ?>"
                              aria-label="Selector de color para <?= $this->e($color['etiqueta']) ?>">
                          </div>
                          <?php // data-defecto lo usa el boton "volver al original" de cada
                                // color, y es el del modo de este panel. ?>
                          <input type="text" class="form-control paleta-input" name="<?= $this->e($campo) ?>"
                            id="<?= $this->e($campo) ?>" value="<?= $this->e($valor) ?>"
                            data-var="<?= $this->e($color['var']) ?>"
                            data-clave="<?= $this->e($clave) ?>"
                            data-defecto="<?= $this->e($defecto) ?>"
                            pattern="#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})" autocomplete="off" spellcheck="false">
                          <div class="input-group-append">
                            <button type="button" class="btn paleta-reset" title="Volver al color original">
                              <i class="fas fa-rotate-left"></i>
                            </button>
                          </div>
                        </label>
                        <div class="help-block"><?= $this->e($color['ayuda']) ?></div>
                      </div>
                    <?php } ?>
                  </div>
                </div>
              <?php } ?>
            </div>
          <?php } ?>
        </div>

        <?php
        /*
          La muestra. Es HTML corriente pintado con las mismas variables que usa
          el sitio, no un iframe ni una captura: las variables se escriben sobre
          este contenedor, asi que lo que se ve aca es literalmente lo que va a
          hacer el :root del sitio publico. Muestra el modo de la pestaña
          abierta.
        */
        ?>
        <div class="col-12 col-xl-5">
          <div class="paleta-preview-wrap">
            <h2>
              <i class="fas fa-eye"></i> Vista previa
              <span class="paleta-preview-modo" id="paleta-preview-modo">Modo claro</span>
            </h2>

            <div id="paleta-preview" class="paleta-preview">
              <div class="pv-header">
                <span class="pv-marca">Sitio Web</span>
                <span class="pv-menu">
                  <span class="pv-menu-item pv-activo">Inicio</span>
                  <span class="pv-menu-item">Servicios</span>
                  <span class="pv-menu-item">Contacto</span>
                </span>
              </div>

              <div class="pv-cuerpo">
                <h3 class="pv-titulo">Un titulo de seccion</h3>
                <p class="pv-parrafo">
                  Asi se ve un parrafo del contenido, con
                  <a href="#" class="pv-enlace" onclick="return false;">un enlace</a> en el medio.
                </p>

                <div class="pv-card">
                  <span class="pv-etiqueta">Etiqueta</span>
                  <h4 class="pv-card-titulo">Titulo de la caja</h4>
                  <p class="pv-parrafo">Texto de la tarjeta, mas corto.</p>
                  <p class="pv-tenue">Dato secundario</p>
                  <span class="pv-boton">Ver mas</span>
                </div>
              </div>

              <div class="pv-footer">
                <span>&copy; Todos los derechos reservados</span>
                <span class="pv-footer-enlace">contacto@sitio.com</span>
              </div>
            </div>

            <div class="paleta-acciones">
              <button type="submit" class="btn btn-primary">
                <i class="fas fa-floppy-disk"></i> Guardar Paleta
              </button>
              <?php // No es un submit distinto: updateAction mira el campo "accion". ?>
              <button type="button" class="btn btn-outline-secondary" id="paleta-restaurar">
                <i class="fas fa-rotate-left"></i> Restaurar colores originales
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </form>
</div>

<?php // Esta pantalla no carga ninguna libreria: usa <input type="color"> nativo
      // y paleta.js, que es vanilla. Ver el comentario del campo mas arriba. ?>
<script src="/skins/administracion/js/paleta.js?v=2"></script>
