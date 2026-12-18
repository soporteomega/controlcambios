<?php

/**
 * Correos de la plataforma. Se envian al momento. Los del flujo salen apenas
 * queda guardado el cambio que los origina: si uno falla, el tramite sigue y la
 * pantalla dice a quien no le llego. Cada intento queda en correo_cola.
 */
class Core_Model_Correo
{
	/** Codigo de la excepcion cuando el servidor de correo no responde. */
	const SIN_CONEXION = 1;

	/** @var bool no enviar nada, aunque la configuracion diga que si (bin/demo.php) */
	public static $simular = false;
	/** @var callable|null reemplazo del envio real, para pruebas */
	public static $envio = null;

	private static $acumulados = array();
	private static $fallos = array();
	private static $sinDestinatario = false;

	/**
	 * Avisa a varias personas, por correo y dentro de la aplicacion. Cada quien
	 * recibe un solo aviso aunque aparezca repetido. El correo queda listo y
	 * sale con enviarAcumulados(), ya fuera de la transaccion.
	 */
	public static function avisar(array $userIds, $titulo, $texto, $ruta)
	{
		$db = App::getDbConnection();
		$ahora = date('Y-m-d H:i:s');
		$hay = false;
		foreach (array_unique(array_filter(array_map('intval', $userIds))) as $id) {
			$res = $db->execute('SELECT u.user_names, u.user_email, e.empresa_tipo FROM user u INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id WHERE u.user_id = ? AND u.user_state = 1 AND e.empresa_estado = 1', array($id))->fetchAsObject();
			if (!$res) {
				continue;
			}
			$hay = true;
			$suRuta = Core_Model_Zona::ruta($ruta, Core_Model_Zona::de($res[0]->empresa_tipo));
			$db->execute('INSERT INTO notificacion (notificacion_user, notificacion_titulo, notificacion_texto, notificacion_ruta, notificacion_fecha) VALUES (?, ?, ?, ?, ?)', array($id, mb_substr($titulo, 0, 255), $texto, $suRuta, $ahora));
			self::$acumulados[] = array('nombre' => $res[0]->user_names, 'para' => (string) $res[0]->user_email, 'titulo' => mb_substr($titulo, 0, 255), 'texto' => $texto, 'ruta' => $suRuta);
		}
		if (!$hay) {
			self::$sinDestinatario = true;
		}
	}

	/** Olvida lo acumulado: cada operacion empieza sin restos de otra que se deshizo. */
	public static function descartar()
	{
		self::$acumulados = self::$fallos = array();
		self::$sinDestinatario = false;
	}

	/** Envia lo acumulado. Nunca lanza: el cambio ya quedo guardado. */
	public static function enviarAcumulados()
	{
		$lista = self::$acumulados;
		self::$acumulados = array();
		$envio = self::$envio ?: array(__CLASS__, 'enviarAhora');
		$caido = null;
		foreach ($lista as $c) {
			$error = $caido;
			if ($error === null) {
				try {
					if (!filter_var($c['para'], FILTER_VALIDATE_EMAIL)) {
						$error = 'La cuenta no tiene un correo válido';
					} elseif (!$envio($c['para'], $c['titulo'], $c['titulo'], $c['texto'], self::urlBase() . $c['ruta'], 'Abrir en la plataforma')) {
						$error = 'El servidor de correo rechazó el envío';
					}
				} catch (\Throwable $e) {
					$error = $e->getMessage();
					// Sin conexion no se insiste: cada intento haria esperar a la persona.
					$caido = $e->getCode() === self::SIN_CONEXION ? $error : null;
				}
			}
			if ($error !== null) {
				self::$fallos[] = $c['nombre'];
				Log::getInstance()->error('No salió un correo: ' . $error, array('asunto' => $c['titulo']));
			}
			self::_registrar($c, $error);
		}
	}

	private static function _registrar(array $c, $error)
	{
		$ahora = date('Y-m-d H:i:s');
		try {
			App::getDbConnection()->execute('INSERT INTO correo_cola (correo_para, correo_asunto, correo_titulo, correo_texto, correo_ruta, correo_estado, correo_intentos, correo_error, correo_proximo, correo_fecha, correo_enviado) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?)', array(
				mb_substr($c['para'], 0, 190), $c['titulo'], $c['titulo'], $c['texto'], $c['ruta'], $error === null ? 'enviado' : 'fallido', $error === null ? null : mb_substr($error, 0, 255), $ahora, $ahora, $error === null ? $ahora : null,
			));
		} catch (\Throwable $e) {
			Log::getInstance()->exception($e);
		}
	}

	/** Lo que hay que decirle a quien hizo la accion, o vacio si todo salio. */
	public static function advertencia()
	{
		$r = array();
		if (self::$fallos) {
			$r[] = 'No se pudo enviar el correo a: ' . implode(', ', array_unique(self::$fallos)) . '. El aviso sí quedó en la plataforma.';
		}
		if (self::$sinDestinatario) {
			$r[] = 'No hay una persona activa a quien avisar.';
		}
		return implode(' ', $r);
	}

	public static function simulado()
	{
		return self::$simular || APPLICATION_ENV === 'development' && !Config_Config::getInstance()->getValue('correo/enviar');
	}

	/** Se agrega al mensaje de exito para no anunciar un correo que no salio. */
	public static function nota()
	{
		return self::simulado() ? ' Entorno de desarrollo: el correo no sale, el enlace quedó en logs_app/app.log.' : '';
	}

	/** @return bool; si el servidor no responde o rechaza, lanza el motivo */
	public static function enviarAhora($para, $asunto, $titulo, $texto, $enlace = '', $boton = '')
	{
		// En desarrollo no sale nada: se guarda en un archivo para revisarlo.
		// Se cambia con $config['development']['correo']['enviar'] = 1.
		if (self::simulado()) {
			Log::getInstance()->write('info', "CORREO SIMULADO para $para | $asunto | $enlace");
			return true;
		}
		$correo = new Core_Model_Mail();
		$mail = $correo->getMail();
		$mail->addAddress($para);
		$mail->Subject = $asunto;
		$mail->addEmbeddedImage(PUBLIC_PATH . 'skins/page/images/logoopain-correo.png', 'logo-opain', 'opain.png');
		$mail->msgHTML(self::html($titulo, $texto, $enlace, $boton));
		$mail->AltBody = $texto . ($enlace !== '' ? "\n\n$enlace" : '');
		if (!$mail->smtpConnect()) {
			// Distingue un servidor caido de una clave errada, que se arreglan distinto.
			$e = $mail->getSMTPInstance()->getError();
			throw new Exception(trim('No se pudo conectar o ingresar al servidor de correo. ' . $e['error'] . ' ' . $e['detail']), self::SIN_CONEXION);
		}
		if (!$correo->sed()) {
			throw new Exception($mail->ErrorInfo);
		}
		return true;
	}

	public static function html($titulo, $texto, $enlace, $boton)
	{
		$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
		return '<div style="background:#f4f5f5;padding:32px 12px;font-family:Arial,sans-serif;color:#10263f">'
			. '<table role="presentation" width="100%" style="max-width:560px;margin:auto;background:#fff;border-radius:14px;border-collapse:separate"><tr><td style="background:#1c3455;color:#fff;padding:20px 28px;border-radius:14px 14px 0 0;font-size:13px"><img src="cid:logo-opain" width="148" height="26" alt="OPAIN S.A." style="display:block;border:0;margin:0 0 8px;color:#fff;font-size:20px;font-weight:bold">Control de Cambios</td></tr>'
			. '<tr><td style="padding:28px"><h1 style="font-size:20px;margin:0 0 14px">' . $e($titulo) . '</h1><p style="font-size:15px;line-height:1.6;margin:0 0 22px">' . nl2br($e($texto)) . '</p>'
			. ($enlace !== '' ? '<a href="' . $e($enlace) . '" style="display:inline-block;background:#1c3455;color:#fff;padding:13px 22px;border-radius:8px;text-decoration:none;font-weight:bold">' . $e($boton) . '</a>' : '')
			. '</td></tr></table></div>';
	}

	/**
	 * Direccion publica de la aplicacion. No se toma del encabezado Host: lo
	 * escribe quien hace la peticion, y serviria para que un correo legitimo
	 * llevara el enlace a otro dominio.
	 */
	public static function urlBase()
	{
		$url = rtrim((string) Config_Config::getInstance()->getValue('app/url'), '/');
		if ($url === '' && APPLICATION_ENV === 'development') {
			$url = 'http://' . (isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost:8043');
		}
		if ($url === '') {
			throw new Exception('Falta configurar app/url para este entorno en config.local.php');
		}
		return $url;
	}
}
