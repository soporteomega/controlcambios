<?php

/**
 * Cifra/descifra valores sensibles que deben poder recuperarse en claro para
 * uso interno (ej. la clave SMTP que arma Core_Model_Mail), a diferencia de
 * un password de usuario que se guarda con password_hash() y nunca se lee de
 * vuelta. Distinto de Core_Model_IdCrypt: ese es solo para ids autoincrementales.
 */
class Core_Model_Crypt
{
	public static function encrypt($value)
	{
		if ($value === null || $value === '') {
			return '';
		}
		$key = hash('sha256', SECRET_KEY);
		$iv = openssl_random_pseudo_bytes(16);

		$encrypted = openssl_encrypt($value, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
		if ($encrypted === false) {
			return '';
		}

		return base64_encode($iv . $encrypted);
	}

	public static function decrypt($token)
	{
		if (!is_string($token) || $token === '') {
			return '';
		}
		$key = hash('sha256', SECRET_KEY);

		$decoded = base64_decode($token, true);
		if ($decoded === false || strlen($decoded) <= 16) {
			return '';
		}

		$iv = substr($decoded, 0, 16);
		$encrypted = substr($decoded, 16);

		$decrypted = @openssl_decrypt($encrypted, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
		if ($decrypted === false) {
			return '';
		}

		return $decrypted;
	}
}
