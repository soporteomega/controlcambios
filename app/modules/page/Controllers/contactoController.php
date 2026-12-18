<?php

/**
 * Pagina de contacto: formulario publico y endpoint de envio.
 *
 * El envio no es un POST tradicional sino un fetch que espera JSON, asi el
 * visitante no pierde lo que escribio cuando algo falla y la pagina no
 * parpadea. Por eso enviarAction() imprime JSON y hace exit() en cada salida:
 * nunca renderiza vista.
 *
 * Este es el unico formulario del sitio que puede usar cualquiera sin estar
 * logueado, asi que lleva cuatro filtros antes de tocar el correo (token,
 * honeypot, tiempo minimo y limite por sesion) y valida todo del lado del
 * servidor. Las validaciones del navegador son comodidad para el visitante, no
 * una defensa: un bot manda el POST directo sin pasar por el formulario.
 */
class Page_contactoController extends Page_mainController
{
  /** Segundos minimos entre que se carga el formulario y se envia. */
  const TIEMPO_MINIMO = 4;

  /** Segundos que hay que esperar entre dos envios de la misma sesion. */
  const ESPERA_ENTRE_ENVIOS = 60;

  public function indexAction()
  {
    $this->_view->banner = $this->template->bannerInternas(2);
    $this->getLayout()->setTitle('Contáctenos');

    // Token propio y hora de servido del formulario. Lo mismo hace el diseño
    // 17 cuando el formulario va dentro de una seccion (ver Page_Model_Contacto).
    $this->_view->csrfToken = Page_Model_Contacto::prepararFormulario();
  }

  public function enviarAction()
  {
    header('Content-Type: application/json; charset=utf-8');

    if (!$this->getRequest()->isPost()) {
      $this->_responder(false, 'Método no permitido.');
    }

    // ── 1. Token CSRF ────────────────────────────────────────────────────────
    // Con _getRawParam y no _getSanitizedParam: el token es hexadecimal y
    // cualquier transformacion previa lo rompe. hash_equals compara en tiempo
    // constante y sin las sorpresas de "==" con cadenas vacias.
    $tokenEnviado = $this->_getRawParam('_token');
    $csrf = Session::getInstance()->get('csrf');
    $tokenEsperado = is_array($csrf) && isset($csrf['contacto']) ? $csrf['contacto'] : '';

    if ($tokenEsperado === '' || $tokenEnviado === '' || !hash_equals($tokenEsperado, $tokenEnviado)) {
      $this->_responder(false, 'Token de seguridad inválido. Recarga la página e intenta de nuevo.');
    }

    // ── 2. Honeypot ──────────────────────────────────────────────────────────
    // El campo 'website' esta oculto por CSS: una persona no lo ve, un bot que
    // rellena todo lo que encuentra si. Se responde ok a proposito, para que el
    // bot no descubra que fue detectado y vuelva a intentarlo de otra forma.
    if ($this->_getRawParam('website') !== '') {
      $this->_responder(true);
    }

    // ── 3. Tiempo minimo ─────────────────────────────────────────────────────
    // Nadie escribe nombre, correo y mensaje en menos de cuatro segundos.
    $formTime = (int) Session::getInstance()->get('contacto_form_time');
    if ($formTime && (time() - $formTime) < self::TIEMPO_MINIMO) {
      $this->_responder(false, 'Por favor revisa el formulario antes de enviar.');
    }

    // ── 4. Limite de envios ──────────────────────────────────────────────────
    $lastSent = (int) Session::getInstance()->get('contacto_last_sent');
    if ($lastSent && (time() - $lastSent) < self::ESPERA_ENTRE_ENVIOS) {
      $this->_responder(false, 'Ya enviaste un mensaje recientemente. Espera un momento e intenta de nuevo.');
    }

    // ── 5. Validacion de los campos ──────────────────────────────────────────
    $nombre = $this->_getSanitizedParam('nombre');
    $email = $this->_getSanitizedParam('email');
    $telefono = $this->_getSanitizedParam('telefono');
    $mensaje = $this->_getSanitizedParam('mensaje');

    // _getSanitizedParam ya devuelve texto plano en UTF-8, asi que se valida
    // directamente: "José" mide 4 caracteres y pasa el patron de letras.
    if (mb_strlen($nombre) < 2 || mb_strlen($nombre) > 80) {
      $this->_responder(false, 'El nombre debe tener entre 2 y 80 caracteres.');
    }
    if (!preg_match('/^[\p{L}\s\'-]+$/u', $nombre)) {
      $this->_responder(false, 'El nombre solo puede contener letras y espacios.');
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
      $this->_responder(false, 'El correo electrónico no es válido.');
    }
    if (mb_strlen($email) > 150) {
      $this->_responder(false, 'El correo electrónico es demasiado largo.');
    }

    // Telefono opcional: si viene, solo digitos.
    if ($telefono !== '' && !preg_match('/^\d{6,10}$/', $telefono)) {
      $this->_responder(false, 'El teléfono debe contener entre 6 y 10 dígitos.');
    }

    if (mb_strlen($mensaje) < 10) {
      $this->_responder(false, 'El mensaje debe tener al menos 10 caracteres.');
    }
    if (mb_strlen($mensaje) > 2000) {
      $this->_responder(false, 'El mensaje no puede superar los 2000 caracteres.');
    }

    // ── 6. Envio ─────────────────────────────────────────────────────────────
    // El destinatario es el correo de contacto del propio sitio, cargado en el
    // panel: nunca un valor que venga de la request. Si no esta configurado no
    // hay a donde escribir y se avisa sin intentar el envio.
    $correoDestino = trim(strip_tags((string) $this->_view->infopage->info_pagina_correos_contacto));
    if ($correoDestino === '' || !filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
      $this->_responder(false, 'El formulario no está configurado. Por favor comunícate por otro medio.');
    }

    $data = array(
      'name' => $nombre,
      'email' => $email,
      'phone' => $telefono,
      'message' => $mensaje,
    );

    $sendingEmail = new Core_Model_Sendingemail($this->_view);
    $result = $sendingEmail->sendMailContact($data, $correoDestino);

    if ($result !== 1) {
      $this->_responder(false, 'No se pudo enviar el mensaje. Por favor intenta de nuevo.');
    }

    // El token se invalida solo cuando el correo salio: si el envio falla, el
    // visitante puede reintentar sin recargar y sin perder lo que escribio.
    $csrfModel = new Core_Model_Csrf('contacto');
    $csrfModel->deleteCode('contacto');
    Session::getInstance()->set('contacto_last_sent', time());

    $this->_responder(true);
  }

  /**
   * Imprime la respuesta JSON y corta la ejecucion.
   *
   * No retorna nunca: cada rechazo de enviarAction() es un punto final, y
   * hacerlo aca evita repetir el par echo/exit en cada validacion (y que un
   * "return" olvidado deje seguir el flujo hasta el envio real).
   */
  private function _responder($ok, $msg = '')
  {
    $respuesta = array('ok' => (bool) $ok);
    if ($msg !== '') {
      $respuesta['msg'] = $msg;
    }
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE);
    exit;
  }
}
