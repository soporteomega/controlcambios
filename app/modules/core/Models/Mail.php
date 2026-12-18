<?php

/**
* Modelo del modulo Core que se encarga de inicializar  la clase de envio de correos
*/
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/phpmailer/phpmailer/src/Exception.php';
require '../vendor/phpmailer/phpmailer/src/PHPMailer.php';
require '../vendor/phpmailer/phpmailer/src/SMTP.php';
class Core_Model_Mail
{
    /** Unico destinatario fuera de produccion. */
    const CORREO_PRUEBAS = 'desarrollo8@omegawebsystems.com';

    /**
     * classe de  phpmailer
     * @var class
     */
    private $mail;

    /**
     * asigna los valores a la clase e instancia el phpMailer
     */
    public function __construct()
    {
        
        $informacionModel = new Page_Model_DbTable_Informacion();
        $informacion = $informacionModel->getList("","orden ASC")[0];

        $this->mail = new PHPMailer;
        $this->mail->CharSet = 'UTF-8';
        $this->mail->isSMTP();
        $this->mail->SMTPDebug = 0;
        // Quien hace la accion espera la respuesta: 300 segundos (lo normal) es demasiado.
        $this->mail->Timeout = 10;
        $this->mail->SMTPSecure = 'ssl';
        $this->mail->Host = $informacion->info_pagina_host;
        $this->mail->Port = $informacion->info_pagina_port;
        $this->mail->SMTPAuth = true;
        $this->mail->Username =$informacion->info_pagina_username;
        // Migracion: si todavia no se reguardo la clave desde el panel, sigue en
        // texto plano y el descifrado no da nada util; se usa tal cual hasta que
        // se guarde de nuevo en /administracion/informacion y quede cifrada.
        $password = Core_Model_Crypt::decrypt($informacion->info_pagina_password);
        $this->mail->Password = $password !== '' ? $password : $informacion->info_pagina_password;
        $this->mail->setFrom($informacion->info_pagina_correo_remitente,$informacion->info_pagina_nombre_remitente);


    }
    /**
     * retorna la  instancia de email
     * @return class email
     */
    public function getMail()
    {
        return $this->mail;
    }

    /**
     * Fuera de produccion (desarrollo, staging o cualquier otro entorno) todo le
     * llega solo a CORREO_PRUEBAS: las bases de prueba tienen correos de personas
     * reales. El asunto dice a quien iba. Quita tambien copias y copias ocultas.
     */
    private function _soloPruebas()
    {
        if (APPLICATION_ENV === 'production') {
            return;
        }
        $para = implode(', ', array_column($this->mail->getToAddresses(), 0));
        $this->mail->clearAllRecipients();
        $this->mail->addAddress(self::CORREO_PRUEBAS);
        $this->mail->Subject = '[' . APPLICATION_ENV . ', para ' . $para . '] ' . $this->mail->Subject;
    }

    /**
     * envia el correo
     * @return bool envia el estado del correo
     */
    public function sed()
    {
        $this->_soloPruebas();
        if ($this->mail->send()) {
            return true;
        } else {
            return false;
        }
    }
}