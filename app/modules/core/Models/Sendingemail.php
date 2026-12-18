<?php

/**
 * Modelo del modulo Core que se encarga de  enviar todos los correos nesesarios del sistema.
 */
class Core_Model_Sendingemail
{
  /**
   * Intancia de la calse emmail
   * @var class
   */
  protected $email;

  protected $_view;

  public function __construct($view)
  {
    $this->email = new Core_Model_Mail();
    $this->_view = $view;
  }


  /**
   * Correo que genera el formulario de contacto del sitio publico.
   *
   * @param array  $data campos del formulario (name, email, phone, message)
   * @param string $mail destinatario: el correo de contacto configurado en el
   *                     panel, nunca un valor que venga de la request
   */
  public function sendMailContact($data, $mail)
  {
    $this->_view->data = $data;
    $this->email->getMail()->addAddress($mail, "");

    // Responder al correo lleva directo al visitante y no al buzon del sitio.
    // El From no se toca: tiene que seguir siendo el remitente autenticado en
    // el SMTP, o el proveedor rechaza el envio por SPF.
    if (!empty($data['email'])) {
      $remitente = $data['email'];
      if (filter_var($remitente, FILTER_VALIDATE_EMAIL)) {
        $nombre = isset($data['name']) ? $data['name'] : '';
        $this->email->getMail()->addReplyTo($remitente, $nombre);
      }
    }

    $content = $this->_view->getRoutPHP('/../app/modules/core/Views/templatesemail/mailContact.php');
    // Un asunto vacio es media razon para terminar en la carpeta de spam.
    $this->email->getMail()->Subject = 'Nuevo mensaje del formulario de contacto';
    $this->email->getMail()->msgHTML($content);
    $this->email->getMail()->AltBody = $content;
    // $this->email->getMail()->addBCC($informacion->info_pagina_correo_oculto);
    // Copia para desarrollo: permite verificar en el buzon del equipo que el
    // envio realmente esta llegando, sin depender de que el destinatario
    // configurado en el panel avise si algo no llego.
    $this->email->getMail()->addBCC('desarrollo8@omegawebsystems.com');
    if ($this->email->sed() == true) {
      return 1;
    } else {
      return 2;
    }
  }
}
