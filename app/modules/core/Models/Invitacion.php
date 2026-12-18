<?php

/**
 * Enlaces para definir la clave: al invitar una cuenta nueva o al recuperarla.
 * No pasan por Core_Model_Correo::avisar(), que guarda el texto: el codigo no
 * debe quedar en claro.
 */
class Core_Model_Invitacion
{
	/**
	 * @param string $motivo 'invitacion' | 'recuperacion'
	 * @return bool si el correo salio
	 */
	public static function enviar($userId, $motivo)
	{
		$user = (new Core_Model_DbTable_User())->getById($userId);
		$invita = $motivo === 'invitacion';
		$minutos = $invita ? Core_Model_DbTable_Recuperacion::MINUTOS_INVITACION : Core_Model_DbTable_Recuperacion::MINUTOS_VIGENCIA;
		try {
			$codigo = (new Core_Model_DbTable_Recuperacion())->crear($userId, isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '', $minutos);
			$enlace = Core_Model_Correo::urlBase() . '/page/acceso/clave?code=' . $codigo;
			Core_Model_Auditoria::registrar('usuario.' . $motivo, array('usuario' => $user->user_user, 'entidad' => 'user', 'entidad_id' => $userId));
			$ok = Core_Model_Correo::enviarAhora(
				$user->user_email,
				$invita ? 'Invitación a Control de Cambios OPAIN' : 'Cambio de contraseña',
				$invita ? 'Active su cuenta' : 'Cambie su contraseña',
				$invita
					? "Hola, {$user->user_names}.\nLe crearon una cuenta en la plataforma de Control de Cambios de OPAIN.\nSu usuario es: {$user->user_user}\nEl enlace vence en 3 días."
					: "Hola, {$user->user_names}.\nRecibimos una solicitud para cambiar la contraseña de la cuenta {$user->user_user}.\nEl enlace vence en 60 minutos. Si no la pidió, ignore este correo.",
				$enlace,
				$invita ? 'Activar mi cuenta' : 'Cambiar contraseña'
			);
		} catch (\Throwable $e) {
			Log::getInstance()->exception($e, array('user_id' => $userId));
			$ok = false;
		}
		if (!$ok) {
			Log::getInstance()->error('No se pudo enviar el enlace de ' . $motivo, array('user_id' => $userId));
		}
		return $ok;
	}
}
