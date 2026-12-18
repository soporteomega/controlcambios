<?php

/**
 * Planes con horas calculadas. Un plan es una tabla con "plan" en su definicion:
 * cada tarea dice cuanto dura y quien la hace; el inicio y el fin salen solos.
 *
 *   plan.desde        campo fecha_hora donde empieza la cadena (el inicio de la ventana)
 *   plan.sigue        o bien, plan anterior: este empieza cuando aquel termina
 *   plan.contingencia no cuenta en la duracion del cambio (la reversion)
 *   plan.contactos    tabla de la misma seccion con nombre y celular
 *
 * Una tarea puede fijar su hora de inicio (fijo = si); las siguientes siguen desde ella.
 * Se guardan inicio, fin y celular ya calculados, asi el Excel y el PDF no cambian.
 */
class Core_Model_Formato_Plan
{
	const MAX_MINUTOS = 10080;
	const FORMATO = 'Y-m-d H:i';

	public static function esPlan(array $c)
	{
		return $c['tipo'] === 'tabla' && !empty($c['plan']);
	}

	/** Planes de un formato o de una seccion, en orden. */
	public static function planes(array $campos)
	{
		return array_values(array_filter($campos, fn($c) => self::esPlan($c)));
	}

	public static function texto($minutos)
	{
		if (!is_numeric($minutos) || (int) $minutos <= 0) {
			return '';
		}
		$h = intdiv((int) $minutos, 60);
		$m = (int) $minutos % 60;
		return trim(($h ? "$h h" : '') . ($m ? " $m min" : ''));
	}

	protected static function _hora($v)
	{
		$d = is_string($v) && $v !== '' ? DateTime::createFromFormat('!' . self::FORMATO, $v) : false;
		return $d && $d->format(self::FORMATO) === $v ? $d->getTimestamp() : null;
	}

	/** Nombre => celular de la tabla de contactos. */
	public static function contactos(array $plan, array $valores)
	{
		$k = isset($plan['plan']['contactos']) ? $plan['plan']['contactos'] : '';
		$r = array();
		foreach ($k !== '' && isset($valores[$k]) && is_array($valores[$k]) ? $valores[$k] : array() as $f) {
			if (isset($f['nombre']) && $f['nombre'] !== '') {
				$r[$f['nombre']] = isset($f['celular']) ? $f['celular'] : '';
			}
		}
		return $r;
	}

	/**
	 * Llena inicio, fin y celular de cada tarea, y los totales del cambio.
	 * @param array $campos todos los campos del formato (Core_Model_Formato::$campos)
	 */
	public static function completar(array $campos, array $valores)
	{
		$planes = self::planes($campos);
		if (!$planes) {
			return $valores;
		}
		self::_heredarContactos($planes, $valores);
		$fines = array();
		foreach ($planes as $p) {
			$k = $p['clave'];
			$filas = isset($valores[$k]) && is_array($valores[$k]) ? array_values($valores[$k]) : array();
			$contactos = self::contactos($p, $valores);
			$desde = isset($p['plan']['sigue']) ? (isset($fines[$p['plan']['sigue']]) ? $fines[$p['plan']['sigue']] : null) : self::_hora(isset($valores[$p['plan']['desde']]) ? $valores[$p['plan']['desde']] : '');
			$cursor = $desde;
			foreach ($filas as $i => $f) {
				if (!isset($f['duracion'])) {
					$f = self::_heredar($f, $cursor);
				}
				$fijo = isset($f['fijo']) && $f['fijo'] === 'si' ? self::_hora(isset($f['inicio']) ? $f['inicio'] : '') : null;
				$inicio = $fijo ?: $cursor;
				$minutos = isset($f['duracion']) && ctype_digit((string) $f['duracion']) ? (int) $f['duracion'] : 0;
				$fin = $inicio !== null && $minutos > 0 ? $inicio + $minutos * 60 : null;
				$f['inicio'] = $inicio !== null ? date(self::FORMATO, $inicio) : '';
				$f['fin'] = $fin !== null ? date(self::FORMATO, $fin) : '';
				// El responsable es texto libre: si coincide con un contacto, lleva su celular.
				$f['celular'] = isset($f['responsable']) && isset($contactos[$f['responsable']]) ? $contactos[$f['responsable']] : (isset($f['celular']) ? (string) $f['celular'] : '');
				$filas[$i] = $f;
				$cursor = $fin !== null ? $fin : $inicio;
			}
			$valores[$k] = $filas;
			$fines[$k] = $cursor;
		}
		// El cambio dura hasta que termina el ultimo plan que no es contingencia.
		$raiz = array_values(array_filter($planes, fn($p) => !isset($p['plan']['sigue'])));
		$inicio = $raiz ? self::_hora(isset($valores[$raiz[0]['plan']['desde']]) ? $valores[$raiz[0]['plan']['desde']] : '') : null;
		$fin = null;
		foreach ($planes as $p) {
			if (empty($p['plan']['contingencia']) && isset($fines[$p['clave']]) && $fines[$p['clave']] !== null) {
				$fin = max((int) $fin, $fines[$p['clave']]);
			}
		}
		foreach ($campos as $c) {
			if (!empty($c['plan_total'])) {
				$valores[$c['clave']] = $inicio !== null && $fin !== null && $fin > $inicio ? (string) round(($fin - $inicio) / 3600, 2) : '';
			}
		}
		return $valores;
	}

	/**
	 * Tarea guardada antes de que hubiera horas calculadas: la duracion sale de su
	 * inicio y su fin, y si no empezaba donde terminaba la anterior, queda fija.
	 */
	protected static function _heredar(array $f, $cursor)
	{
		$a = self::_hora(isset($f['inicio']) ? $f['inicio'] : '');
		$b = self::_hora(isset($f['fin']) ? $f['fin'] : '');
		$f['duracion'] = $a !== null && $b !== null && $b > $a ? (string) min(self::MAX_MINUTOS, intdiv($b - $a, 60)) : '';
		$f['fijo'] = $a !== null && $a !== $cursor ? 'si' : '';
		return $f;
	}

	/** Si los contactos nunca se guardaron, salen de los responsables que ya tenian las tareas. */
	protected static function _heredarContactos(array $planes, array &$valores)
	{
		foreach ($planes as $p) {
			$k = isset($p['plan']['contactos']) ? $p['plan']['contactos'] : '';
			if ($k === '' || !empty($valores[$k])) {
				continue;
			}
			$lista = array();
			foreach ($planes as $otro) {
				foreach (isset($valores[$otro['clave']]) && is_array($valores[$otro['clave']]) ? $valores[$otro['clave']] : array() as $f) {
					if (!isset($f['duracion']) && !empty($f['responsable']) && !isset($lista[$f['responsable']])) {
						$lista[$f['responsable']] = array('nombre' => $f['responsable'], 'celular' => isset($f['celular']) ? $f['celular'] : '');
					}
				}
			}
			if ($lista) {
				$valores[$k] = array_values($lista);
			}
		}
	}
}
