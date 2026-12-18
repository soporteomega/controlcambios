<?php

/**
 * Da forma a lo que llega del formulario y lo valida contra la definicion.
 * Limpiar nunca rechaza: un borrador se puede guardar a medias.
 */
class Core_Model_Formato_Validador
{
	const MAX_FILAS = 100;
	const MAX_TEXTO = 10000;

	/** Deja solo campos de la seccion, con la forma correcta. */
	public static function limpiar(array $seccion, array $entrada)
	{
		$limpio = array();
		foreach ($seccion['campos'] as $c) {
			$v = isset($entrada[$c['clave']]) ? $entrada[$c['clave']] : null;
			if ($c['tipo'] === 'archivo' || !empty($c['plan_total'])) {
				continue;
			}
			if ($c['tipo'] === 'tabla') {
				$plan = Core_Model_Formato_Plan::esPlan($c);
				$limpio[$c['clave']] = array();
				foreach (array_slice(is_array($v) ? array_values($v) : array(), 0, self::MAX_FILAS) as $fila) {
					$nueva = array();
					foreach ($c['columnas'] as $col) {
						// En un plan, fin y celular se calculan; el inicio solo se guarda si es fijo.
						if ($col['tipo'] !== 'calculado' && (!$plan || !in_array($col['clave'], array('fin', 'celular', 'inicio'), true))) {
							$nueva[$col['clave']] = self::_valor($col, is_array($fila) && isset($fila[$col['clave']]) ? $fila[$col['clave']] : '');
						}
					}
					if ($plan) {
						$fijo = is_array($fila) && isset($fila['fijo']) && $fila['fijo'] === 'si';
						$nueva['inicio'] = $fijo ? self::_valor(array('tipo' => 'fecha_hora'), isset($fila['inicio']) ? $fila['inicio'] : '') : '';
						$nueva['fijo'] = $fijo ? 'si' : '';
					}
					if (array_filter(array_diff_key($nueva, array('fijo' => 1)), fn($x) => $x !== '')) {
						$limpio[$c['clave']][] = $nueva;
					}
				}
			} elseif ($c['tipo'] === 'multiple') {
				$opciones = array_column($c['opciones'], 'valor');
				$limpio[$c['clave']] = array_values(array_intersect($opciones, is_array($v) ? array_filter($v, 'is_string') : array()));
			} else {
				$limpio[$c['clave']] = self::_valor($c, $v);
			}
		}
		return $limpio;
	}

	protected static function _valor(array $c, $v)
	{
		$v = is_scalar($v) ? trim(str_replace("\r\n", "\n", (string) $v)) : '';
		$v = mb_substr(mb_scrub($v, 'UTF-8'), 0, self::MAX_TEXTO);
		switch ($c['tipo']) {
			case 'numero': case 'moneda':
				return str_replace(',', '.', $v);
			case 'duracion':
				return ctype_digit($v) && (int) $v > 0 ? (string) min((int) $v, Core_Model_Formato_Plan::MAX_MINUTOS) : '';
			case 'fecha_hora':
				return str_replace('T', ' ', $v);
			case 'lista': case 'si_no':
				$opciones = $c['tipo'] === 'si_no' ? array('si', 'no') : array_column($c['opciones'], 'valor');
				return in_array($v, $opciones, true) ? $v : '';
		}
		return $v;
	}

	/**
	 * @param array $valores  todas las respuestas de la solicitud: las condiciones miran otras secciones
	 * @param array $contexto critica (bool), archivos (campo => cantidad)
	 * @return array 'campo' o 'campo.fila.columna' => mensaje
	 */
	public static function validar(array $seccion, array $valores, array $contexto = array())
	{
		$errores = array();
		foreach ($seccion['campos'] as $c) {
			if (!Core_Model_Formato::visible($c, $valores) || !empty($c['plan_total'])) {
				continue;
			}
			$clave = $c['clave'];
			$v = isset($valores[$clave]) ? $valores[$clave] : '';
			$obligatorio = !empty($c['obligatorio']);
			if ($c['tipo'] === 'archivo') {
				if ($obligatorio && empty($contexto['archivos'][$clave])) {
					$errores[$clave] = 'Adjunte al menos un archivo.';
				}
			} elseif ($c['tipo'] === 'tabla') {
				$minimo = isset($c['minimo']) ? (int) $c['minimo'] : ($obligatorio ? 1 : 0);
				$v = is_array($v) ? $v : array();
				if (count($v) < $minimo) {
					$errores[$clave] = $minimo === 1 ? 'Agregue al menos una fila.' : "Agregue al menos $minimo filas.";
				}
				self::_tabla($c, $v, $contexto, $errores, $valores);
			} elseif ($c['tipo'] === 'multiple') {
				if ($obligatorio && !$v) {
					$errores[$clave] = 'Elija al menos una opción.';
				}
			} elseif ($m = self::_campo($c, $v, $contexto)) {
				$errores[$clave] = $m;
			}
		}
		return $errores;
	}

	protected static function _tabla(array $c, array $filas, array $contexto, array &$errores, array $valores = array())
	{
		if (Core_Model_Formato_Plan::esPlan($c)) {
			return self::_plan($c, $filas, $contexto, $errores, $valores);
		}
		$anterior = array();
		foreach ($filas as $i => $fila) {
			foreach ($c['columnas'] as $col) {
				if ($col['tipo'] === 'calculado') {
					continue;
				}
				$k = $col['clave'];
				$v = isset($fila[$k]) ? $fila[$k] : '';
				$m = self::_campo($col, $v, $contexto);
				if (!$m && $v !== '' && !empty($col['despues_de']) && !empty($fila[$col['despues_de']]) && strtotime($v) <= strtotime($fila[$col['despues_de']])) {
					$m = 'Debe ser posterior al inicio.';
				}
				if (!$m && $v !== '' && !empty($col['orden'])) {
					// Contra el fin de la fila anterior, para que las tareas no salten de fecha.
					if (isset($anterior[$k]) && strtotime($v) < $anterior[$k]) {
						$m = 'Empieza antes de que termine la tarea anterior.';
					}
					$fin = array_filter($c['columnas'], fn($x) => isset($x['despues_de']) && $x['despues_de'] === $k);
					$fin = $fin ? reset($fin)['clave'] : $k;
					$anterior[$k] = strtotime(!empty($fila[$fin]) ? $fila[$fin] : $v) ?: null;
				}
				if ($m) {
					$errores["{$c['clave']}.$i.$k"] = $m;
				}
			}
		}
	}

	/** Tareas de un plan: sus horas ya vienen calculadas (Core_Model_Formato_Plan::completar). */
	protected static function _plan(array $c, array $filas, array $contexto, array &$errores, array $valores)
	{
		$p = $c['plan'];
		if (isset($p['desde']) && $filas && empty($valores[$p['desde']])) {
			$errores[$c['clave']] = 'Las horas salen del inicio de la ventana, que aún no está definido.';
		}
		$sigue = isset($p['sigue']) && !empty($valores[$p['sigue']]) && is_array($valores[$p['sigue']]) ? end($valores[$p['sigue']]) : null;
		$anterior = $sigue ? (isset($sigue['fin']) && $sigue['fin'] !== '' ? $sigue['fin'] : $sigue['inicio']) : (isset($p['desde'], $valores[$p['desde']]) ? $valores[$p['desde']] : '');
		foreach (array_values($filas) as $i => $f) {
			$e = array();
			foreach ($c['columnas'] as $col) {
				$k = $col['clave'];
				if (in_array($k, array('fin', 'celular', 'inicio'), true)) {
					continue;
				}
				$v = isset($f[$k]) ? $f[$k] : '';
				if ($m = self::_campo($col, $v, $contexto)) {
					$e[$k] = $m;
				}
			}
			if (isset($f['fijo']) && $f['fijo'] === 'si') {
				if ($m = self::_campo(array('tipo' => 'fecha_hora', 'obligatorio' => true), isset($f['inicio']) ? $f['inicio'] : '', $contexto)) {
					$e['inicio'] = $m;
				} elseif ($anterior !== '' && strtotime($f['inicio']) < strtotime($anterior)) {
					$e['inicio'] = $i === 0 && !$sigue ? 'Empieza antes de la ventana.' : 'Empieza antes de que termine la tarea anterior.';
				}
			}
			foreach ($e as $k => $m) {
				$errores["{$c['clave']}.$i.$k"] = $m;
			}
			$anterior = isset($f['fin']) && $f['fin'] !== '' ? $f['fin'] : (isset($f['inicio']) ? $f['inicio'] : $anterior);
		}
	}

	protected static function _campo(array $c, $v, array $contexto)
	{
		if ($v === '' || $v === null) {
			if (empty($c['obligatorio'])) {
				return '';
			}
			return $c['tipo'] === 'duracion' ? 'Escriba los minutos.' : (in_array($c['tipo'], array('lista', 'si_no')) ? 'Elija una opción.' : 'Este campo es obligatorio.');
		}
		switch ($c['tipo']) {
			case 'correo':
				return filter_var($v, FILTER_VALIDATE_EMAIL) ? '' : 'Escriba un correo válido.';
			case 'telefono':
				return preg_match('/^[0-9+() .\-]{7,30}( ?ext\.? ?\d+)?$/i', $v) ? '' : 'Escriba un teléfono válido.';
			case 'numero': case 'moneda':
				if (!is_numeric($v)) {
					return 'Escriba un número.';
				}
				return isset($c['minimo']) && $v < $c['minimo'] ? 'Debe ser ' . str_replace('.', ',', $c['minimo']) . ' o más.' : '';
			case 'fecha':
				return self::_fecha($v, 'Y-m-d') ? '' : 'Escriba una fecha válida.';
			case 'hora':
				return self::_fecha($v, 'H:i') ? '' : 'Escriba una hora válida.';
			case 'fecha_hora':
				if (!self::_fecha($v, 'Y-m-d H:i')) {
					return 'Escriba una fecha y hora válidas.';
				}
				return !empty($c['futura']) && empty($contexto['critica']) && strtotime($v) < time() ? 'Debe ser una fecha futura, salvo que la urgencia sea crítica.' : '';
			case 'texto':
				return mb_strlen($v) > 500 ? 'Máximo 500 caracteres.' : '';
		}
		return '';
	}

	protected static function _fecha($v, $formato)
	{
		$d = DateTime::createFromFormat('!' . $formato, $v);
		return $d && $d->format($formato) === $v;
	}
}
