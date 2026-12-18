<?php

/** Crea y publica versiones de formatos. Todo lo que llega del editor se valida aqui. */
class Core_Model_Formato_Constructor
{
	const CLAVE = '/^[a-z][a-z0-9_]{0,38}$/';
	const TIPOS_COLUMNA = array('texto', 'area', 'numero', 'moneda', 'fecha', 'hora', 'fecha_hora', 'correo', 'telefono', 'si_no', 'lista', 'calculado', 'duracion');

	protected static function _db()
	{
		return App::getDbConnection();
	}

	public static function version($id)
	{
		$r = self::_db()->execute('SELECT v.*, f.formato_codigo, f.formato_nombre, (SELECT COUNT(*) FROM solicitud WHERE solicitud_version = version_id) AS usos FROM formato_version v INNER JOIN formato f ON f.formato_id = v.version_formato WHERE version_id = ?', array((int) $id))->fetchAsObject();
		return $r ? $r[0] : null;
	}

	/** Deja solo lo que el motor entiende y revisa que sea coherente. */
	public static function normalizar($json)
	{
		$def = is_array($json) ? $json : json_decode((string) $json, true);
		if (!is_array($def) || empty($def['secciones']) || !is_array($def['secciones'])) {
			throw new Core_Model_Aviso('El formato necesita al menos una sección.');
		}
		if (count($def['secciones']) > 30) {
			throw new Core_Model_Aviso('Un formato admite hasta 30 secciones.');
		}
		$errores = array();
		$usadas = array();
		$secciones = array();
		foreach (array_values($def['secciones']) as $i => $s) {
			$titulo = self::_texto($s, 'titulo', 120);
			$donde = $titulo !== '' ? "«{$titulo}»" : 'Sección ' . ($i + 1);
			if ($titulo === '') {
				$errores[] = "$donde: escriba el título.";
			}
			$clave = self::_texto($s, 'clave', 39);
			if (!preg_match(self::CLAVE, $clave) || isset($usadas["s:$clave"])) {
				$errores[] = "$donde: su identificador falta o está repetido.";
			}
			$usadas["s:$clave"] = true;
			$nueva = array('clave' => $clave, 'numero' => self::_texto($s, 'numero', 5) ?: (string) ($i + 1), 'titulo' => $titulo, 'responsable' => isset($s['responsable'], Core_Model_Formato::RESPONSABLES[$s['responsable']]) ? $s['responsable'] : 'proveedor', 'ayuda' => self::_texto($s, 'ayuda', 500), 'campos' => array());
			$campos = isset($s['campos']) && is_array($s['campos']) ? $s['campos'] : array();
			if (!$campos) {
				$errores[] = "$donde: agregue al menos un campo.";
			}
			foreach (array_slice($campos, 0, 100) as $c) {
				$x = self::_campo(is_array($c) ? $c : array(), $donde, array_keys(Core_Model_Formato::TIPOS), $errores);
				if (isset($usadas[$x['clave']])) {
					$errores[] = "$donde: el identificador «{$x['clave']}» está repetido.";
				}
				$usadas[$x['clave']] = true;
				$nueva['campos'][] = $x;
			}
			$secciones[] = $nueva;
		}
		$def = array('secciones' => $secciones);
		if (!$errores) {
			self::_coherencia(new Core_Model_Formato($def), $errores);
		}
		if ($errores) {
			throw new Core_Model_Aviso('Corrija el formato:', array_slice($errores, 0, 12));
		}
		return $def;
	}

	protected static function _texto($a, $k, $max)
	{
		return isset($a[$k]) && is_scalar($a[$k]) ? mb_substr(trim((string) $a[$k]), 0, $max) : '';
	}

	protected static function _campo(array $c, $donde, array $tipos, array &$errores)
	{
		$etq = self::_texto($c, 'etiqueta', 190);
		$quien = "$donde, " . ($etq !== '' ? "«{$etq}»" : 'un campo');
		$x = array('clave' => self::_texto($c, 'clave', 39), 'tipo' => self::_texto($c, 'tipo', 20), 'etiqueta' => $etq, 'obligatorio' => !empty($c['obligatorio']));
		if ($etq === '') {
			$errores[] = "$quien: escriba la etiqueta.";
		}
		if (!preg_match(self::CLAVE, $x['clave'])) {
			$errores[] = "$quien: el identificador solo lleva minúsculas, números y guion bajo, y empieza con letra.";
		}
		if (!in_array($x['tipo'], $tipos, true)) {
			$errores[] = "$quien: elija el tipo.";
			return $x;
		}
		if (($a = self::_texto($c, 'ayuda', 500)) !== '') {
			$x['ayuda'] = $a;
		}
		if (($a = self::_texto($c, 'ejemplo', 190)) !== '') {
			$x['ejemplo'] = $a; // texto de ejemplo dentro del campo vacio
		}
		if (isset($c['ancho']) && in_array((int) $c['ancho'], array(3, 4, 6, 8), true)) {
			$x['ancho'] = (int) $c['ancho'];
		}
		if (isset($c['minimo']) && is_numeric($c['minimo'])) {
			$x['minimo'] = $c['minimo'] + 0;
		}
		foreach (array('futura', 'orden') as $k) {
			if (!empty($c[$k]) && $x['tipo'] === 'fecha_hora') {
				$x[$k] = true;
			}
		}
		foreach (array('despues_de', 'papel', 'perfil', 'fila') as $k) {
			if (($v = self::_texto($c, $k, 60)) !== '') {
				$x[$k] = $v;
			}
		}
		if (isset($x['perfil']) && !in_array($x['perfil'], array('user_names', 'user_cedula', 'area_nombre', 'user_cargo', 'user_email', 'user_telefono', 'user_telefono_oficina'), true)) {
			unset($x['perfil']);
		}
		if (!empty($c['condicion']['campo'])) {
			$x['condicion'] = array('campo' => self::_texto($c['condicion'], 'campo', 39), 'valor' => self::_texto($c['condicion'], 'valor', 60));
		}
		if (in_array($x['tipo'], array('lista', 'multiple'))) {
			$x['opciones'] = array();
			foreach (isset($c['opciones']) && is_array($c['opciones']) ? $c['opciones'] : array() as $o) {
				$t = self::_texto($o, 'texto', 190);
				$v = self::_texto($o, 'valor', 40);
				if ($t === '' || !preg_match('/^\w{1,40}$/', $v)) {
					$errores[] = "$quien: revise sus opciones.";
					break;
				}
				$x['opciones'][] = array('valor' => $v, 'texto' => $t);
			}
			$valores = array_column($x['opciones'], 'valor');
			if (!$valores || count($valores) !== count(array_unique($valores))) {
				$errores[] = "$quien: necesita opciones, y ninguna repetida.";
			}
		}
		if ($x['tipo'] === 'calculado') {
			$x['producto'] = array_values(array_filter(isset($c['producto']) && is_array($c['producto']) ? $c['producto'] : array(), 'is_string'));
		}
		if (!empty($c['plan_total']) && $x['tipo'] === 'numero') {
			$x['plan_total'] = true;
		}
		if (!empty($c['compacta']) && $x['tipo'] === 'tabla') {
			$x['compacta'] = true;
		}
		if (!empty($c['plan']) && is_array($c['plan']) && $x['tipo'] === 'tabla') {
			$x['plan'] = array();
			foreach (array('desde', 'sigue', 'contactos') as $k) {
				if (($v = self::_texto($c['plan'], $k, 39)) !== '') {
					$x['plan'][$k] = $v;
				}
			}
			if (!empty($c['plan']['contingencia'])) {
				$x['plan']['contingencia'] = true;
			}
		}
		if ($x['tipo'] === 'tabla') {
			$x['columnas'] = array();
			foreach (isset($c['columnas']) && is_array($c['columnas']) ? array_slice($c['columnas'], 0, 11) : array() as $col) {
				$x['columnas'][] = self::_campo(is_array($col) ? $col : array(), $quien, self::TIPOS_COLUMNA, $errores);
			}
			$claves = array_column($x['columnas'], 'tipo', 'clave');
			if (!$claves || count($claves) !== count($x['columnas'])) {
				$errores[] = "$quien: necesita columnas, con identificadores distintos.";
			}
			foreach ($x['columnas'] as $col) {
				if (isset($col['despues_de']) && (!isset($claves[$col['despues_de']]) || $claves[$col['despues_de']] !== $col['tipo'])) {
					$errores[] = "$quien: «{$col['etiqueta']}» se compara con una columna que no existe.";
				}
				if ($col['tipo'] === 'calculado' && (count($col['producto']) !== 2 || array_filter($col['producto'], fn($p) => !isset($claves[$p]) || !in_array($claves[$p], array('numero', 'moneda'))))) {
					$errores[] = "$quien: «{$col['etiqueta']}» debe multiplicar dos columnas numéricas.";
				}
			}
		}
		return $x;
	}

	/** Lo que la plataforma necesita para el flujo, los filtros y el calendario. */
	protected static function _coherencia(Core_Model_Formato $f, array &$errores)
	{
		$responsables = array_column($f->secciones, 'responsable');
		if (!in_array('opain', $responsables, true)) {
			$errores[] = 'Una sección la debe diligenciar OPAIN: con ella inicia la solicitud.';
		}
		if (!in_array('proveedor', $responsables, true)) {
			$errores[] = 'Una sección la debe diligenciar el proveedor.';
		}
		$nombres = array('titulo' => 'el título', 'urgencia' => 'la urgencia', 'inicio' => 'el inicio de la ventana', 'duracion' => 'la duración en horas');
		$conteo = array_count_values(array_filter(array_map(fn($c) => isset($c['papel']) ? $c['papel'] : '', $f->campos)));
		foreach (Core_Model_Formato::PAPELES as $papel => $tipos) {
			if (empty($conteo[$papel]) || $conteo[$papel] !== 1) {
				$errores[] = "Marque un campo, y solo uno, como {$nombres[$papel]}.";
			} elseif (!in_array($f->campos[$f->papel($papel)]['tipo'], $tipos, true)) {
				$errores[] = "El campo que indica {$nombres[$papel]} debe ser de tipo «" . Core_Model_Formato::TIPOS[$tipos[0]] . '».';
			} elseif (!in_array($papel, array('titulo')) && $f->secciones[$f->campos[$f->papel($papel)]['seccion']]['responsable'] === 'secretario') {
				$errores[] = "El campo que indica {$nombres[$papel]} no puede ser del secretario: se necesita antes del comité.";
			}
		}
		self::_planes($f, $errores);
		foreach ($f->campos as $c) {
			if (empty($c['condicion'])) {
				continue;
			}
			$de = isset($f->campos[$c['condicion']['campo']]) ? $f->campos[$c['condicion']['campo']] : null;
			$valores = !$de ? array() : ($de['tipo'] === 'si_no' ? array('si', 'no') : (isset($de['opciones']) ? array_column($de['opciones'], 'valor') : array()));
			if (!in_array($c['condicion']['valor'], $valores, true) || $de['clave'] === $c['clave']) {
				$errores[] = "«{$c['etiqueta']}»: su condición debe apuntar a una opción de otro campo.";
			} elseif ($de['seccion'] !== $c['seccion']) {
				$errores[] = "«{$c['etiqueta']}»: su condición debe mirar un campo de la misma sección.";
			}
		}
	}

	/** Un plan necesita sus columnas, un punto de partida y, si los usa, sus contactos. */
	protected static function _planes(Core_Model_Formato $f, array &$errores)
	{
		$vistos = array();
		foreach ($f->campos as $c) {
			if (!empty($c['plan_total']) && !Core_Model_Formato_Plan::planes($f->campos)) {
				$errores[] = "«{$c['etiqueta']}» se calcula con los planes, pero el formato no tiene ninguno.";
			}
			if (!Core_Model_Formato_Plan::esPlan($c)) {
				continue;
			}
			$p = $c['plan'];
			$tipos = array_column($c['columnas'], 'tipo', 'clave');
			foreach (array('tarea' => null, 'duracion' => 'duracion', 'responsable' => null, 'inicio' => 'fecha_hora', 'fin' => 'fecha_hora') as $k => $tipo) {
				if (!isset($tipos[$k]) || ($tipo && $tipos[$k] !== $tipo)) {
					$errores[] = "«{$c['etiqueta']}»: un plan necesita las columnas tarea, duracion (Duración), responsable, inicio y fin (Fecha y hora).";
					break;
				}
			}
			if (isset($p['desde']) === isset($p['sigue'])) {
				$errores[] = "«{$c['etiqueta']}»: indique dónde empieza: en un campo de fecha y hora, o después de otro plan.";
			} elseif (isset($p['desde']) && (!isset($f->campos[$p['desde']]) || $f->campos[$p['desde']]['tipo'] !== 'fecha_hora')) {
				$errores[] = "«{$c['etiqueta']}»: debe empezar en un campo de fecha y hora.";
			} elseif (isset($p['sigue']) && !isset($vistos[$p['sigue']])) {
				$errores[] = "«{$c['etiqueta']}»: solo puede seguir a un plan que esté antes que él.";
			}
			if (isset($p['contactos'])) {
				$t = isset($f->campos[$p['contactos']]) ? $f->campos[$p['contactos']] : null;
				$cols = $t && $t['tipo'] === 'tabla' ? array_column($t['columnas'], 'clave') : array();
				if (!$t || $t['seccion'] !== $c['seccion'] || !in_array('nombre', $cols, true) || !in_array('celular', $cols, true)) {
					$errores[] = "«{$c['etiqueta']}»: sus responsables deben ser una tabla de la misma sección con las columnas nombre y celular.";
				}
			}
			$vistos[$c['clave']] = true;
		}
	}

	protected static function _borrador($id)
	{
		$v = self::version($id);
		if (!$v || $v->version_estado !== 'borrador') {
			throw new Core_Model_Aviso('Solo se puede cambiar un borrador. Clone la versión para modificarla.');
		}
		return $v;
	}

	protected static function _auditar($accion, $v, array $despues, array $antes = array())
	{
		Core_Model_Auditoria::registrar($accion, array('entidad' => 'formato_version', 'entidad_id' => $v->version_id, 'antes' => $antes, 'despues' => $despues));
	}

	/** Copia una version como borrador, en el mismo formato o en uno nuevo. */
	public static function clonar($id, $numero, $codigo = '', $nombre = '')
	{
		return self::_db()->transaccion(function ($db) use ($id, $numero, $codigo, $nombre) {
			$v = self::version($id);
			if (!$v || !preg_match('/^[\w.\-]{1,20}$/', $numero)) {
				throw new Core_Model_Aviso('Escriba el número de la versión, por ejemplo 4.0.');
			}
			$formato = $v->version_formato;
			if ($codigo !== '') {
				if ($nombre === '' || !preg_match('/^[\w.\-]{2,40}$/', $codigo) || $db->execute('SELECT 1 FROM formato WHERE formato_codigo = ?', array($codigo))->fetchAsObject()) {
					throw new Core_Model_Aviso('Escriba un nombre y un código que no exista, por ejemplo GTE-FR-0030.');
				}
				$db->execute('INSERT INTO formato (formato_codigo, formato_nombre, formato_fecha) VALUES (?, ?, ?)', array($codigo, mb_substr($nombre, 0, 190), date('Y-m-d H:i:s')));
				$formato = $db->getInsertId();
			}
			if ($db->execute('SELECT 1 FROM formato_version WHERE version_formato = ? AND version_numero = ?', array($formato, $numero))->fetchAsObject()) {
				throw new Core_Model_Aviso("La versión $numero ya existe.");
			}
			// La plantilla de Excel es de la version original: la nueva sube la suya.
			$db->execute('INSERT INTO formato_version (version_formato, version_numero, version_definicion, version_plantilla, version_fecha) SELECT ?, ?, version_definicion, ?, ? FROM formato_version WHERE version_id = ?', array($formato, $numero, $codigo === '' ? $v->version_plantilla : '', date('Y-m-d H:i:s'), $id));
			$nuevo = self::version($db->getInsertId());
			self::_auditar('formato.clonar', $nuevo, array('codigo' => $nuevo->formato_codigo, 'version' => $numero, 'desde' => $v->version_numero));
			return $nuevo->version_id;
		});
	}

	public static function guardar($id, $json)
	{
		self::_db()->transaccion(function ($db) use ($id, $json) {
			$v = self::_borrador($id);
			$def = self::normalizar($json);
			$db->execute('UPDATE formato_version SET version_definicion = ? WHERE version_id = ?', array(json_encode($def, JSON_UNESCAPED_UNICODE), $id));
			self::_auditar('formato.editar', $v, $def, json_decode($v->version_definicion, true));
		});
	}

	public static function plantilla($id, array $f)
	{
		$v = self::_borrador($id);
		$info = Core_Model_Adjunto::revisar($f);
		if ($info['extension'] !== 'xlsx') {
			throw new Core_Model_Aviso('La plantilla debe ser un archivo .xlsx.');
		}
		list($malos) = Core_Model_Exportar_Excel::revisar($f['tmp_name'], new Core_Model_Formato($v->version_definicion, $v));
		if ($malos) {
			throw new Core_Model_Aviso('La plantilla tiene marcadores que no existen en el formato: ' . implode(', ', array_map(fn($m) => '{{' . $m . '}}', array_slice($malos, 0, 10))));
		}
		$nombre = bin2hex(random_bytes(16)) . '.xlsx';
		if (!is_dir(STORAGE_PATH . 'plantillas')) {
			mkdir(STORAGE_PATH . 'plantillas', 0750, true);
		}
		if (!(is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], STORAGE_PATH . "plantillas/$nombre") : (PHP_SAPI === 'cli' && copy($f['tmp_name'], STORAGE_PATH . "plantillas/$nombre")))) {
			throw new Core_Model_Aviso('No se pudo guardar la plantilla.');
		}
		self::_db()->execute('UPDATE formato_version SET version_plantilla = ? WHERE version_id = ?', array($nombre, $id));
		self::_auditar('formato.plantilla', $v, array('archivo' => $info['nombre']));
	}

	public static function publicar($id)
	{
		self::_db()->transaccion(function ($db) use ($id) {
			$v = self::_borrador($id);
			self::normalizar($v->version_definicion);
			if ($v->version_plantilla !== '') {
				$ruta = Core_Model_Exportar_Excel::plantilla($v);
				list($malos) = $ruta ? Core_Model_Exportar_Excel::revisar($ruta, new Core_Model_Formato($v->version_definicion, $v)) : array(array());
				if (!$ruta || $malos) {
					throw new Core_Model_Aviso($ruta ? 'La plantilla usa campos que ya no existen: ' . implode(', ', array_slice($malos, 0, 10)) . '. Súbala de nuevo.' : 'No se encuentra el archivo de la plantilla. Súbala de nuevo.');
				}
			}
			$db->execute("UPDATE formato_version SET version_estado = 'publicada', version_publicada = ? WHERE version_id = ?", array(date('Y-m-d H:i:s'), $id));
			self::_auditar('formato.publicar', $v, array('version_estado' => 'publicada'), array('version_estado' => 'borrador'));
		});
	}

	/** Deja de ofrecerse para solicitudes nuevas. Las que ya la usan siguen igual. */
	public static function retirar($id)
	{
		$v = self::version($id);
		if (!$v || $v->version_estado !== 'publicada') {
			throw new Core_Model_Aviso('Solo se retira una versión publicada.');
		}
		self::_db()->execute("UPDATE formato_version SET version_estado = 'retirada' WHERE version_id = ?", array($id));
		self::_auditar('formato.retirar', $v, array('version_estado' => 'retirada'), array('version_estado' => 'publicada'));
	}

	public static function eliminar($id)
	{
		$v = self::_borrador($id);
		self::_db()->transaccion(function ($db) use ($id, $v) {
			$db->execute('DELETE FROM formato_version WHERE version_id = ?', array($id));
			$db->execute('DELETE FROM formato WHERE formato_id = ? AND NOT EXISTS (SELECT 1 FROM formato_version WHERE version_formato = ?)', array($v->version_formato, $v->version_formato));
			self::_auditar('formato.eliminar', $v, array('codigo' => $v->formato_codigo, 'version' => $v->version_numero));
		});
	}
}
