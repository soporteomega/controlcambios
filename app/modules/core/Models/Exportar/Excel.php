<?php

/**
 * Llena la plantilla .xlsx cambiando sus marcadores {{campo}} directamente en el
 * XML. No se usa PhpSpreadsheet porque al guardar descarta los dibujos, y las
 * casillas de sistemas del formato oficial son dibujos.
 */
class Core_Model_Exportar_Excel
{
	const NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
	const MARCADOR = '/\{\{\s*([\w.]+(?:=\w+|\|\w+)?)\s*\}\}/u';
	/** Alto maximo de una fila en Excel, y alto de una linea a 9 o 10 puntos. */
	const ALTO_MAXIMO = 409;
	const ALTO_LINEA = 13;

	/** Ruta de la plantilla de una version: la subida por OPAIN o la que trae el sistema. */
	public static function plantilla($version)
	{
		$n = basename((string) $version->version_plantilla);
		foreach (array(STORAGE_PATH . 'plantillas/', APP_PATH . 'formatos/') as $dir) {
			if ($n !== '' && is_file($dir . $n)) {
				return $dir . $n;
			}
		}
		return null;
	}

	/** @return string contenido del .xlsx */
	public static function generar(Core_Model_Exportar_Datos $d)
	{
		$plantilla = self::plantilla($d->formato->version);
		if (!$plantilla) {
			throw new Core_Model_Aviso('Esta versión del formato no tiene plantilla de Excel.');
		}
		$tmp = tempnam(sys_get_temp_dir(), 'cc');
		try {
			copy($plantilla, $tmp);
			$zip = new ZipArchive();
			$zip->open($tmp);
			$extra = self::_sobrantes($zip, $d);
			$textos = self::_cadenas($zip, $d, $extra);
			for ($i = 0; $i < $zip->numFiles; $i++) {
				$n = $zip->getNameIndex($i);
				if (preg_match('#^xl/worksheets/[^/]+\.xml$#', $n)) {
					self::_hoja($zip, $n, $textos, $extra);
				} elseif (preg_match('#^xl/drawings/[^/]+\.xml$#', $n)) {
					$x = self::_dom($zip->getFromName($n));
					if (self::_reemplazar($x, 'p', 't', $d, 'http://schemas.openxmlformats.org/drawingml/2006/main')) {
						$zip->addFromString($n, $x->saveXML());
					}
				}
			}
			self::_continuacion($zip, $extra);
			$zip->close();
			return file_get_contents($tmp);
		} finally {
			@unlink($tmp);
		}
	}

	protected static function _dom($xml)
	{
		$x = new DOMDocument();
		$x->preserveWhiteSpace = true;
		if (!$xml || !@$x->loadXML($xml, LIBXML_NONET)) {
			throw new Core_Model_Aviso('La plantilla de Excel está dañada.');
		}
		return $x;
	}

	/** Texto seguro para XML: sin caracteres de control. */
	protected static function _limpio($t)
	{
		return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub((string) $t));
	}

	/**
	 * Cambia los marcadores de cada parrafo o celda. Excel puede partir un texto
	 * en varios tramos con formato; si el marcador quedo partido, se une.
	 */
	protected static function _reemplazar($x, $padre, $hoja, $d, $ns, array $sufijos = array())
	{
		$hechos = array();
		foreach (iterator_to_array($x->getElementsByTagNameNS($ns, $padre)) as $i => $nodo) {
			$tramos = iterator_to_array($nodo->getElementsByTagNameNS($ns, $hoja));
			$texto = implode('', array_map(fn($t) => $t->textContent, $tramos));
			if (strpos($texto, '{{') === false) {
				continue;
			}
			$cambia = function ($t) use ($d, $sufijos) {
				return preg_replace_callback(self::MARCADOR, function ($m) use ($d, $sufijos) {
					$v = $d->valor($m[1]);
					return self::_limpio($v === null ? '' : $v) . (isset($sufijos[$m[1]]) ? $sufijos[$m[1]] : '');
				}, $t);
			};
			$partido = preg_match_all(self::MARCADOR, $texto) !== array_sum(array_map(fn($t) => preg_match_all(self::MARCADOR, $t->textContent), $tramos));
			foreach ($tramos as $k => $t) {
				$nuevo = $partido ? ($k === 0 ? $cambia($texto) : '') : $cambia($t->textContent);
				while ($t->firstChild) {
					$t->removeChild($t->firstChild);
				}
				// Un espacio antes del salto hace que algunos visores junten las lineas.
				$t->appendChild($x->createTextNode(preg_replace('/[ \t]+(?=\n)/', '', $nuevo)));
				if ($ns === self::NS) {
					$t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
				}
			}
			$hechos[$i] = implode('', array_map(fn($t) => $t->textContent, $tramos));
		}
		return $hechos;
	}

	/** indice de cadena compartida => texto final, de las que tenian marcadores */
	protected static function _cadenas($zip, $d, array $extra)
	{
		$xml = $zip->getFromName('xl/sharedStrings.xml');
		if ($xml === false) {
			return array();
		}
		$x = self::_dom($xml);
		$hechos = self::_reemplazar($x, 'si', 't', $d, self::NS, $extra['sufijos']);
		$zip->addFromString('xl/sharedStrings.xml', $x->saveXML());
		return $hechos;
	}

	/** Filas de tablas que no caben en la plantilla. */
	protected static function _sobrantes($zip, $d)
	{
		$cupo = array();
		$columna = array();
		foreach (self::_marcadoresDe($zip) as $m) {
			if (preg_match('/^(\w+)\.(\d+)\.(\w+)$/', $m, $p) && $p[1][0] !== '_') {
				$cupo[$p[1]] = max(isset($cupo[$p[1]]) ? $cupo[$p[1]] : 0, (int) $p[2]);
				$columna[$p[1]] = isset($columna[$p[1]]) ? $columna[$p[1]] : $p[3];
			}
		}
		$extra = array('tablas' => array(), 'textos' => array(), 'sufijos' => array());
		foreach ($d->formato->campos as $k => $c) {
			$filas = isset($d->valores[$k]) ? $d->valores[$k] : array();
			if ($c['tipo'] === 'tabla' && isset($cupo[$k]) && is_array($filas) && count($filas) > $cupo[$k] && Core_Model_Formato::visible($c, $d->valores)) {
				$extra['tablas'][$k] = array('campo' => $c, 'desde' => $cupo[$k], 'filas' => array_slice($filas, $cupo[$k]));
				$extra['sufijos']["$k.{$cupo[$k]}.{$columna[$k]}"] = "\n(Continúa en la hoja «Continuación»)";
			}
		}
		return $extra;
	}

	/** Ajusta el alto de las filas al texto y quita los valores guardados de las formulas. */
	protected static function _hoja($zip, $nombre, array $textos, array &$extra)
	{
		$x = self::_dom($zip->getFromName($nombre));
		$anchos = array();
		foreach ($x->getElementsByTagNameNS(self::NS, 'col') as $c) {
			for ($i = (int) $c->getAttribute('min'); $i <= min(60, (int) $c->getAttribute('max')); $i++) {
				$anchos[$i] = (float) $c->getAttribute('width');
			}
		}
		$union = array();
		foreach ($x->getElementsByTagNameNS(self::NS, 'mergeCell') as $m) {
			list($a, $b) = explode(':', $m->getAttribute('ref')) + array(1 => $m->getAttribute('ref'));
			$union[$a] = $b;
		}
		foreach ($x->getElementsByTagNameNS(self::NS, 'row') as $fila) {
			$alto = (float) ($fila->getAttribute('ht') ?: 15);
			$nuevo = $alto;
			foreach ($fila->getElementsByTagNameNS(self::NS, 'c') as $c) {
				foreach (iterator_to_array($c->getElementsByTagNameNS(self::NS, 'f')) as $f) {
					foreach (iterator_to_array($c->getElementsByTagNameNS(self::NS, 'v')) as $v) {
						$c->removeChild($v);
					}
				}
				$v = $c->getElementsByTagNameNS(self::NS, 'v')->item(0);
				if ($c->getAttribute('t') !== 's' || !$v || !isset($textos[(int) $v->textContent])) {
					continue;
				}
				$ref = $c->getAttribute('r');
				$desde = self::_columna($ref);
				$ultima = isset($union[$ref]) ? $union[$ref] : $ref;
				$ancho = 0;
				for ($i = $desde; $i <= self::_columna($ultima); $i++) {
					$ancho += isset($anchos[$i]) ? $anchos[$i] : 9;
				}
				$altoUnion = $alto * max(1, (int) preg_replace('/\D/', '', $ultima) - (int) preg_replace('/\D/', '', $ref) + 1);
				$lineas = 0;
				foreach (explode("\n", $textos[(int) $v->textContent]) as $l) {
					$lineas += max(1, (int) ceil(mb_strlen($l) / max(4, $ancho)));
				}
				if ($lineas * self::ALTO_LINEA > $altoUnion) {
					$nuevo = max($nuevo, $alto + $lineas * self::ALTO_LINEA - $altoUnion);
				}
				if ($lineas * self::ALTO_LINEA > self::ALTO_MAXIMO) {
					$extra['textos'][$ref] = $textos[(int) $v->textContent];
				}
			}
			if ($nuevo > $alto) {
				$fila->setAttribute('ht', (string) min(self::ALTO_MAXIMO, $nuevo));
				$fila->setAttribute('customHeight', '1');
			}
		}
		$zip->addFromString($nombre, $x->saveXML());
	}

	protected static function _columna($ref)
	{
		$n = 0;
		foreach (str_split(preg_replace('/[^A-Z]/', '', $ref)) as $l) {
			$n = $n * 26 + ord($l) - 64;
		}
		return $n;
	}

	/** Hoja aparte con lo que no cupo. */
	protected static function _continuacion($zip, array $extra)
	{
		$filas = array();
		foreach ($extra['tablas'] as $t) {
			$filas[] = array($t['campo']['etiqueta'] . ' (continuación)');
			$filas[] = array_merge(array('N.º'), array_map(fn($c) => $c['etiqueta'], $t['campo']['columnas']));
			foreach ($t['filas'] as $i => $f) {
				$filas[] = array_merge(array($t['desde'] + $i + 1), array_map(fn($c) => Core_Model_Formato::texto($c, $c['tipo'] === 'calculado' ? Core_Model_Formato::calcular($c, $f) : (isset($f[$c['clave']]) ? $f[$c['clave']] : '')), $t['campo']['columnas']));
			}
			$filas[] = array();
		}
		foreach ($extra['textos'] as $ref => $t) {
			$filas[] = array("Texto completo de la celda $ref");
			foreach (explode("\n", $t) as $l) {
				$filas[] = array($l);
			}
			$filas[] = array();
		}
		if ($filas) {
			self::_agregarHoja($zip, 'Continuación', self::hojaSimple($filas));
		}
	}

	/** XML de una hoja con solo texto. */
	public static function hojaSimple(array $filas)
	{
		$h = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="' . self::NS . '"><cols><col min="1" max="1" width="22" customWidth="1"/><col min="2" max="12" width="34" customWidth="1"/></cols><sheetData>';
		foreach ($filas as $i => $f) {
			$h .= '<row r="' . ($i + 1) . '">';
			foreach (array_values($f) as $j => $v) {
				$h .= '<c r="' . chr(65 + $j) . ($i + 1) . '" t="inlineStr"><is><t xml:space="preserve">' . htmlspecialchars(self::_limpio($v), ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</t></is></c>';
			}
			$h .= '</row>';
		}
		return $h . '</sheetData></worksheet>';
	}

	protected static function _agregarHoja($zip, $nombre, $xml)
	{
		$archivo = 'xl/worksheets/sheet_continuacion.xml';
		$zip->addFromString($archivo, $xml);
		$t = $zip->getFromName('[Content_Types].xml');
		$zip->addFromString('[Content_Types].xml', str_replace('</Types>', '<Override PartName="/' . $archivo . '" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>', $t));
		$r = $zip->getFromName('xl/_rels/workbook.xml.rels');
		$zip->addFromString('xl/_rels/workbook.xml.rels', str_replace('</Relationships>', '<Relationship Id="rIdContinuacion" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet_continuacion.xml"/></Relationships>', $r));
		$w = $zip->getFromName('xl/workbook.xml');
		preg_match_all('/sheetId="(\d+)"/', $w, $m);
		$zip->addFromString('xl/workbook.xml', str_replace('</sheets>', '<sheet xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships" name="' . $nombre . '" sheetId="' . (max(array_map('intval', $m[1])) + 1) . '" r:id="rIdContinuacion"/></sheets>', $w));
	}

	/** Libro de una sola hoja, para exportar listados. */
	public static function libro($hoja, array $filas)
	{
		$tmp = tempnam(sys_get_temp_dir(), 'cc');
		$zip = new ZipArchive();
		$zip->open($tmp, ZipArchive::OVERWRITE);
		$rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
		$zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
		$zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
		$zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="' . self::NS . '" xmlns:r="' . $rel . '"><sheets><sheet name="' . htmlspecialchars($hoja, ENT_XML1) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
		$zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');
		$zip->addFromString('xl/worksheets/sheet1.xml', self::hojaSimple($filas));
		$zip->close();
		$c = file_get_contents($tmp);
		unlink($tmp);
		return $c;
	}

	/* ---------- Validacion al publicar ---------- */

	protected static function _marcadoresDe($zip)
	{
		$m = array();
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$n = $zip->getNameIndex($i);
			if (!preg_match('#^xl/(sharedStrings|worksheets/[^/]+|drawings/[^/]+)\.xml$#', $n)) {
				continue;
			}
			// Sin etiquetas, para encontrar tambien los marcadores partidos en tramos.
			preg_match_all('/\{\{\s*(.*?)\s*\}\}/us', html_entity_decode(strip_tags($zip->getFromIndex($i)), ENT_QUOTES | ENT_XML1, 'UTF-8'), $r);
			$m = array_merge($m, $r[1]);
		}
		return array_values(array_unique($m));
	}

	/**
	 * Compara una plantilla con su formato.
	 *
	 * @return array [marcadores que no existen, campos sin marcador]
	 */
	public static function revisar($ruta, Core_Model_Formato $f)
	{
		$zip = new ZipArchive();
		if ($zip->open($ruta) !== true || $zip->getFromName('xl/workbook.xml') === false) {
			throw new Core_Model_Aviso('El archivo no es un libro de Excel (.xlsx).');
		}
		$malos = array();
		$usados = array();
		foreach (self::_marcadoresDe($zip) as $m) {
			$ok = false;
			if (preg_match('/^([\w.]+)(?:=(\w+)|\|(fecha|hora|dia|mes|anio))?$/u', $m, $p)) {
				$ruta = explode('.', $p[1]);
				$c = isset($f->campos[$ruta[0]]) ? $f->campos[$ruta[0]] : null;
				if ($p[1][0] === '_') {
					$ok = isset(Core_Model_Exportar_Datos::SISTEMA[$p[1]]) || preg_match('/^_cargo\.\d+$/', $p[1]) || in_array($m, array('_aprobada=si', '_aprobada=no'), true);
				} elseif ($c && $c['tipo'] === 'tabla') {
					$ok = count($ruta) === 3 && (int) $ruta[1] > 0 && in_array($ruta[2], array_column($c['columnas'], 'clave'), true);
				} elseif ($c && count($ruta) === 1) {
					$opciones = $c['tipo'] === 'si_no' ? array('si', 'no') : (isset($c['opciones']) ? array_column($c['opciones'], 'valor') : array());
					$ok = empty($p[2]) || in_array($p[2], $opciones, true);
				}
				if ($ok) {
					$usados[$ruta[0]] = true;
				}
			}
			if (!$ok) {
				$malos[] = $m;
			}
		}
		$zip->close();
		$sin = array();
		foreach ($f->campos as $k => $c) {
			if (!isset($usados[$k]) && $c['tipo'] !== 'archivo') {
				$sin[] = $c['etiqueta'];
			}
		}
		return array($malos, $sin);
	}
}
