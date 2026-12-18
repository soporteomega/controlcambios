<?php

/** Piezas pequeñas de interfaz que se repiten en las vistas. */
class Core_Model_Ui
{
	/** Icono del sprite (Lucide). $clase agrega tamaños: icono--16, icono--20. */
	public static function icono($nombre, $clase = '')
	{
		return '<svg class="icono' . ($clase ? ' ' . self::e($clase) : '') . '" aria-hidden="true"><use href="' . self::asset('icons/sprite.svg') . '#' . self::e($nombre) . '"></use></svg>';
	}

	/** Ruta de /public/assets con la fecha del archivo, para que el navegador no use una copia vieja. */
	public static function asset($ruta)
	{
		$archivo = PUBLIC_PATH . 'assets/' . $ruta;
		return '/assets/' . $ruta . (is_file($archivo) ? '?v=' . filemtime($archivo) : '');
	}

	/**
	 * Logo de OPAIN. Es blanco: va siempre sobre fondo oscuro. El archivo trae
	 * mucho margen; svgView lo recorta para poder alinearlo con el texto.
	 */
	public static function logo($clase = '', $archivo = 'logoopain.svg')
	{
		$ruta = 'skins/page/images/' . $archivo;
		return '<img class="marca' . ($clase ? ' ' . self::e($clase) : '') . '" src="/' . $ruta . '?v=' . (int) @filemtime(PUBLIC_PATH . $ruta) . '#svgView(viewBox(27.5,24.5,276,48.5))" width="138" height="24" alt="OPAIN S.A.">';
	}

	/**
	 * Ícono de la pestaña: el que se sube en /administracion/informacion o, si
	 * no hay (o se perdió el archivo), el de la app.
	 */
	public static function favicon()
	{
		try {
			$info = (new Page_Model_DbTable_Informacion())->getById(1);
			$nombre = basename((string) ($info->info_pagina_favicon ?? ''));
			if ($nombre !== '' && is_file(IMAGE_PATH . $nombre)) {
				return '/images/' . rawurlencode($nombre) . '?v=' . filemtime(IMAGE_PATH . $nombre);
			}
		} catch (\Throwable $e) {
			// Sin base de datos la pantalla igual debe pintarse.
		}
		return '/skins/page/images/icono-app.svg';
	}

	/** Etiqueta genérica (roles, marcas). Los estados de una solicitud usan estado(). */
	public static function badge($texto, $color = '', $icono = '')
	{
		return '<span class="badge badge--plain' . ($color ? ' badge--' . self::e($color) : '') . '">' . self::e($texto) . '</span>';
	}

	/** Badge de estado: punto + texto, el mismo en tablas, tarjetas, detalle y calendario. */
	public static function estado($estado)
	{
		$clave = Core_Model_Solicitud_Estados::visible($estado);
		$e = Core_Model_Solicitud_Estados::info($estado);
		return '<span class="badge st-' . self::e($clave) . '"><span class="badge__text">' . self::e($e['nombre']) . '</span></span>';
	}

	/** Clase CSS del estado, para pintar otros elementos con su color. */
	public static function claseEstado($estado)
	{
		return 'st-' . self::e(Core_Model_Solicitud_Estados::visible($estado));
	}

	/** "Nora Norte" -> "NN" */
	public static function iniciales($nombre)
	{
		$partes = preg_split('/\s+/u', trim((string) $nombre), -1, PREG_SPLIT_NO_EMPTY);
		$ini = '';
		foreach (array_slice($partes, 0, 2) as $p) {
			$ini .= mb_strtoupper(mb_substr($p, 0, 1));
		}
		return $ini ?: '·';
	}

	/**
	 * Pinta un componente de app/layout/partials/ui/ con variables explícitas:
	 * Core_Model_Ui::parcial('kpi', array('etiqueta' => ..., 'valor' => ...)).
	 */
	public static function parcial($nombre, array $datos = array())
	{
		$archivo = APP_PATH . 'layout/partials/ui/' . basename($nombre) . '.php';
		ob_start();
		(static function ($__archivo, $__datos) {
			extract($__datos, EXTR_SKIP);
			include $__archivo;
		})($archivo, $datos);
		return ob_get_clean();
	}

	public static function aviso($texto, $tipo = '', $icono = 'info')
	{
		return '<div class="aviso' . ($tipo ? ' aviso--' . $tipo : '') . '" role="' . ($tipo === 'error' ? 'alert' : 'status') . '">' . self::icono($icono) . '<div>' . nl2br(self::e($texto)) . '</div></div>';
	}

	public static function csrf()
	{
		return '<input type="hidden" name="csrf" value="' . self::e((new Core_Model_Csrf('app'))->generateCode('app')) . '">';
	}

	/** Fecha para personas. Acepta 'Y-m-d' y 'Y-m-d H:i[:s]'. */
	public static function fecha($valor, $hora = true)
	{
		$t = $valor ? strtotime(str_replace('T', ' ', $valor)) : false;
		return $t ? date($hora && strlen($valor) > 10 ? 'd/m/Y H:i' : 'd/m/Y', $t) : '';
	}

	/** "Hace 5 min", "Ayer, 14:30"; lo mas viejo, con su fecha. */
	public static function hace($fecha)
	{
		$t = strtotime($fecha);
		$s = time() - $t;
		if ($s < 60) {
			return 'Ahora';
		}
		if ($s < 3600) {
			return 'Hace ' . intdiv($s, 60) . ' min';
		}
		if (date('Y-m-d', $t) === date('Y-m-d')) {
			return 'Hoy, ' . date('H:i', $t);
		}
		return date('Y-m-d', $t) === date('Y-m-d', strtotime('yesterday')) ? 'Ayer, ' . date('H:i', $t) : self::fecha($fecha);
	}

	public static function e($valor)
	{
		return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
	}
}
