<?php

/**
 * La plataforma tiene dos zonas y cada persona usa una sola: OPAIN trabaja en
 * /administracion y los proveedores en /page. El tramite es el mismo codigo en
 * las dos; solo cambian la direccion y el diseño.
 */
class Core_Model_Zona
{
	const OPAIN = '/administracion';
	const PROVEEDOR = '/page';

	public static function de($empresaTipo)
	{
		return $empresaTipo === 'opain' ? self::OPAIN : self::PROVEEDOR;
	}

	/** La de quien esta conectado. */
	public static function actual()
	{
		$yo = Core_Model_Sesion::usuario();
		return self::de($yo ? $yo->empresa_tipo : '');
	}

	/** ¿Trabaja en un proveedor? Decide lo que OPAIN maneja por dentro, como el comite. */
	public static function esProveedor()
	{
		$yo = Core_Model_Sesion::usuario();
		return $yo !== null && $yo->empresa_tipo !== 'opain';
	}

	/** Pasa una ruta del tramite a la zona pedida. Las de acceso son comunes. */
	public static function ruta($ruta, $zona)
	{
		return preg_replace('#^/(?:page|administracion)/(inicio|solicitud|sesiones)(?=[/?]|$)#', $zona . '/$1', $ruta);
	}
}
