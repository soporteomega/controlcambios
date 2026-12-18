<h1 class="titulo-principal"><i class="fas fa-cogs"></i> <?php echo $this->titlesection; ?></h1>
<div class="container-fluid">
  <form class="text-left" enctype="multipart/form-data" method="post" action="<?php echo $this->routeform;?>"
    data-bs-toggle="validator">
    <div class="content-dashboard">
      <input type="hidden" name="csrf" id="csrf" value="<?php echo $this->csrf ?>">
      <input type="hidden" name="csrf_section" id="csrf_section" value="<?php echo $this->csrf_section ?>">
      <?php if ($this->content->contenido_id) { ?>
      <input type="hidden" name="id" id="id" value="<?= Core_Model_IdCrypt::encrypt($this->content->contenido_id); ?>" />
      <?php }?>
      <?php
				if($this->content->contenido_padre) {
					$padre = $this->content->contenido_padre;
					$padreToken = Core_Model_IdCrypt::encrypt($padre);
				} else {
					$padreToken = $this->padre;
					$padre = Core_Model_IdCrypt::decrypt($this->padre);
					if ($padre === null) { $padre = 0; }
				}
				if($this->content->contenido_tipo) { $tipo = $this->content->contenido_tipo; } else { $tipo = $this->tipo; }
				if($this->content->contenido_seccion) { $seccion = $this->content->contenido_seccion; } else { $seccion = $this->seccion; }
			 ?>
      <div class="row g-3 align-items-end form-grid">
        <div class="col-12">
          <h2 class="content-title">
            Tipo de Contenido
          </h2>
        </div>
        <input type="hidden" name="contenido_padre"
          value="<?php echo $padreToken;  ?>">
        <div class="col-12 col-md-4 col-lg-2 form-group">
          <label class="control-label">Activar Contenido</label>
  
          <input type="checkbox" name="contenido_estado" value="1" class="form-control switch-form"
            <?php if ($this->getObjectVariable($this->content, 'contenido_estado') == 1) { echo "checked";} ?>></input>
          <div class="help-block with-errors"></div>
        </div>
        <?php if($padre == 0 || $padre == ''){ ?>
        <?php /*
          Opcion del menu del header.

          Solo para contenedores de nivel raiz: son los unicos que se pintan
          dentro de un <section id="...">, que es el destino del ancla.
          El bloque .bloque-menu lo muestra y lo esconde main.js segun el tipo
          elegido (2 y 3), y el texto corto se habilita con el check.

          Que el menu use estas opciones o no lo decide MENU_MODO en
          app/bootstrap.php: con 'paginas' el check se guarda igual pero el
          header sigue armandose solo con las paginas del panel.
        */ ?>
        <div class="col-12 col-md-6 col-lg-3 form-group bloque-menu"
          <?php if( $tipo != 2 && $tipo != 3 ){ ?> style="display: none;" <?php } ?>>
          <label class="control-label">Mostrar en el menú</label>
          <input type="checkbox" name="contenido_menu" id="contenido_menu" value="1"
            class="form-control switch-form"
            <?php if ($this->getObjectVariable($this->content, 'contenido_menu') == 1) { echo "checked";} ?>></input>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 col-md-6 col-lg-3 form-group bloque-menu"
          <?php if( $tipo != 2 && $tipo != 3 ){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_menu_titulo" class="control-label">Texto del menú</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono fondo-azul"><i class="fas fa-bars"></i></span>
            </div>
            <input type="text" name="contenido_menu_titulo" id="contenido_menu_titulo" class="form-control"
              maxlength="60" placeholder="Servicios"
              value="<?= $this->e($this->getObjectVariable($this->content, 'contenido_menu_titulo')) ?>">
          </label>
          <div class="help-block with-errors">Corto. Vacío usa el título de la sección.</div>
        </div>
        <?php
          // El ancla es el id del <section> y el destino del enlace, asi que se
          // muestra tal como se va a ver en la barra de direcciones: con el #
          // adelante, fijo, fuera del campo. Lo que se escribe es lo que va
          // despues.
          //
          // Se ofrece aunque el contenido no salga en el menu: un ancla legible
          // sirve igual para enlazar la seccion desde un boton o desde afuera.
          $anclaActual = $this->getObjectVariable($this->content, 'contenido_ancla');
          $anclaPorDefecto = $this->content->contenido_id
            ? 'seccion-' . (int) $this->content->contenido_id
            : 'seccion-<id>';
        ?>
        <div class="col-12 col-md-6 col-lg-3 form-group bloque-menu"
          <?php if( $tipo != 2 && $tipo != 3 ){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_ancla" class="control-label">Ancla de la sección</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono fondo-morado">#</span>
            </div>
            <input type="text" name="contenido_ancla" id="contenido_ancla" class="form-control"
              maxlength="60" placeholder="nosotros" value="<?= $this->e($anclaActual) ?>">
          </label>
          <div class="help-block with-errors">
            Minúsculas, números y guiones. Vacío usa <?= $this->e($anclaPorDefecto) ?>.
          </div>
        </div>
        <div class="col-12 col-md-6 col-lg-3 form-group">
          <label class="control-label">Sección</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-cafe "><i class="far fa-list-alt"></i></span>
            </div>
            <select class="form-control" name="contenido_seccion" id="contenido_seccion" required>
              <option value="">Seleccione...</option>
              <?php foreach ($this->list_contenido_seccion AS $key => $value ){?>
              <option
                <?php if($this->getObjectVariable($this->content,"contenido_seccion") == $key ){ echo "selected"; }?>
                value="<?php echo $key; ?>" /> <?= $value; ?></option>
              <?php } ?>
            </select>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <?php } else { ?>
        <input type="hidden" name="contenido_seccion" id="contenido_seccion" value="<?= $this->e($seccion) ?>">
        <?php } ?>
        <?php if($this->mostrartipos == 1 || $padre == 0 || $padre == '' ){ ?>
        <div class="col-12 col-md-6 col-lg-3 form-group">
          <label class="control-label">Tipo</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-verde "><i class="far fa-list-alt"></i></span>
            </div>


            <select class="form-control" name="contenido_tipo" id="contenido_tipo" required
              onchange="aparecercolumna();">
              <option value="">Seleccione...</option>
              <?php foreach ($this->list_contenido_tipo AS $key => $value ){?>
              <option <?php if($this->getObjectVariable($this->content,"contenido_tipo") == $key ){ echo "selected"; }?>
                value="<?php echo $key; ?>" /> <?= $value; ?></option>
              <?php } ?>
            </select>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <?php } else { ?>
        <input type="hidden" name="contenido_tipo" id="contenido_tipo" value="<?= $this->e($tipo) ?>">
        <?php } ?>
        <div class="col-12 col-md-6 col-lg-3 form-group">
          <label for="contenido_fecha" class="control-label">Fecha</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-morado "><i class="fas fa-calendar-alt"></i></span>
            </div>
            <input type="text"
              value="<?php if($this->content->contenido_fecha){ echo $this->content->contenido_fecha; } else { echo date('Y-m-d'); } ?>"
              name="contenido_fecha" id="contenido_fecha" class="form-control" data-provide="datepicker"
              data-date-format="yyyy-mm-dd" data-date-language="es" readonly>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <div
          class="col-12 col-md-6 col-lg-4 <?php if($this->content->contenido_padre==0){ ?>d-none <?php } ?> form-group si-banner si-seccion no-contenido  si-carrousel no-acordion no-contenido2"
          <?php if( $tipo != 1 && $tipo != 2  && $tipo != 6 ){ ?> style="display: none;" <?php } ?>>
          <label class="control-label">Diseño Columnas</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-verde "><i class="fas fa-arrows-alt-h"></i></span>
            </div>
            <select class="form-control" name="contenido_columna_espacios">
              <option value="">Seleccione...</option>
              <?php foreach ($this->list_contenido_columna_espacios AS $key => $value ){?>
              <option
                <?php if($this->getObjectVariable($this->content,"contenido_columna_espacios") == $key ){ echo "selected"; }?>
                value="<?php echo $key; ?>" /> <?= $value; ?></option>
              <?php } ?>
            </select>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <div
          class="col-12 col-md-6 col-lg-4 form-group no-banner no-carrousel no-acordion si-seccion"
          <?php if( $tipo != 2 && $tipo != 4){ ?> style="display: none;" <?php } ?>>
          <label class="control-label ">Alineación</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-verde "><i class="fas fa-align-center"></i></span>
            </div>
            <select class="form-control" name="contenido_columna_alineacion">
              <option value="">Seleccione...</option>
              <?php foreach ($this->list_contenido_columna_alineacion AS $key => $value ){?>
              <option
                <?php if($this->getObjectVariable($this->content,"contenido_columna_alineacion") == $key ){ echo "selected"; }?>
                value="<?php echo $key; ?>" /> <?= $value; ?></option>
              <?php } ?>
            </select>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 mt-4 no-start <?php if($this->content->contenido_padre==0){ ?>d-none <?php } ?> no-colum">
          <h2 class="content-title">
            Diseño
          </h2>
        </div>
        <?php if( ($tipo != 4) || $this->contentpadre->contenido_tipo == 2 ){ ?>
        <div class="col-12 <?php if($this->content->contenido_padre==0){ ?>d-none <?php } ?> form-group no-colum">
          <label for="contenido_columna" class="control-label">Columna</label>
          <div class="row">
            <div class="col-6 col-md-4 col-lg-2">
              <label class="radio-col">
                <input type="radio" value="col-sm-12" <?php if($this->content->contenido_columna == 'col-sm-12'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna12.png">
                </span>
              </label>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
              <label class="radio-col">
                <input type="radio" value="col-sm-6" <?php if($this->content->contenido_columna == 'col-sm-6'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna6.png">
                </span>
              </label>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
              <label class="radio-col">
                <input type="radio" value="col-sm-4" <?php if($this->content->contenido_columna == 'col-sm-4'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna4.png">
                </span>
              </label>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
              <label class="radio-col">
                <input type="radio" value="col-sm-3" <?php if($this->content->contenido_columna == 'col-sm-3'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna3.png">
                </span>
              </label>
            </div>
            <div class="col-6 col-md-4 col-lg-2 no-carrousel2 ">
              <label class="radio-col">
                <input type="radio" value="col-sm-8" <?php if($this->content->contenido_columna == 'col-sm-8'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna8.png">
                </span>
              </label>
            </div>
            <div class="col-6 col-md-4 col-lg-2 no-carrousel2 ">
              <label class="radio-col">
                <input type="radio" value="col-sm-9" <?php if($this->content->contenido_columna == 'col-sm-9'){ ?>
                  checked <?php } ?> name="contenido_columna" id="contenido_columna" class="form-control">
                <span>
                  <img src="/skins/administracion/images/columna9.png">
                </span>
              </label>
            </div>
          </div>
          <div class="help-block with-errors"></div>
        </div>
        <?php } ?>
        <?php if( $tipo == 5 || $tipo == 6 || $this->contentpadre->contenido_tipo == 2  ){ ?>
        <div class="col-12 col-lg-9 form-group no-banner no-seccion si-carrousel no-acordion si-contenido2 no-slider"
          <?php if( ($tipo != 2 && $tipo != 4 && $tipo != 5 && $tipo != 6 ) || $tipo == 0 ){ ?> style="display: none;"
          <?php } ?>>
          <label for="contenido_disenio" class="control-label">Diseño del Contenido</label>

          <?php
          /*
           * Las tarjetas se generan desde Page_Model_Disenio_Registry, que es la
           * misma lista que usa el front para decidir que template incluir.
           *
           * Antes estaban escritas a mano, una por una, y por eso el diseño 6
           * quedo fuera: se podia renderizar pero no elegir. Ahora agregar un
           * diseño al registro lo hace aparecer aca solo.
           */
          $disenioActual = $this->getObjectVariable($this->content, 'contenido_disenio');
          ?>

          <div class="row g-2">
            <?php foreach ($this->list_contenido_disenio as $disenioId => $disenio): ?>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="radio-disenio-thumb" title="<?= $this->e($disenio['descripcion']) ?>">
                  <input type="radio" name="contenido_disenio" value="<?= (int) $disenioId; ?>"
                    class="form-control" <?php if ($disenioActual == $disenioId) { echo 'checked'; } ?>>
                  <span class="rdth-box">
                    <?php if ($disenio['thumb'] === 'imagen'): ?>
                      <span class="rdth-preview rdth-img">
                        <img src="/skins/administracion/images/<?= $this->e($disenio['thumb_src']) ?>" alt="">
                      </span>
                    <?php else: ?>
                      <?php include(APP_PATH . 'modules/administracion/Views/contenido/_thumb-disenio.php'); ?>
                    <?php endif; ?>
                    <span class="rdth-label"><?= (int) $disenioId; ?> · <?= $this->e($disenio['nombre']) ?></span>
                    <span class="rdth-desc"><?= $this->e($disenio['descripcion']) ?></span>
                  </span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>

          <?php
          /*
           * Ayuda contextual: que significa cada campo en el diseño elegido. El
           * mismo campo cambia de sentido segun el diseño (en el 11
           * contenido_titulo es "el numero"; en el 10 contenido_vermas puede ser
           * el cargo del autor o la cantidad de estrellas), y hasta ahora eso
           * solo estaba documentado en un comentario dentro del template.
           */
          ?>
          <div class="disenio-ayuda mt-3">
            <?php foreach ($this->list_contenido_disenio as $disenioId => $disenio): ?>
              <div class="disenio-ayuda-panel" data-disenio="<?= (int) $disenioId; ?>"
                <?php if ($disenioActual != $disenioId) { echo 'hidden'; } ?>>
                <strong><?= $this->e($disenio['nombre']) ?></strong>
                <ul>
                  <?php foreach ($disenio['campos'] as $campo => $sentido): ?>
                    <li><code><?= $this->e(str_replace('contenido_', '', $campo)) ?></code> — <?= $this->e($sentido) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 col-lg-3 form-group no-banner si-carrousel no-acordion si-contenido2 no-slider"
          <?php if(isset($tipo) == false || ($tipo != 2 && $tipo != 4  && $tipo != 6 ) ){ ?> style="display: none;"
          <?php } ?>>
          <label class="control-label">Diseño con Borde</label>
          <input type="checkbox" class="switch-form" name="contenido_borde" value="1"
            <?php if ($this->getObjectVariable($this->content, 'contenido_borde') == 1) { echo "checked";} ?>></input>
          <div class="help-block with-errors"></div>
        </div>
        <?php } ?>
        <?php /*
         * Diseño del Slider (tipo 8). Es una lista aparte de la de diseños de
         * contenido: se guardan los dos en contenido_disenio, pero un slider
         * nunca usa un diseño de contenido ni al reves.
         *
         * El campo se manda como contenido_disenio_slider y el controlador
         * elige cual leer segun el tipo. Los dos grupos no pueden compartir el
         * name: el navegador admite un solo marcado por grupo y el ultimo
         * checked del documento le gana al anterior, con lo que elegir el
         * diseño del slider quedaria a merced del orden del HTML.
         *
         * El bloque se imprime siempre que el padre sea un contenedor —que es
         * donde puede existir un slider— y arranca oculto: main.js lo muestra
         * cuando el select de Tipo queda en Slider.
         */ ?>
        <?php if( $tipo == 8 || $this->contentpadre->contenido_tipo == 2 ){ ?>
        <?php
          /*
           * Diseño marcado. normalizar() manda al diseño por defecto cualquier
           * valor que no sea de esta lista: los sliders creados antes de que
           * existiera el selector quedaron con lo que hubiera del grupo de
           * radios de contenido, que para ellos no significa nada.
           */
          $disenioSliderActual = Page_Model_Slider_Registry::normalizar(
            $this->getObjectVariable($this->content, 'contenido_disenio')
          );
        ?>
        <div class="col-12 form-group si-slider" <?php if( $tipo != 8 ){ ?> style="display: none;" <?php } ?>>
          <label class="control-label">Diseño del Slider</label>

          <div class="row g-2">
            <?php foreach ($this->list_contenido_disenio_slider as $sliderId => $slider): ?>
              <div class="col-6 col-md-4 col-lg-3">
                <label class="radio-disenio-thumb" title="<?= $this->e($slider['descripcion']) ?>">
                  <input type="radio" name="contenido_disenio_slider" value="<?= (int) $sliderId; ?>"
                    class="form-control" <?php if ($disenioSliderActual == $sliderId) { echo 'checked'; } ?>>
                  <span class="rdth-box">
                    <?php include(APP_PATH . 'modules/administracion/Views/contenido/_thumb-slider.php'); ?>
                    <span class="rdth-label"><?= (int) $sliderId; ?> · <?= $this->e($slider['nombre']) ?></span>
                    <span class="rdth-desc"><?= $this->e($slider['descripcion']) ?></span>
                  </span>
                </label>
              </div>
            <?php endforeach; ?>
          </div>

          <?php /* Ayuda contextual: que campo de cada imagen usa el diseño
             elegido. Solo el de panel usa titulo, descripcion, color y boton;
             en los demas lo unico que se pinta es la imagen, y saberlo evita
             cargar textos que nunca van a salir. */ ?>
          <div class="disenio-slider-ayuda mt-3">
            <?php foreach ($this->list_contenido_disenio_slider as $sliderId => $slider): ?>
              <div class="disenio-ayuda-panel" data-disenio="<?= (int) $sliderId; ?>"
                <?php if ($disenioSliderActual != $sliderId) { echo 'hidden'; } ?>>
                <strong><?= $this->e($slider['nombre']) ?></strong>
                <ul>
                  <?php foreach ($slider['campos'] as $campo => $sentido): ?>
                    <li><code><?= $this->e(str_replace('contenido_', '', $campo)) ?></code> — <?= $this->e($sentido) ?></li>
                  <?php endforeach; ?>
                </ul>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="help-block with-errors"></div>
        </div>
        <?php } ?>
        <div class="col-12 mt-4 no-start">
          <h2 class="content-title">
            Información del contenido
          </h2>
        </div>
        <div class="col-12 col-lg-9 form-group no-start">
          <label for="contenido_titulo" class="control-label">Título</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-rojo-claro "><i class="fas fa-pencil-alt"></i></span>
            </div>
            <input type="text" value="<?= $this->e($this->content->contenido_titulo) ?>" name="contenido_titulo"
              id="contenido_titulo" class="form-control">
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 col-lg-3 form-group no-banner  si-seccion si-contenido no-carrousel no-acordion si-contenido2"
          <?php if($tipo == 1 || $tipo == 6 || $tipo == 7  || $tipo == 0 ){ ?> style="display: none;" <?php } ?>>
          <label class="control-label">Mostrar Título</label>
          <input type="checkbox" name="contenido_titulo_ver" value="1" class="form-control switch-form "
            <?php if ($this->getObjectVariable($this->content, 'contenido_titulo_ver') == 1) { echo "checked";} ?>></input>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 form-group no-banner si-seccion si-contenido no-carrousel  no-acordion  si-contenido2"
          <?php if($tipo == 1 || $tipo == 4 || $tipo == 6 || $tipo == 7  || $tipo == 0){ ?> style="display: none;"
          <?php } ?>>
          <label for="contenido_imagen">Imagen</label>
          <input type="file" name="contenido_imagen" id="contenido_imagen" class="form-control  file-image"
            data-buttonName="btn-primary" accept="image/gif, image/jpg, image/jpeg, image/png">
          <div class="help-block with-errors"></div>
          <?php if($this->content->contenido_imagen) { ?>
          <div id="imagen_contenido_imagen">
            <img src="/images/<?= $this->mediaFile($this->content->contenido_imagen) ?>" class="img-thumbnail thumbnail-administrator" />
            <div><button class="btn btn-danger btn-sm" type="button"
                onclick="eliminarImagen('contenido_imagen','<?php echo $this->route."/deleteimage"; ?>')"><i
                  class="glyphicon glyphicon-remove"></i> Eliminar Imagen</button></div>
          </div>
          <?php } ?>
        </div>
        <?php
        /*
         * Version movil de la imagen. Si esta cargada, los templates la usan
         * hasta 767.98px en lugar de la normal; si no, no cambia nada.
         */
        ?>
        <div class="col-12 form-group no-banner si-seccion si-contenido no-carrousel no-acordion si-contenido2"
          <?php if($tipo == 1 || $tipo == 4 || $tipo == 6 || $tipo == 7 || $tipo == 0){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_imagen_responsive">Imagen para m&oacute;vil (opcional)</label>
          <input type="file" name="contenido_imagen_responsive" id="contenido_imagen_responsive"
            class="form-control  file-image" data-buttonName="btn-primary"
            accept="image/gif, image/jpg, image/jpeg, image/png">
          <div class="help-block with-errors"></div>
          <?php if($this->content->contenido_imagen_responsive) { ?>
          <div id="imagen_contenido_imagen_responsive">
            <img src="/images/<?= $this->mediaFile($this->content->contenido_imagen_responsive) ?>" class="img-thumbnail thumbnail-administrator" />
            <div><button class="btn btn-danger btn-sm" type="button"
                onclick="eliminarImagen('contenido_imagen_responsive','<?php echo $this->route."/deleteimage"; ?>')"><i
                  class="glyphicon glyphicon-remove"></i> Eliminar Imagen</button></div>
          </div>
          <?php } ?>
        </div>
        <?php
        /*
         * Archivo descargable. Los diseños 1, 2, 4, 8, 9 y 12 lo pintan y el
         * controlador ya lo subia y lo borraba, pero el formulario nunca tuvo el
         * campo: no habia forma de cargarlo desde el administrador.
         */
        ?>
        <div class="col-12 form-group no-banner si-seccion si-contenido no-carrousel no-acordion si-contenido2"
          <?php if($tipo == 1 || $tipo == 6 || $tipo == 7 || $tipo == 0){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_archivo">Archivo descargable</label>
          <input type="file" name="contenido_archivo" id="contenido_archivo" class="form-control"
            data-buttonName="btn-primary" accept=".pdf,.doc,.docx,.xls,.xlsx">
          <div class="help-block with-errors"></div>
          <?php if($this->content->contenido_archivo) { ?>
          <div id="archivo_contenido_archivo" class="mt-2">
            <a href="/files/<?= $this->mediaFile($this->content->contenido_archivo) ?>" target="_blank"
              rel="noopener noreferrer"><i class="fas fa-file"></i>
              <?= $this->mediaFile($this->content->contenido_archivo) ?></a>
            <div><button class="btn btn-danger btn-sm" type="button"
                onclick="eliminararchivo('contenido_archivo','<?php echo $this->route."/deletearchivo"; ?>')"><i
                  class="fas fa-times"></i> Eliminar Archivo</button></div>
          </div>
          <?php } ?>
        </div>
        <div class="col-12 col-md-6 col-lg-4 form-group no-banner no-acordion no-carrousel si-seccion"
          <?php if($tipo != 2 && $tipo != 4  ){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_fondo_imagen"><?php if($tipo == 4){ ?>Imagen Banner <?php } else{ ?> Imagen Fondo
            <?php } ?></label>
          <input type="file" name="contenido_fondo_imagen" id="contenido_fondo_imagen" class="form-control  file-image"
            data-buttonName="btn-primary" accept="image/gif, image/jpg, image/jpeg, image/png">
          <div class="help-block with-errors"></div>
          <?php if($this->content->contenido_fondo_imagen) { ?>
          <div id="imagen_contenido_fondo_imagen">
            <img src="/images/<?= $this->mediaFile($this->content->contenido_fondo_imagen) ?>"
              class="img-thumbnail thumbnail-administrator" />
            <div><button class="btn btn-danger btn-sm" type="button"
                onclick="eliminarImagen('contenido_fondo_imagen','<?php echo $this->route."/deleteimage"; ?>')"><i
                  class="glyphicon glyphicon-remove"></i> Eliminar Imagen</button></div>
          </div>
          <?php } ?>
        </div>
        <div class="col-12 col-md-6 col-lg-4 form-group no-carrousel no-acordion no-carrousel si-seccion" <?php if($tipo != 2){ ?>
          style="display: none;" <?php } ?>>
          <label class="control-label">Tipo Fondo</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-rosado "><i class="far fa-list-alt"></i></span>
            </div>
            <select class="form-control" name="contenido_fondo_imagen_tipo">
              <option value="">Seleccione...</option>
              <?php foreach ($this->list_contenido_fondo_imagen_tipo AS $key => $value ){?>
              <option
                <?php if($this->getObjectVariable($this->content,"contenido_fondo_imagen_tipo") == $key ){ echo "selected"; }?>
                value="<?php echo $key; ?>" /> <?= $value; ?></option>
              <?php } ?>
            </select>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <?php /*
         * El color de fondo lo comparten varios tipos, y en el Slider cambia de
         * sentido segun el diseño: en la marquesina pinta la cinta y en el de
         * panel es el color por defecto de los paneles, que cada imagen puede
         * pisar con el suyo. Por eso el campo tambien se muestra para el tipo 8
         * y para el 10 (.si-slider-color, que lo enciende main.js): quedaba
         * oculto por su clase .no-acordion.
         */ ?>
        <div class="col-12 col-md-6 col-lg-4 form-group no-contenido no-banner si-seccion no-acordion si-carrousel si-contenido2 si-slider-color"
          <?php if($tipo != 2 && $tipo!= 4 && $tipo!= 5  && $tipo!= 6 && $tipo!= 8 && $tipo!= 10 ){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_fondo_color" class="control-label"><?php if($tipo == 4){ ?> Color Caption
            <?php } else if($tipo == 8){ ?> Color Fondo / Panel (por defecto)
            <?php } else{ ?> Color Fondo <?php } ?></label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-azul-claro "><i class="fas fa-pencil-alt"></i></span>
            </div>
            <input type="text" value="<?= $this->e($this->content->contenido_fondo_color) ?>" name="contenido_fondo_color"
              id="contenido_fondo_color" class="form-control">
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <?php // Tambien en el tipo 5 (contenido dentro de una seccion): el
              // diseño 13 la usa como el texto chico de arriba del titulo. Los
              // demas diseños de contenido no la leen; la ayuda de cada diseño
              // dice cuales campos usa. ?>
        <div class="col-12 form-group no-banner no-carrousel no-seccion no-acordion si-contenido si-contenido2"
          <?php if($tipo != 3 && $tipo != 5){ ?> style="display: none;" <?php } ?>>
          <label for="contenido_introduccion" class="form-label">Introducci&oacute;n</label>
          <textarea name="contenido_introduccion" id="contenido_introduccion" class="form-control tinyeditor"
            rows="10"><?= $this->e($this->content->contenido_introduccion) ?></textarea>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 form-group no-banner si-seccion si-contenido si-carrousel si-acordion si-contenido2 no-start"
          <?php if( ($tipo == 1 || $tipo == 0) && $this->contentpadre->contenido_tipo != 2  ){ ?> style="display: none;"
          <?php } ?>>
          <label for="contenido_descripcion" class="form-label">Descripción</label>
          <textarea name="contenido_descripcion" id="contenido_descripcion" class="form-control tinyeditor"
            rows="10"><?= $this->e($this->content->contenido_descripcion) ?></textarea>
          <div class="help-block with-errors"></div>
        </div>
      </div>
      <div class="row no-banner si-seccion si-contenido no-acordion no-carrousel si-contenido2"
        <?php if($tipo == 1 || $tipo == 6 || $tipo == 7 || ($tipo == 0 && $this->contentpadre->contenido_tipo == 2  )){ ?>
        style="display: none;" <?php } ?>>
        <div class="col-12 col-lg-6 form-group no-start">
          <label for="contenido_enlace" class="control-label">Enlace</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-verde-claro "><i class="fas fa-pencil-alt"></i></span>
            </div>
            <input type="text" value="<?= $this->e($this->content->contenido_enlace) ?>" name="contenido_enlace"
              id="contenido_enlace" class="form-control">
            <div class="input-group-prepend">
              <span class="input-group-text">Abrir en </span>
              <select class="form-control" name="contenido_enlace_abrir">
                <?php foreach ($this->list_contenido_enlace_abrir AS $key => $value ){?>
                <option
                  <?php if($this->getObjectVariable($this->content,"contenido_enlace_abrir") == $key ){ echo "selected"; }?>
                  value="<?php echo $key; ?>" /> <?= $value; ?></option>
                <?php } ?>
              </select>
            </div>
          </label>
          <div class="help-block with-errors"></div>
        </div>
        <div class="col-12 col-lg-6 form-group no-start">
          <label for="contenido_vermas" class="control-label">Texto Ver m&aacute;s</label>
          <label class="input-group">
            <div class="input-group-prepend">
              <span class="input-group-text input-icono  fondo-rosado "><i class="fas fa-pencil-alt"></i></span>
            </div>
            <input type="text" value="<?= $this->e($this->content->contenido_vermas) ?>" name="contenido_vermas"
              id="contenido_vermas" class="form-control">
          </label>
          <div class="help-block with-errors"></div>
        </div>
      </div>
    </div>
    <div class="botones-acciones">
      <button class="btn btn-guardar" type="submit">Guardar</button>
      <a href="<?php echo $this->route; ?><?php if($padre){ echo "?padre=".$padreToken; } ?>"
        class="btn btn-cancelar">Cancelar</a>
    </div>
  </form>
</div>


<?php
/*
  Librerias que usa solo este formulario. Antes las cargaba el layout en TODAS
  las pantallas del panel, incluidos los listados: eran 4,3 MB por pagina.
  main.js corre despues de este bloque y solo inicializa lo que encuentra.
*/
?>
<!-- Editor de texto enriquecido (textarea.tinyeditor) -->
<script src="/components/ckeditor5/ckeditor.js"></script>
<!-- Campo de imagen (.file-image) -->
<script src="/components/bootstrap-fileinput/js/fileinput.min.js"></script>
<script src="/components/bootstrap-fileinput/js/locales/es.js"></script>
<!-- Campo de fecha (data-provide="datepicker") -->
<script src="/components/bootstrap-datepicker/js/bootstrap-datepicker.min.js"></script>
<script src="/components/bootstrap-datepicker/locales/bootstrap-datepicker.es.min.js"></script>
<!-- Interruptores Si/No (.switch-form) -->
<script src="/components/bootstrap-toggle/bootstrap5-toggle.jquery.min.js"></script>
