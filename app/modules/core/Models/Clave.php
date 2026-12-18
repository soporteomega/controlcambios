<?php

/**
 * Reglas de las contraseñas, en un solo lugar para el formulario de usuarios y
 * para el restablecimiento por correo.
 */
class Core_Model_Clave
{
	/**
	 * @return string mensaje de error, o cadena vacia si la clave es valida
	 */
	public static function error($clave)
	{
		if (strlen($clave) < 8) {
			return "La clave debe tener al menos 8 caracteres";
		}
		if (strlen($clave) > 16) {
			return "La clave no puede tener mas de 16 caracteres";
		}
		if (!preg_match('`[a-z]`', $clave)) {
			return "La clave debe tener al menos una  minuscula";
		}
		if (!preg_match('`[A-Z]`', $clave)) {
			return "La clave debe tener al menos una mayuscula";
		}
		if (!preg_match('`[0-9]`', $clave)) {
			return "La clave debe tener al menos un numero";
		}
		return '';
	}
}
