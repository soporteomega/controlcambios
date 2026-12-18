<?php

/** Pinta una seccion: para llenarla o para leerla. Todo sale escapado. */
class Core_Model_Formato_Pintor
{
	/** Inicio de la ventana de la seccion que se pinta: las horas de otro dia llevan la fecha. */
	protected static $_ventana = '';

	protected static function _e($v)
	{
		return Core_Model_Ui::e($v);
	}

	/**
	 * @param array $errores  como los de Core_Model_Formato_Validador::validar()
	 * @param array $contexto proveedor (nombre de la empresa) y contactos (nombre => celular), para sugerir responsables
	 */
	public static function formulario(array $seccion, array $valores, array $errores = array(), array $archivos = array(), array $contexto = array())
	{
		$h = self::cronograma($seccion, $valores, $errores) . '<div class="campos">';
		$contexto['ventana'] = self::$_ventana;
		$campos = array_values(array_filter($seccion['campos'], fn($c) => empty($c['plan_total']))); // la duracion la muestra el cronograma
		for ($i = 0; $i < count($campos); $i++) {
			$c = $campos[$i];
			if (Core_Model_Formato_Plan::esPlan($c)) {
				// Planes seguidos: pestañas (ejecucion, pruebas, reversion). Sin JavaScript se ven apilados.
				$grupo = array();
				while ($i < count($campos) && Core_Model_Formato_Plan::esPlan($campos[$i])) {
					$grupo[] = $campos[$i++];
				}
				$i--;
				$h .= self::_pestanas($grupo, $valores, $errores, $contexto);
				continue;
			}
			$h .= self::_campo($c, isset($valores[$c['clave']]) ? $valores[$c['clave']] : null, "c[{$c['clave']}]", $c['clave'], $errores, $valores, $archivos, $contexto);
		}
		return $h . '</div>';
	}

	protected static function _pestanas(array $planes, array $valores, array $errores, array $contexto)
	{
		$campos = '';
		$tabs = '';
		foreach ($planes as $n => $p) {
			$k = $p['clave'];
			$filas = isset($valores[$k]) && is_array($valores[$k]) ? count($valores[$k]) : 0;
			$conError = (bool) array_filter(array_keys($errores), fn($x) => $x === $k || strpos($x, "$k.") === 0);
			$corto = ucfirst(preg_replace('/^plan (de )?/i', '', $p['etiqueta']));
			$tabs .= '<button type="button" role="tab" class="seg__tab" id="tab_' . self::_e($k) . '" aria-controls="f_' . self::_e($k) . '_g" aria-selected="' . ($n ? 'false' : 'true') . '"' . ($n ? ' tabindex="-1"' : '') . ' data-pestana="' . self::_e($k) . '">'
				. self::_e($corto) . '<span class="seg__n num" data-conteo>' . $filas . '</span><span class="seg__punto" data-punto' . ($conError ? '' : ' hidden') . '><span class="sr-only">, con errores</span></span></button>';
			$campos .= self::_campo($p, isset($valores[$k]) ? $valores[$k] : null, "c[$k]", $k, $errores, $valores, array(), $contexto);
		}
		return '<div class="planes" data-pestanas><div class="seg" role="tablist" aria-label="Planes" hidden>' . $tabs . '</div>' . $campos . '</div>';
	}

	protected static function _campo(array $c, $v, $nombre, $ruta, array $errores, array $valores = array(), array $archivos = array(), array $contexto = array())
	{
		$e = fn($x) => self::_e($x);
		$id = 'f_' . str_replace('.', '_', $ruta);
		$error = isset($errores[$ruta]) ? $errores[$ruta] : '';
		$describe = trim((!empty($c['ayuda']) ? "{$id}_a " : '') . "{$id}_e");
		$attr = "id=\"$id\" name=\"" . $e($nombre) . "\" class=\"control\" aria-describedby=\"$describe\"" . ($error ? ' aria-invalid="true"' : '') . (!empty($c['obligatorio']) ? ' aria-required="true"' : '');
		$marca = !empty($c['obligatorio']) ? ' <span class="obligatorio" aria-hidden="true">*</span>' : '';
		$grupo = in_array($c['tipo'], array('si_no', 'multiple', 'tabla', 'archivo'));
		switch ($c['tipo']) {
			case 'area':
				$control = "<textarea $attr maxlength=\"" . Core_Model_Formato_Validador::MAX_TEXTO . '">' . $e($v) . '</textarea>';
				break;
			case 'lista':
				$control = "<select $attr><option value=\"\">Elija…</option>";
				foreach ($c['opciones'] as $o) {
					$control .= '<option value="' . $e($o['valor']) . '"' . ((string) $v === (string) $o['valor'] ? ' selected' : '') . '>' . $e($o['texto']) . '</option>';
				}
				$control .= '</select>';
				break;
			case 'si_no': case 'multiple':
				$multiple = $c['tipo'] === 'multiple';
				$control = '<div class="opciones">';
				foreach ($multiple ? $c['opciones'] : array(array('valor' => 'si', 'texto' => 'Sí'), array('valor' => 'no', 'texto' => 'No')) as $o) {
					$marcado = $multiple ? in_array($o['valor'], (array) $v, true) : $v === $o['valor'];
					$control .= '<label class="opcion"><input type="' . ($multiple ? 'checkbox' : 'radio') . '" name="' . $e($nombre . ($multiple ? '[]' : '')) . '" value="' . $e($o['valor']) . '"' . ($marcado ? ' checked' : '') . '>' . $e($o['texto']) . '</label>';
				}
				$control .= '</div>';
				break;
			case 'tabla':
				$control = Core_Model_Formato_Repetidor::pintar($c, $v, $nombre, $ruta, $errores, $valores, $contexto);
				break;
			case 'archivo':
				$control = '<ul class="pila" data-archivos="' . $e($c['clave']) . '">';
				foreach (isset($archivos[$c['clave']]) ? $archivos[$c['clave']] : array() as $a) {
					$control .= self::archivo($a, true);
				}
				$control .= '</ul><input class="control" type="file" multiple id="' . $id . '" name="archivos[' . $e($c['clave']) . '][]" aria-describedby="' . $describe . '" accept="' . $e('.' . implode(',.', array_keys(Core_Model_Adjunto::TIPOS))) . '">';
				break;
			case 'calculado':
				$control = '<output class="control num" id="' . $id . '" data-producto="' . $e(implode(',', $c['producto'])) . '">' . $e($v === null || $v === '' ? '—' : Core_Model_Formato::texto($c, $v)) . '</output>';
				break;
			default:
				$tipos = array('fecha' => 'date', 'hora' => 'time', 'fecha_hora' => 'datetime-local', 'correo' => 'email', 'telefono' => 'tel');
				$extra = in_array($c['tipo'], array('numero', 'moneda')) ? ' inputmode="decimal"' : ($c['tipo'] === 'texto' ? ' maxlength="500"' : '');
				$control = "<input $attr type=\"" . (isset($tipos[$c['tipo']]) ? $tipos[$c['tipo']] : 'text') . '" value="' . $e($c['tipo'] === 'fecha_hora' ? str_replace(' ', 'T', (string) $v) : $v) . "\"$extra>";
		}
		$condicion = !empty($c['condicion']['campo']) ? ' data-si="' . $e($c['condicion']['campo']) . '" data-vale="' . $e($c['condicion']['valor']) . '"' . (Core_Model_Formato::visible($c, $valores) ? '' : ' data-oculto') : '';
		$ancho = !empty($c['ancho']) && $c['ancho'] < 12 ? ' campo--' . (int) $c['ancho'] : '';
		$ayuda = !empty($c['ayuda']) ? "<p class=\"campo__ayuda\" id=\"{$id}_a\">" . $e($c['ayuda']) . '</p>' : '';
		$mensaje = "<p class=\"campo__error\" id=\"{$id}_e\" data-error=\"" . $e($ruta) . '">' . $e($error) . '</p>';
		$etiqueta = $e($c['etiqueta']) . $marca;
		if ($c['tipo'] === 'tabla') {
			$forma = Core_Model_Formato_Repetidor::forma($c);
			if (!empty($c['plan']['contingencia']) && !empty($c['ayuda'])) {
				$ayuda = "<p class=\"rep__aviso\" id=\"{$id}_a\">" . Core_Model_Ui::icono('info') . '<span>' . $e($c['ayuda']) . '</span></p>';
			}
			$panel = $forma === 'plan' ? ' role="tabpanel" aria-labelledby="tab_' . $e($c['clave']) . '"' : '';
			return "<fieldset class=\"campo rep rep--$forma\"$condicion tabindex=\"-1\" id=\"{$id}_g\" data-rep=\"" . $e($c['clave']) . '" data-nombre-fila="' . $e(mb_strtolower(!empty($c['fila']) ? $c['fila'] : 'fila')) . '"' . Core_Model_Formato_Repetidor::estilo($c) . "$panel><legend class=\"campo__etiqueta\">$etiqueta</legend>$ayuda$mensaje$control</fieldset>";
		}
		return $grupo
			? "<fieldset class=\"campo$ancho\"$condicion tabindex=\"-1\" id=\"{$id}_g\"><legend class=\"campo__etiqueta\">$etiqueta</legend>$ayuda$mensaje$control</fieldset>"
			: "<div class=\"campo$ancho\"$condicion><label class=\"campo__etiqueta\" for=\"$id\">$etiqueta</label>$control$ayuda$mensaje</div>";
	}

	public static function archivo($a, $quitar = false)
	{
		$id = Core_Model_IdCrypt::encrypt($a->adjunto_id);
		return '<li class="fila fila--entre" data-archivo="' . $id . '"><a class="fila" href="' . Core_Model_Zona::actual() . '/solicitud/adjunto?id=' . $id . '">' . Core_Model_Ui::icono('clip') . '<span class="texto">' . self::_e($a->adjunto_nombre) . '</span></a><span class="suave chico">' . self::_e(Core_Model_Adjunto::tamano($a->adjunto_tamano)) . '</span>'
			. ($quitar ? '<button class="btn btn--plano" name="quitar" value="' . $id . '" data-quitar-archivo="' . $id . '" aria-label="Quitar ' . self::_e($a->adjunto_nombre) . '">' . Core_Model_Ui::icono('basura') . '</button>' : '') . '</li>';
	}

	/** Solo lectura. Un campo condicional que no aplica no se muestra. */
	public static function lectura(array $seccion, array $valores, array $archivos = array())
	{
		$h = self::cronograma($seccion, $valores) . '<dl class="datos">';
		foreach ($seccion['campos'] as $c) {
			if (!Core_Model_Formato::visible($c, $valores) || !empty($c['plan_total'])) {
				continue;
			}
			$v = isset($valores[$c['clave']]) ? $valores[$c['clave']] : null;
			$ancho = in_array($c['tipo'], array('area', 'tabla', 'archivo', 'multiple')) ? ' class="ancho"' : '';
			$h .= "<div$ancho><dt>" . self::_e($c['etiqueta']) . '</dt><dd>';
			if ($c['tipo'] === 'archivo') {
				$lista = isset($archivos[$c['clave']]) ? $archivos[$c['clave']] : array();
				$h .= $lista ? '<ul>' . implode('', array_map(fn($a) => self::archivo($a), $lista)) . '</ul>' : 'Sin archivos';
			} elseif (Core_Model_Formato_Plan::esPlan($c)) {
				$h .= $v ? self::_planLectura($c, $v, $valores) : 'Sin diligenciar';
			} elseif ($c['tipo'] === 'tabla') {
				$h .= $v ? self::_tabla($c, $v) : 'Sin diligenciar';
			} else {
				$h .= self::_e(Core_Model_Formato::texto($c, $v)) ?: '<span class="suave">Sin diligenciar</span>';
			}
			$h .= '</dd></div>';
		}
		return $h . '</dl>';
	}

	protected static function _tabla(array $c, array $filas)
	{
		$h = '<div class="tabla-caja"><table class="tabla tabla--tarjetas"><thead><tr>';
		foreach ($c['columnas'] as $col) {
			$h .= '<th scope="col">' . self::_e($col['etiqueta']) . '</th>';
		}
		$h .= '</tr></thead><tbody>';
		foreach ($filas as $fila) {
			$h .= '<tr>';
			foreach ($c['columnas'] as $col) {
				$v = $col['tipo'] === 'calculado' ? Core_Model_Formato::calcular($col, $fila) : (isset($fila[$col['clave']]) ? $fila[$col['clave']] : '');
				$h .= '<td data-t="' . self::_e($col['etiqueta']) . '">' . self::_e(Core_Model_Formato::texto($col, $v)) . '</td>';
			}
			$h .= '</tr>';
		}
		return $h . '</tbody></table></div>';
	}

	/* ---------- Planes con horas calculadas (Core_Model_Formato_Plan) ---------- */

	/** "22:00", o con el dia si no es el de la ventana: "26 dic 00:15". */
	public static function hora($valor, $base = '')
	{
		$t = $valor ? strtotime($valor) : false;
		if (!$t) {
			return '';
		}
		$meses = array('ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic');
		return ($base !== '' && substr($valor, 0, 10) === substr($base, 0, 10) ? '' : (int) date('j', $t) . ' ' . $meses[date('n', $t) - 1] . ' ') . date('H:i', $t);
	}

	protected static function _minutos($a, $b)
	{
		$x = $a ? strtotime($a) : false;
		$y = $b ? strtotime($b) : false;
		return $x && $y && $y > $x ? (int) (($y - $x) / 60) : 0;
	}

	/** Linea de tiempo de la ventana. Solo si la seccion tiene planes; el JS la actualiza. */
	public static function cronograma(array $seccion, array $valores, array $errores = array())
	{
		$planes = Core_Model_Formato_Plan::planes($seccion['campos']);
		self::$_ventana = '';
		if (!$planes) {
			return '';
		}
		$raiz = array_values(array_filter($planes, fn($p) => isset($p['plan']['desde'])));
		$desde = $raiz && !empty($valores[$raiz[0]['plan']['desde']]) ? $valores[$raiz[0]['plan']['desde']] : '';
		$datos = array();
		$fin = '';
		$finTodo = '';
		$n = 0;
		foreach ($planes as $p) {
			$filas = isset($valores[$p['clave']]) && is_array($valores[$p['clave']]) ? $valores[$p['clave']] : array();
			$a = $filas && !empty($filas[0]['inicio']) ? $filas[0]['inicio'] : '';
			$ultima = $filas ? end($filas) : array();
			$b = !empty($ultima['fin']) ? $ultima['fin'] : '';
			$contingencia = !empty($p['plan']['contingencia']);
			if (!$contingencia && $b > $fin) {
				$fin = $b;
			}
			$finTodo = max($finTodo, $b);
			$datos[] = array($p, $a, $b, $contingencia, $contingencia ? 'contingencia' : (++$n === 1 ? 'uno' : 'dos'));
		}
		// La barra va en tiempo real, del inicio de la ventana al final de la reversion: las esperas se ven.
		$escala = self::_minutos($desde, $finTodo);
		$tramos = '';
		$leyenda = '';
		foreach ($datos as list($p, $a, $b, $contingencia, $clase)) {
			$min = self::_minutos($a, $b);
			$ini = $escala ? round(self::_minutos($desde, $a) * 100 / $escala, 2) : 0;
			$tramos .= '<span class="crono__tramo crono__tramo--' . $clase . '" data-tramo="' . self::_e($p['clave']) . '" style="--ini: ' . $ini . '; --ancho: ' . ($escala ? round($min * 100 / $escala, 2) : 0) . '"></span>';
			$leyenda .= '<li data-leyenda="' . self::_e($p['clave']) . '"><i class="crono__marca crono__marca--' . $clase . '"></i><span>' . self::_e($p['etiqueta']) . ($contingencia ? ', si falla' : '') . '</span>'
				. '<span class="num suave" data-leyenda-valor>' . self::_e(self::_textoTramo($min, $contingencia, $b, $desde)) . '</span></li>';
		}
		self::$_ventana = $desde;
		$total = self::_minutos($desde, $fin);
		$rango = $desde === '' ? 'Falta el inicio de la ventana: se indica en el paso anterior.' : self::hora($desde, '') . ($fin !== '' ? ' → ' . self::hora($fin, $desde) : '');
		return '<div class="crono" data-crono data-desde="' . self::_e($desde) . '">'
			. '<div class="crono__cabeza"><div><p class="crono__titulo">Ventana del cambio</p><p class="crono__rango num" data-crono-rango>' . self::_e($rango) . '</p></div>'
			. '<p class="crono__total"><strong class="num" data-crono-total>' . self::_e(Core_Model_Formato_Plan::texto($total) ?: '—') . '</strong><span>duración</span></p></div>'
			. '<div class="crono__barra" aria-hidden="true">' . $tramos . '</div>'
			. '<ul class="crono__leyenda">' . $leyenda . '</ul></div>';
	}

	protected static function _textoTramo($min, $contingencia, $fin, $desde)
	{
		if (!$min) {
			return 'Sin tareas';
		}
		return ($contingencia ? '+' : '') . Core_Model_Formato_Plan::texto($min) . ($contingencia && $fin ? ' · hasta ' . self::hora($fin, $desde) : '');
	}

	protected static function _planLectura(array $c, array $filas, array $valores)
	{
		$base = self::$_ventana;
		$h = '<div class="tabla-caja"><table class="tabla tabla--tarjetas tabla--plan"><thead><tr><th scope="col">N.º</th><th scope="col">Tarea</th><th scope="col">Horario</th><th scope="col">Duración</th><th scope="col">Responsable</th></tr></thead><tbody>';
		foreach (array_values($filas) as $i => $f) {
			$g = fn($k) => isset($f[$k]) ? (string) $f[$k] : '';
			$h .= '<tr><td data-t="N.º" class="num">' . ($i + 1) . '</td><td data-t="Tarea">' . self::_e($g('tarea')) . '</td>'
				. '<td data-t="Horario" class="num">' . self::_e(self::hora($g('inicio'), $base) . ($g('fin') !== '' ? ' → ' . self::hora($g('fin'), $base) : '')) . ($g('fijo') === 'si' ? ' <span class="suave chico">(hora fija)</span>' : '') . '</td>'
				. '<td data-t="Duración" class="num">' . self::_e(Core_Model_Formato_Plan::texto($g('duracion'))) . '</td>'
				. '<td data-t="Responsable">' . self::_e($g('responsable')) . ($g('celular') !== '' ? '<br><span class="suave chico num">' . self::_e($g('celular')) . '</span>' : '') . '</td></tr>';
		}
		return $h . '</tbody></table></div>';
	}
}
