<?php

/**
 * Correos de la plataforma. Los del flujo van a una cola, en la misma
 * transaccion del cambio que los origina, y los envia bin/correos.php: si el
 * SMTP esta caido, el tramite no se detiene y el correo sale despues.
 */
class Core_Model_Correo
{
	const MAX_INTENTOS = 6;

	/**
	 * Avisa a varias personas, por correo y dentro de la aplicacion. Cada quien
	 * recibe un solo aviso aunque aparezca repetido.
	 */
	public static function avisar(array $userIds, $titulo, $texto, $ruta)
	{
		$db = App::getDbConnection();
		$ahora = date('Y-m-d H:i:s');
		foreach (array_unique(array_filter(array_map('intval', $userIds))) as $id) {
			$res = $db->execute('SELECT u.user_email, e.empresa_tipo FROM user u INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id WHERE u.user_id = ? AND u.user_state = 1 AND e.empresa_estado = 1', array($id))->fetchAsObject();
			if (!$res) {
				continue;
			}
			$suRuta = Core_Model_Zona::ruta($ruta, Core_Model_Zona::de($res[0]->empresa_tipo));
			$db->execute('INSERT INTO notificacion (notificacion_user, notificacion_titulo, notificacion_texto, notificacion_ruta, notificacion_fecha) VALUES (?, ?, ?, ?, ?)', array($id, mb_substr($titulo, 0, 255), $texto, $suRuta, $ahora));
			if (filter_var($res[0]->user_email, FILTER_VALIDATE_EMAIL)) {
				$db->execute('INSERT INTO correo_cola (correo_para, correo_asunto, correo_titulo, correo_texto, correo_ruta, correo_proximo, correo_fecha) VALUES (?, ?, ?, ?, ?, ?, ?)', array($res[0]->user_email, mb_substr($titulo, 0, 255), mb_substr($titulo, 0, 255), $texto, $suRuta, $ahora, $ahora));
			}
		}
	}

	/**
	 * Envia los pendientes. Lo llama bin/correos.php.
	 *
	 * @param callable|null $envio reemplazo del envio real, para pruebas
	 */
	public static function procesarCola($limite = 50, $envio = null)
	{
		$db = App::getDbConnection();
		// Que dos ejecuciones a la vez no envien el mismo correo.
		if (!$db->execute("SELECT GET_LOCK(CONCAT(DATABASE(), '_correos'), 0) AS l")->fetchAsObject()[0]->l) {
			return array('enviados' => 0, 'fallidos' => 0);
		}
		$envio = $envio ?: array(__CLASS__, 'enviarAhora');
		$total = array('enviados' => 0, 'fallidos' => 0);
		$lista = $db->execute("SELECT * FROM correo_cola WHERE correo_estado = 'pendiente' AND correo_proximo <= ? ORDER BY correo_id LIMIT " . (int) $limite, array(date('Y-m-d H:i:s')))->fetchAsObject();
		foreach ($lista as $c) {
			$error = null;
			try {
				$enlace = $c->correo_ruta !== '' ? self::urlBase() . $c->correo_ruta : '';
				if (!$envio($c->correo_para, $c->correo_asunto, $c->correo_titulo, $c->correo_texto, $enlace, 'Abrir en la plataforma')) {
					$error = 'El servidor de correo rechazó el envío';
				}
			} catch (\Throwable $e) {
				$error = $e->getMessage();
			}
			$intentos = $c->correo_intentos + 1;
			$estado = $error === null ? 'enviado' : ($intentos >= self::MAX_INTENTOS ? 'fallido' : 'pendiente');
			// Cada reintento espera el doble: 2, 4, 8, 16, 32 minutos.
			$db->execute('UPDATE correo_cola SET correo_estado = ?, correo_intentos = ?, correo_error = ?, correo_proximo = ?, correo_enviado = ? WHERE correo_id = ?', array($estado, $intentos, $error === null ? null : mb_substr($error, 0, 255), date('Y-m-d H:i:s', time() + 60 * 2 ** $intentos), $error === null ? date('Y-m-d H:i:s') : null, $c->correo_id));
			$total[$error === null ? 'enviados' : 'fallidos']++;
		}
		$db->execute("DO RELEASE_LOCK(CONCAT(DATABASE(), '_correos'))");
		return $total;
	}

	public static function simulado()
	{
		return APPLICATION_ENV === 'development' && !Config_Config::getInstance()->getValue('correo/enviar');
	}

	/** Se agrega al mensaje de exito para no anunciar un correo que no salio. */
	public static function nota()
	{
		return self::simulado() ? ' Entorno de desarrollo: el correo no sale, el enlace quedó en logs_app/app.log.' : '';
	}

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
		return $correo->sed();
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
