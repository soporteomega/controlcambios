<?php

/**
 * Estados de una solicitud: como se muestran y a cuales se puede pasar. El
 * comite es interno de OPAIN: mientras la solicitud pasa por el, el proveedor
 * ve "En revisión de OPAIN".
 */
class Core_Model_Solicitud_Estados
{
	const INFO = array(
		'borrador' => array('nombre' => 'Borrador', 'color' => '', 'hex' => '#64748b', 'icono' => 'lapiz'),
		'pendiente_proveedor' => array('nombre' => 'Pendiente del proveedor', 'color' => 'cian', 'hex' => '#2f78b3', 'icono' => 'reloj'),
		'en_proveedor' => array('nombre' => 'En el proveedor', 'color' => 'cian', 'hex' => '#1b4a75', 'icono' => 'lapiz'),
		'revision_opain' => array('nombre' => 'En revisión de OPAIN', 'color' => 'azul', 'hex' => '#1c3455', 'icono' => 'buscar'),
		'en_comite' => array('nombre' => 'En comité', 'color' => 'purple', 'hex' => '#29235c', 'icono' => 'comite'),
		'con_observaciones' => array('nombre' => 'Con observaciones', 'color' => 'warn', 'hex' => '#8a5f00', 'icono' => 'alerta'),
		'aprobada' => array('nombre' => 'Aprobada', 'color' => 'ok', 'hex' => '#14694a', 'icono' => 'check'),
		'ejecutada' => array('nombre' => 'Ejecutada', 'color' => 'ok', 'hex' => '#0f766e', 'icono' => 'check'),
		'cerrada' => array('nombre' => 'Cerrada', 'color' => '', 'hex' => '#475569', 'icono' => 'candado'),
		'cancelada' => array('nombre' => 'Cancelada', 'color' => '', 'hex' => '#7f1d1d', 'icono' => 'x'),
	);

	const TRANSICIONES = array(
		// A revision pasa directo lo que inicia un proveedor.
		'borrador' => array('pendiente_proveedor', 'revision_opain', 'cancelada'),
		'pendiente_proveedor' => array('en_proveedor', 'cancelada'),
		'en_proveedor' => array('pendiente_proveedor', 'revision_opain', 'cancelada'),
		'revision_opain' => array('con_observaciones', 'en_comite', 'cancelada'),
		'en_comite' => array('aprobada', 'con_observaciones', 'cancelada'),
		'con_observaciones' => array('revision_opain', 'cancelada'),
		'aprobada' => array('ejecutada'),
		'ejecutada' => array('cerrada'),
	);

	const INTERNOS = array('en_comite' => 'revision_opain');

	/** El estado como lo debe ver quien esta conectado. */
	public static function visible($estado)
	{
		return isset(self::INTERNOS[$estado]) && Core_Model_Zona::esProveedor() ? self::INTERNOS[$estado] : $estado;
	}

	/** Estados que conoce quien esta conectado: clave => como se muestra. */
	public static function lista()
	{
		return Core_Model_Zona::esProveedor() ? array_diff_key(self::INFO, self::INTERNOS) : self::INFO;
	}

	/** De los estados que se muestran a los que se guardan, para filtrar. */
	public static function reales(array $estados)
	{
		$estados = array_values(array_intersect(array_keys(self::lista()), $estados));
		return Core_Model_Zona::esProveedor() ? array_merge($estados, array_keys(array_intersect(self::INTERNOS, $estados))) : $estados;
	}

	public static function info($estado)
	{
		$estado = self::visible($estado);
		return isset(self::INFO[$estado]) ? self::INFO[$estado] : array('nombre' => $estado, 'color' => '', 'hex' => '#64748b', 'icono' => 'info');
	}

	public static function permite($desde, $hasta)
	{
		return isset(self::TRANSICIONES[$desde]) && in_array($hasta, self::TRANSICIONES[$desde], true);
	}
}
