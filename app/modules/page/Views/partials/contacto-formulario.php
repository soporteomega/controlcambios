<?php
/*
 * Formulario de contacto con los datos del sitio al lado.
 *
 * Se incluye desde dos lugares: la pagina /page/contacto
 * (contacto/index.php) y el diseño 17 de contenidos
 * (template/disenio17.php), que lo pone dentro de una seccion del home.
 * El JS que lo envia (iniciarContacto, en page/js/main.js) lo busca por id, asi
 * que va UNA sola vez por pagina.
 *
 * Variables que tiene que dejar definidas quien lo incluye:
 *   $csrfContacto  token de Page_Model_Contacto::prepararFormulario()
 *   $cntVolver     a donde lleva "Volver al formulario" despues de enviar.
 *                  Vacio, el enlace no se pinta
 *
 * Los datos de la izquierda salen de "Informacion de la pagina" en el
 * administrador, no de esta vista.
 */
if (!isset($cntVolver)) {
  $cntVolver = '/page/contacto';
}
// Datos de contacto que se pintan en el panel izquierdo. Se normalizan aca y no
// dentro del marcado para no repetir el preg_replace en el href y en el texto.
$telDigits = preg_replace('/[^0-9]+/', '', (string) $this->infopage->info_pagina_telefono);
$waDigits  = preg_replace('/[^0-9]+/', '', (string) $this->infopage->info_pagina_whatsapp);

// Las politicas de envio solo tienen sentido si el administrador cargo el texto
// legal: sin contenido, el modal se abriria vacio y el visitante tendria que
// aceptar una pagina en blanco.
$hayPoliticas = trim(strip_tags((string) $this->infopage->info_pagina_descripcion_legal)) !== '';
?>
<div class="cnt-wrap">
  <div class="cnt-section">

    <!-- Panel izquierdo: datos de contacto del sitio -->
    <div class="cnt-left">

      <?php // Campo del editor: es HTML a proposito, se sanea en vez de escapar. ?>
      <div class="cnt-left-info"><?= $this->richText($this->infopage->info_pagina_informacion_contacto) ?></div>

      <ul class="cnt-info-list">
        <?php if ($telDigits) { ?>
          <li class="cnt-info-item">
            <span class="cnt-info-icon"><i class="fas fa-phone fa-xs"></i></span>
            <a class="cnt-info-link" href="tel:<?= $this->e($telDigits) ?>">
              <?= $this->e($this->infopage->info_pagina_telefono) ?>
            </a>
          </li>
        <?php } ?>

        <?php if ($waDigits) { ?>
          <li class="cnt-info-item">
            <span class="cnt-info-icon"><i class="fab fa-whatsapp fa-xs"></i></span>
            <a class="cnt-info-link" href="https://api.whatsapp.com/send?phone=<?= $this->e($waDigits) ?>"
              target="_blank" rel="noopener noreferrer">
              <?= $this->e($this->infopage->info_pagina_whatsapp) ?>
            </a>
          </li>
        <?php } ?>

        <?php if ($this->infopage->info_pagina_correos_contacto) { ?>
          <li class="cnt-info-item">
            <span class="cnt-info-icon"><i class="fas fa-envelope fa-xs"></i></span>
            <a class="cnt-info-link" href="mailto:<?= $this->e($this->infopage->info_pagina_correos_contacto) ?>">
              <?= $this->e($this->infopage->info_pagina_correos_contacto) ?>
            </a>
          </li>
        <?php } ?>

        <?php if ($this->infopage->info_pagina_direccion_contacto) { ?>
          <li class="cnt-info-item">
            <span class="cnt-info-icon"><i class="fas fa-location-dot fa-xs"></i></span>
            <span class="cnt-info-text"><?= $this->e($this->infopage->info_pagina_direccion_contacto) ?></span>
          </li>
        <?php } ?>
      </ul>
    </div>

    <!-- Panel derecho: formulario -->
    <div class="cnt-right">

      <div id="cntFormWrap">
        <div class="cnt-form-header">
          <h2 class="cnt-form-title">Envíenos un mensaje</h2>
        </div>

        <?php // hx-boost="false": el <body> boostea tambien los formularios, y este
              // se envia por fetch desde main.js esperando JSON. Sin esto htmx
              // interceptaria el submit e intentaria pintar el JSON dentro del <main>. ?>
        <form class="cnt-form" id="cntForm" action="/page/contacto/enviar" method="post" novalidate
          hx-boost="false">

          <!-- El token va por seccion propia: el formulario publico no comparte
               la seccion "general" que genera el controlador abstracto. -->
          <input type="hidden" name="_token" id="cntCsrfToken" value="<?= $this->e($csrfContacto) ?>">

          <!-- Honeypot: un visitante nunca lo ve ni lo llena; los bots si. -->
          <div class="cnt-honeypot" aria-hidden="true">
            <label for="website">No rellenar</label>
            <input type="text" name="website" id="website" tabindex="-1" autocomplete="off">
          </div>

          <div class="cnt-form-row">
            <div class="cnt-field">
              <input type="text" id="cntNombre" name="nombre" placeholder=" " required autocomplete="name"
                maxlength="80">
              <label for="cntNombre">Nombre completo <span class="cnt-required">*</span></label>
              <span class="cnt-field-line"></span>
            </div>
            <div class="cnt-field">
              <input type="email" id="cntEmail" name="email" placeholder=" " required autocomplete="email"
                maxlength="150" pattern="[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}">
              <label for="cntEmail">Correo electrónico <span class="cnt-required">*</span></label>
              <span class="cnt-field-line"></span>
            </div>
          </div>

          <div class="cnt-field">
            <input type="tel" id="cntTelefono" name="telefono" placeholder=" " autocomplete="tel" inputmode="numeric"
              maxlength="10" pattern="[0-9]{6,10}">
            <label for="cntTelefono">Teléfono</label>
            <span class="cnt-field-line"></span>
          </div>

          <div class="cnt-field">
            <textarea id="cntMensaje" name="mensaje" placeholder=" " required maxlength="2000"></textarea>
            <label for="cntMensaje">Mensaje <span class="cnt-required">*</span></label>
            <span class="cnt-field-line"></span>
          </div>

          <?php if ($hayPoliticas) { ?>
            <div class="cnt-check-row">
              <label class="cnt-check-label">
                <input type="checkbox" id="cntPoliticas" class="cnt-check-input">
                <span class="cnt-check-box"></span>
                <span class="cnt-check-text">
                  He leído y acepto
                  <button type="button" class="cnt-policy-link" id="cntPolicyBtn">las políticas de envío</button>
                </span>
              </label>
              <span class="cnt-error-msg cnt-check-error" id="cntCheckError">Debe aceptar las políticas para
                continuar.</span>
            </div>
          <?php } ?>

          <div class="cnt-submit-row">
            <button type="submit" class="cnt-btn" id="cntSubmitBtn">
              <span class="cnt-btn-text">Enviar mensaje</span>
              <span class="cnt-btn-spinner"></span>
            </button>
          </div>

          <div class="cnt-alert cnt-alert-error" id="cntErrorMsg" role="alert">
            <i class="fas fa-triangle-exclamation cnt-alert-icon"></i>
            <span class="cnt-alert-text" id="cntErrorText"></span>
          </div>

        </form>
      </div>

      <?php if ($hayPoliticas) { ?>
        <!-- Modal de politicas -->
        <div class="cnt-modal-overlay" id="cntModalOverlay" role="dialog" aria-modal="true"
          aria-labelledby="cntModalTitle">
          <div class="cnt-modal">
            <button class="cnt-modal-close" id="cntModalClose" aria-label="Cerrar"><i class="fas fa-times"></i></button>
            <h3 class="cnt-modal-title" id="cntModalTitle">
              <?= $this->e($this->infopage->info_pagina_titulo_legal) ?>
            </h3>
            <div class="cnt-modal-body"><?= $this->richText($this->infopage->info_pagina_descripcion_legal) ?></div>
            <div class="cnt-modal-footer">
              <button type="button" class="cnt-btn" id="cntModalAccept">
                <span class="cnt-btn-text">Aceptar</span>
                <i class="fas fa-check fa-xs"></i>
              </button>
            </div>
          </div>
        </div>
      <?php } ?>

      <!-- Estado de exito: reemplaza al formulario sin recargar -->
      <div class="cnt-success" id="cntSuccess">
        <div class="cnt-success-icon">
          <i class="fas fa-check"></i>
        </div>
        <h3 class="cnt-success-title">¡Mensaje enviado!</h3>
        <p class="cnt-success-text">
          Gracias por escribirnos. Recibimos su mensaje y le responderemos lo antes posible.
        </p>
        <?php if ($cntVolver !== '') { ?>
        <a href="<?= $this->href($cntVolver) ?>" class="cnt-success-back" hx-boost="false">
          <i class="fas fa-arrow-left fa-xs"></i> Volver al formulario
        </a>
        <?php } ?>
      </div>

    </div>
  </div>
</div>
