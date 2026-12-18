<?php

/**
 * Cifra/descifra ids autoincrementales de base de datos para que nunca viajen
 * en claro por el administrador (querystring, formularios, JS). Usable tanto
 * desde controladores como desde vistas (clase estatica, sin dependencias de $this).
 */
class Core_Model_IdCrypt
{
	public static function encrypt($id)
	{
		if ($id === null || $id === '') {
			return '';
		}
		$key = hash('sha256', SECRET_KEY);
		$iv = substr(hash('sha256', SECRET_IV), 0, 16);

		$data = json_encode([
			'id' => (int) $id,
			'time' => time()
		]);

		$encrypted = openssl_encrypt($data, 'AES-256-CBC', $key, 0, $iv);
		if ($encrypted === false) {
			return '';
		}

		return rtrim(strtr(base64_encode($encrypted), '+/', '-_'), '=');
	}

	public static function decrypt($token)
	{
		if (!is_string($token) || $token === '') {
			return null;
		}
		$key = hash('sha256', SECRET_KEY);
		$iv = substr(hash('sha256', SECRET_IV), 0, 16);

		$base64 = strtr($token, '-_', '+/');
		$base64 .= str_repeat('=', (4 - (strlen($base64) % 4)) % 4);

		$decoded = base64_decode($base64, true);
		if ($decoded === false) {
			return null;
		}

		$decrypted = @openssl_decrypt($decoded, 'AES-256-CBC', $key, 0, $iv);
		if ($decrypted === false) {
			return null;
		}

		$data = json_decode($decrypted, true);
		if (!isset($data['id']) || !is_numeric($data['id'])) {
			return null;
		}

		return (int) $data['id'];
	}
}
