<?php

/**
 * Componente "repeater": un solo contenedor para cualquier tabla del formato.
 * Tres formas, segun las columnas:
 *   plan   tareas con hora calculada (Core_Model_Formato_Plan)
 *   fila   hasta 3 columnas: una linea por fila, con encabezado de columnas (entregables, responsables)
 *   bloque mas columnas: un bloque por fila con su titulo (riesgos, costos)
 * Los nombres de los campos son los de siempre: c[tabla][n][columna]. Sin JavaScript
 * todo se puede llenar, agregar (con el boton que guarda) y enviar.
 */
class Core_Model_Formato_Repetidor
{
	const OTRO = '__otro';

	protected static function _e($v)
	{
		return Core_Model_Ui::e($v);
	}

	public static function forma(array $c)
	{
		if (Core_Model_Formato_Plan::esPlan($c)) {
			return 'plan';
		}
		return count(array_filter($c['columnas'], fn($x) => $x['tipo'] !== 'calculado')) <= 3 ? 'fila' : 'bloque';
	}

	protected static function _nombreFila(array $c)
	{
		return !empty($c['fila']) ? $c['fila'] : 'Fila';
	}

	/** "la primera tarea", "el primer riesgo" */
	protected static function _primera(array $c)
	{
		$n = mb_strtolower(self::_nombreFila($c));
		return (mb_substr($n, -1) === 'a' ? 'la primera ' : 'el primer ') . $n;
	}

	/**
	 * @param array $contexto ventana (inicio, para mostrar horas), proveedor (nombre de la empresa),
	 *                        contactos (nombre => celular)
	 */
	public static function pintar(array $c, $v, $nombre, $ruta, array $errores, array $valores, array $contexto)
	{
		$e = fn($x) => self::_e($x);
		$forma = self::forma($c);
		$filas = is_array($v) ? array_values($v) : array();
		if ($forma === 'plan') {
			$contexto['contactos'] = Core_Model_Formato_Plan::contactos($c, $valores) + (isset($contexto['contactos']) ? $contexto['contactos'] : array());
		}
		$pintar = fn($fila, $i, $err) => $forma === 'plan' ? self::_tarea($c, $fila, $i, $nombre, $ruta, $err, $contexto)
			: self::_fila($c, $fila, $i, $nombre, $ruta, $err, $forma, $contexto);
		$h = '<div class="rep__caja">';
		if ($forma !== 'bloque') {
			$h .= '<div class="rep__cabeza" aria-hidden="true"><span></span>' . ($forma === 'plan' ? '<span>Hora</span>' : '');
			foreach (self::_columnas($c, $forma) as $col) {
				$h .= '<span>' . $e($col['etiqueta']) . (empty($col['obligatorio']) ? ' <em>(opcional)</em>' : '') . '</span>';
			}
			$h .= '<span></span></div>';
		}
		$atributos = $forma === 'plan' ? self::_atributosPlan($c) : '';
		$h .= '<ol class="rep__filas" data-filas="' . $e($c['clave']) . '"' . $atributos . '>';
		foreach ($filas as $i => $f) {
			$h .= $pintar($f, $i, $errores);
		}
		$h .= '</ol>';
		$ejemplo = self::_ejemplo($c);
		$agregar = fn($texto, $clase) => '<button class="' . $clase . '" name="agregar" value="' . $e($c['clave']) . '" data-agregar="' . $e($c['clave']) . '">' . Core_Model_Ui::icono('mas') . $e($texto) . '</button>';
		$h .= '<div class="rep__vacio">' . ($ejemplo !== '' ? '<p>Por ejemplo: <span>' . $e($ejemplo) . '</span></p>' : '') . $agregar('Agregar ' . self::_primera($c), 'btn btn--borde') . '</div>';
		$h .= '<div class="rep__pie">' . $agregar('Agregar ' . mb_strtolower(self::_nombreFila($c)), 'rep__agregar')
			. ($forma === 'plan' ? '<p class="rep__resumen num" data-resumen>' . $e(self::_resumen($filas, isset($contexto['ventana']) ? $contexto['ventana'] : '')) . '</p>' : '') . '</div>';
		$h .= '</div><template>' . $pintar(array(), '__i__', array()) . '</template>';
		if ($forma !== 'plan' && self::_conResponsable($c) && !empty($contexto['contactos'])) {
			$h .= self::_sugeridos($c['clave'], array_keys($contexto['contactos']), $contexto['contactos']);
		}
		return $h;
	}

	protected static function _columnas(array $c, $forma)
	{
		if ($forma === 'plan') {
			return array_values(array_filter($c['columnas'], fn($x) => in_array($x['clave'], array('tarea', 'duracion', 'responsable'), true)));
		}
		return $c['columnas'];
	}

	protected static function _ejemplo(array $c)
	{
		$col = self::_columnas($c, self::forma($c))[0];
		return isset($col['ejemplo']) ? $col['ejemplo'] : '';
	}

	protected static function _conResponsable(array $c)
	{
		$k = array_column($c['columnas'], 'clave');
		return in_array('responsable', $k, true) && in_array('celular', $k, true);
	}

	protected static function _sugeridos($clave, array $nombres, array $celulares = array())
	{
		$h = '<datalist id="sugeridos_' . self::_e($clave) . '" data-sugeridos>';
		foreach ($nombres as $n) {
			$h .= '<option value="' . self::_e($n) . '"' . (isset($celulares[$n]) ? ' data-celular="' . self::_e($celulares[$n]) . '"' : '') . '>';
		}
		return $h . '</datalist>';
	}

	/** Ancho de cada columna en la rejilla de una fila. */
	protected static function _rejilla(array $c)
	{
		$areas = 0;
		$r = array('28px');
		foreach ($c['columnas'] as $col) {
			switch ($col['tipo']) {
				case 'area': $r[] = ++$areas === 1 ? 'minmax(0, 1fr)' : 'minmax(0, 1.5fr)'; break;
				case 'telefono': $r[] = '168px'; break;
				case 'numero': $r[] = '104px'; break;
				case 'moneda': case 'calculado': $r[] = '140px'; break;
				case 'fecha': case 'hora': $r[] = '160px'; break;
				default: $r[] = 'minmax(0, 1fr)';
			}
		}
		$r[] = '32px';
		return implode(' ', $r);
	}

	public static function estilo(array $c)
	{
		return self::forma($c) === 'fila' ? ' style="--rep-cols: ' . self::_rejilla($c) . '"' : '';
	}

	/** Id, error y atributos de accesibilidad de un control de fila. */
	protected static function _id($ruta, $i, $k)
	{
		return 'f_' . str_replace('.', '_', "$ruta.$i.$k");
	}

	protected static function _error($ruta, $i, $k, array $errores)
	{
		$r = "$ruta.$i.$k";
		return '<p class="campo__error" id="' . self::_id($ruta, $i, $k) . '_e" data-error="' . self::_e($r) . '">' . self::_e(isset($errores[$r]) ? $errores[$r] : '') . '</p>';
	}

	protected static function _aria($ruta, $i, $k, array $errores, $obligatorio, $etiqueta = '')
	{
		$id = self::_id($ruta, $i, $k);
		return "id=\"$id\" aria-describedby=\"{$id}_e\"" . (isset($errores["$ruta.$i.$k"]) && $errores["$ruta.$i.$k"] !== '' ? ' aria-invalid="true"' : '')
			. ($obligatorio ? ' aria-required="true"' : '') . ($etiqueta !== '' ? ' aria-label="' . self::_e($etiqueta) . '"' : '');
	}

	/** El control de una columna, sin etiqueta. */
	protected static function _control(array $col, $v, $nombre, $aria, $c, $i)
	{
		$e = fn($x) => self::_e($x);
		$ph = isset($col['ejemplo']) ? ' placeholder="' . $e($col['ejemplo']) . '"' : '';
		$n = 'name="' . $e($nombre) . '"';
		switch ($col['tipo']) {
			case 'area':
				return "<textarea class=\"control\" $n $aria rows=\"2\" maxlength=\"" . Core_Model_Formato_Validador::MAX_TEXTO . "\"$ph>" . $e($v) . '</textarea>';
			case 'lista':
				$h = "<select class=\"control\" $n $aria><option value=\"\">Elija…</option>";
				foreach ($col['opciones'] as $o) {
					$h .= '<option value="' . $e($o['valor']) . '"' . ((string) $v === (string) $o['valor'] ? ' selected' : '') . '>' . $e($o['texto']) . '</option>';
				}
				return $h . '</select>';
			case 'si_no':
				return "<select class=\"control\" $n $aria><option value=\"\">Elija…</option><option value=\"si\"" . ($v === 'si' ? ' selected' : '') . '>Sí</option><option value="no"' . ($v === 'no' ? ' selected' : '') . '>No</option></select>';
			case 'calculado':
				return "<output class=\"control control--calculado num\" $aria data-producto=\"" . $e(implode(',', $col['producto'])) . '">' . $e($v === '' ? '—' : Core_Model_Formato::texto($col, $v)) . '</output>';
		}
		$tipos = array('fecha' => 'date', 'hora' => 'time', 'fecha_hora' => 'datetime-local', 'correo' => 'email', 'telefono' => 'tel');
		$extra = in_array($col['tipo'], array('numero', 'moneda')) ? ' inputmode="decimal"' : ($col['tipo'] === 'telefono' ? ' inputmode="tel" autocomplete="off"' : ' maxlength="500"');
		if ($col['clave'] === 'responsable' && self::_conResponsable($c)) {
			$extra .= ' list="sugeridos_' . $e($c['clave']) . '" autocomplete="off" data-sugerir-celular';
		}
		return "<input class=\"control" . (in_array($col['tipo'], array('numero', 'moneda', 'telefono')) ? ' num' : '') . "\" $n $aria type=\"" . (isset($tipos[$col['tipo']]) ? $tipos[$col['tipo']] : 'text') . '" value="' . $e($col['tipo'] === 'fecha_hora' ? str_replace(' ', 'T', (string) $v) : $v) . "\"$extra$ph>";
	}

	protected static function _asa(array $c, $i)
	{
		$t = mb_strtolower(self::_nombreFila($c));
		$n = is_int($i) ? $i + 1 : '';
		return '<button type="button" class="rep__asa" data-arrastrar aria-label="Mover ' . self::_e("$t $n") . '. También con Alt y las flechas"><span class="rep__n num" data-numero>' . $n . '</span>' . Core_Model_Ui::icono('arrastrar') . '</button>';
	}

	protected static function _quitar(array $c, $i)
	{
		$t = mb_strtolower(self::_nombreFila($c));
		return '<button type="button" class="rep__quitar" data-quitar aria-label="Eliminar ' . self::_e($t . (is_int($i) ? ' ' . ($i + 1) : '')) . '">' . Core_Model_Ui::icono('basura') . '</button>';
	}

	protected static function _fila(array $c, array $fila, $i, $nombre, $ruta, array $errores, $forma, array $contexto)
	{
		$valor = fn($col) => $col['tipo'] === 'calculado' ? Core_Model_Formato::calcular($col, $fila) : (isset($fila[$col['clave']]) ? $fila[$col['clave']] : '');
		$celda = function ($col, $conEtiqueta) use ($c, $i, $nombre, $ruta, $errores, $valor) {
			$k = $col['clave'];
			$id = self::_id($ruta, $i, $k);
			$control = self::_control($col, $valor($col), "{$nombre}[$i][$k]", self::_aria($ruta, $i, $k, $errores, !empty($col['obligatorio']), $conEtiqueta ? '' : $col['etiqueta']), $c, $i);
			$etiqueta = $conEtiqueta ? '<label class="campo__etiqueta" for="' . $id . '">' . self::_e($col['etiqueta']) . (empty($col['obligatorio']) ? ' <em>(opcional)</em>' : '') . '</label>' : '';
			return '<div class="rep__celda rep__celda--' . self::_e($col['tipo']) . '"' . ($conEtiqueta ? '' : ' data-etiqueta="' . self::_e($col['etiqueta'] . (empty($col['obligatorio']) ? ' (opcional)' : '')) . '"') . '>' . $etiqueta . $control . self::_error($ruta, $i, $k, $errores) . '</div>';
		};
		if ($forma === 'fila') {
			$h = '<li class="rep__fila" data-fila>' . self::_asa($c, $i);
			foreach ($c['columnas'] as $col) {
				$h .= $celda($col, false);
			}
			return $h . self::_quitar($c, $i) . '</li>';
		}
		// Bloque: titulo, las dos primeras columnas largas lado a lado ("qué pasa" → "cómo se reduce") y el resto en rejilla.
		$titulo = self::_nombreFila($c);
		$h = '<li class="rep__fila rep__fila--bloque" data-fila><div class="rep__bloque-cabeza">' . self::_asa($c, $i)
			. '<strong data-titulo="' . self::_e($titulo) . '">' . self::_e($titulo . (is_int($i) ? ' ' . ($i + 1) : '')) . '</strong>' . self::_quitar($c, $i) . '</div><div class="rep__bloque-cuerpo">';
		$areas = array_values(array_filter($c['columnas'], fn($x) => $x['tipo'] === 'area'));
		$par = count($areas) >= 2 ? array_slice($areas, 0, 2) : array();
		if ($par) {
			$h .= '<div class="rep__par">' . $celda($par[0], true) . '<span class="rep__flecha" aria-hidden="true">' . Core_Model_Ui::icono('flecha-der') . '</span>' . $celda($par[1], true) . '</div>';
		}
		$h .= '<div class="rep__resto">';
		foreach ($c['columnas'] as $col) {
			if (!in_array($col, $par, true)) {
				$h .= $celda($col, true);
			}
		}
		return $h . '</div></div></li>';
	}

	/* ---------- Planes ---------- */

	protected static function _atributosPlan(array $c)
	{
		$p = $c['plan'];
		return ' data-plan="' . self::_e($c['clave']) . '"' . (isset($p['contactos']) ? ' data-contactos="' . self::_e($p['contactos']) . '"' : '')
			. (isset($p['sigue']) ? ' data-sigue="' . self::_e($p['sigue']) . '"' : '') . (!empty($p['contingencia']) ? ' data-contingencia' : '');
	}

	/** "Inicio 22:00 · 1 h 15 min · Fin 23:15" de un plan. */
	protected static function _resumen(array $filas, $base)
	{
		$a = $filas && !empty($filas[0]['inicio']) ? $filas[0]['inicio'] : '';
		$ultima = $filas ? end($filas) : array();
		$b = !empty($ultima['fin']) ? $ultima['fin'] : '';
		if ($a === '') {
			return $filas ? 'Sin horas: falta el inicio de la ventana o una duración' : '';
		}
		$min = $b ? (int) ((strtotime($b) - strtotime($a)) / 60) : 0;
		return 'Inicio ' . Core_Model_Formato_Pintor::hora($a, $base) . ' · Duración ' . (Core_Model_Formato_Plan::texto($min) ?: '—') . ' · Fin ' . ($b ? Core_Model_Formato_Pintor::hora($b, $base) : '—');
	}

	/** "00:15", con "+1" si cae al dia siguiente del inicio de la ventana. Devuelve HTML ya escapado. */
	protected static function _horaCorta($valor, $base)
	{
		$t = strtotime($valor);
		if (!$t) {
			return '';
		}
		$dias = $base !== '' ? (int) round((strtotime(substr($valor, 0, 10)) - strtotime(substr($base, 0, 10))) / 86400) : 0;
		return date('H:i', $t) . ($dias > 0 ? '<sup>+' . $dias . '</sup>' : '');
	}

	/** Opciones de responsable: los contactos de la seccion, OPAIN y la empresa del proveedor. */
	public static function responsables(array $contexto)
	{
		$r = array_keys(isset($contexto['contactos']) ? $contexto['contactos'] : array());
		foreach (array('OPAIN', isset($contexto['proveedor']) ? (string) $contexto['proveedor'] : '') as $x) {
			if ($x !== '' && !in_array($x, $r, true)) {
				$r[] = $x;
			}
		}
		return $r;
	}

	protected static function _tarea(array $c, array $f, $i, $nombre, $ruta, array $errores, array $contexto)
	{
		$e = fn($x) => self::_e($x);
		$col = array_column($c['columnas'], null, 'clave');
		$valor = fn($k) => isset($f[$k]) ? (string) $f[$k] : '';
		$nm = fn($k) => $e("{$nombre}[$i][$k]");
		$base = isset($contexto['ventana']) ? $contexto['ventana'] : '';
		$fijo = $valor('fijo') === 'si';
		$ejemplo = isset($col['tarea']['ejemplo']) ? ' placeholder="' . $e($col['tarea']['ejemplo']) . '"' : ' placeholder="Qué se hace"';

		// Responsable: lista con OPAIN, la empresa y los contactos; "Otro…" abre el texto libre.
		// El campo que se envia es el de texto: sin JavaScript se escribe directo.
		$opciones = self::responsables($contexto);
		$contactos = array_keys(isset($contexto['contactos']) ? $contexto['contactos'] : array());
		$actual = $valor('responsable');
		$otro = $actual !== '' && !in_array($actual, $opciones, true);
		$sel = '<select class="control" data-elegir-responsable hidden aria-label="Responsable"><option value="">Elija…</option>';
		foreach ($opciones as $o) {
			$sel .= '<option value="' . $e($o) . '"' . (in_array($o, $contactos, true) ? ' data-contacto' : '') . ($actual === $o ? ' selected' : '') . '>' . $e($o) . '</option>';
		}
		$sel .= '<option value="' . self::OTRO . '"' . ($otro ? ' selected' : '') . '>Otro…</option></select>';

		$atajos = '<div class="atajos" data-atajos hidden>' . implode('', array_map(fn($m) => '<button type="button" tabindex="-1" data-atajo="' . $m . '">' . $m . '</button>', array(5, 10, 15, 30))) . '</div>';
		$hora = fn($k) => $valor($k) !== '' ? self::_horaCorta($valor($k), $base) : '';

		return '<li class="rep__fila tarea" data-fila>' . self::_asa($c, $i)
			. '<div class="tarea__hora">'
			. '<span class="tarea__ini num" data-hora-ini title="' . $e(Core_Model_Formato_Pintor::hora($valor('inicio'), '')) . '">' . ($hora('inicio') ?: '—') . '</span>'
			. '<span class="tarea__fin num" data-hora-fin title="' . $e(Core_Model_Formato_Pintor::hora($valor('fin'), '')) . '">' . $hora('fin') . '</span>'
			. '<button type="button" class="tarea__pin" data-pin hidden aria-pressed="' . ($fijo ? 'true' : 'false') . '" aria-label="Fijar la hora de inicio de esta tarea">' . Core_Model_Ui::icono('pin') . '</button></div>'
			. '<div class="rep__celda tarea__tarea"><textarea class="control" rows="1" data-una-linea name="' . $nm('tarea') . '" ' . self::_aria($ruta, $i, 'tarea', $errores, true, 'Tarea') . ' maxlength="500"' . $ejemplo . '>' . $e($valor('tarea')) . '</textarea>' . self::_error($ruta, $i, 'tarea', $errores) . '</div>'
			. '<div class="rep__celda tarea__duracion"><span class="minutos"><input class="control num" type="number" inputmode="numeric" min="1" max="' . Core_Model_Formato_Plan::MAX_MINUTOS . '" step="5" name="' . $nm('duracion') . '" value="' . $e($valor('duracion')) . '" ' . self::_aria($ruta, $i, 'duracion', $errores, true, 'Duración en minutos') . ' placeholder="0" data-minutos><span aria-hidden="true">min</span></span>' . $atajos . self::_error($ruta, $i, 'duracion', $errores) . '</div>'
			. '<div class="rep__celda tarea__responsable">' . $sel . '<input class="control" name="' . $nm('responsable') . '" value="' . $e($actual) . '" maxlength="500" ' . self::_aria($ruta, $i, 'responsable', $errores, true, 'Responsable') . ' placeholder="Quién la hace" autocomplete="off" data-responsable>' . self::_error($ruta, $i, 'responsable', $errores) . '</div>'
			. self::_quitar($c, $i)
			. '<div class="tarea__fija"><label class="tarea__fijar"><input type="checkbox" name="' . $nm('fijo') . '" value="si"' . ($fijo ? ' checked' : '') . ' data-fijo>Hora fija</label>'
			. '<label class="tarea__fija-etiqueta" for="' . self::_id($ruta, $i, 'inicio') . '">' . Core_Model_Ui::icono('pin') . 'Empieza a una hora fija</label>'
			. '<input class="control num" type="datetime-local" name="' . $nm('inicio') . '" value="' . $e($fijo ? str_replace(' ', 'T', $valor('inicio')) : '') . '" ' . self::_aria($ruta, $i, 'inicio', $errores, false) . ' data-inicio-fijo>'
			. self::_error($ruta, $i, 'inicio', $errores) . '</div>'
			. '</li>';
	}
}
