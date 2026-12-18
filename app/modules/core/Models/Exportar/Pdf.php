<?php

use Core_Model_Ui as Ui;

/** Documentos en PDF: la solicitud, en el orden del formato oficial, y el acta. */
class Core_Model_Exportar_Pdf
{
	const CSS = 'body{font-family:"DejaVu Sans";font-size:8pt;color:#111}@page{margin:14mm 12mm 16mm}table{width:100%;border-collapse:collapse;margin:0}td,th{border:.6pt solid #333;padding:3pt 4pt;vertical-align:top;text-align:left}h2{background:#bdbdbd;border:.6pt solid #333;font-size:8.5pt;text-align:center;margin:7pt 0 0;padding:3pt;page-break-after:avoid}th{background:#eee;font-size:7.2pt}.e{background:#f1efe6;font-weight:bold;width:24%;font-size:7.4pt}.sin td{border:0}.op{display:inline-block;margin-right:8pt}.nota{color:#555;font-size:7pt}h1{font-size:12pt;margin:0}tr{page-break-inside:avoid}';

	protected static function _pdf($html, $pie)
	{
		$o = new \Dompdf\Options();
		$o->setIsRemoteEnabled(false);
		$o->setIsPhpEnabled(false);
		$o->setIsJavascriptEnabled(false);
		$o->setDefaultFont('DejaVu Sans');
		$dir = sys_get_temp_dir() . '/cc_dompdf';
		if (!is_dir($dir)) {
			mkdir($dir, 0700, true);
		}
		$o->setFontCache($dir);
		$o->setTempDir($dir);
		$p = new \Dompdf\Dompdf($o);
		$p->setPaper('letter');
		$p->loadHtml('<!doctype html><html lang="es"><head><meta charset="utf-8"><style>' . self::CSS . '</style></head><body>' . $html . '</body></html>', 'UTF-8');
		$p->render();
		$p->getCanvas()->page_text(34, 762, $pie . '   ·   Página {PAGE_NUM} de {PAGE_COUNT}', $p->getFontMetrics()->getFont('DejaVu Sans'), 6.5, array(.35, .35, .35));
		return $p->output();
	}

	protected static function _encabezado($titulo, $izquierda, $derecha)
	{
		$logo = base64_encode(file_get_contents(APP_PATH . 'formatos/logo-opain.jpg'));
		return '<table><tr><td style="width:66%;text-align:center"><strong>GESTIÓN DE TECNOLOGÍA</strong><br><h1>' . Ui::e($titulo) . '</h1></td><td rowspan="2" style="text-align:center"><img src="data:image/jpeg;base64,' . $logo . '" style="width:150pt"></td></tr><tr><td>' . $izquierda . '</td></tr></table>' . ($derecha ? '<table><tr><td>' . $derecha . '</td></tr></table>' : '');
	}

	public static function solicitud(Core_Model_Exportar_Datos $d)
	{
		$f = $d->formato;
		$v = $f->version;
		$s = $d->solicitud;
		$h = self::_encabezado($v->formato_nombre, 'CÓDIGO: ' . Ui::e($v->formato_codigo) . ' &nbsp; VERSIÓN: ' . Ui::e($v->version_numero), '<strong>Código del cambio:</strong> ' . Ui::e($d->valor('_codigo')) . ' &nbsp; <strong>Fecha de requerimiento:</strong> ' . $d->valor('_fecha') . ' &nbsp; <strong>Proveedor:</strong> ' . Ui::e($d->nombres->proveedor) . ($d->revision ? ' &nbsp; <strong>Revisión:</strong> ' . (int) $d->revision->revision_numero : ' &nbsp; <strong>Sin firmar</strong> (' . Ui::e(Core_Model_Solicitud_Estados::info($s->solicitud_estado)['nombre']) . ')'));
		$firma = false;
		foreach ($d->secciones as $sec) {
			if (!$firma && $sec['responsable'] === 'secretario') {
				$h .= self::_firma($d);
				$firma = true;
			}
			$h .= '<h2>' . Ui::e(mb_strtoupper($sec['numero'] . '. ' . $sec['titulo'])) . '</h2>' . self::_seccion($sec, $d);
		}
		$h .= ($firma ? '' : self::_firma($d)) . self::_comite($d);
		return self::_pdf($h, "{$s->solicitud_codigo} · Generado el " . date('d/m/Y H:i'));
	}

	protected static function _seccion(array $sec, $d)
	{
		$h = '';
		$filas = '';
		$cierra = function () use (&$h, &$filas) {
			$h .= $filas !== '' ? "<table>$filas</table>" : '';
			$filas = '';
		};
		foreach ($sec['campos'] as $c) {
			if (!Core_Model_Formato::visible($c, $d->valores)) {
				continue;
			}
			$v = isset($d->valores[$c['clave']]) ? $d->valores[$c['clave']] : '';
			if ($c['tipo'] === 'tabla') {
				$cierra();
				$n = count($c['columnas']);
				$h .= '<table><tr><th colspan="' . $n . '" style="text-align:center">' . Ui::e($c['etiqueta']) . '</th></tr><tr>' . implode('', array_map(fn($x) => '<th>' . Ui::e($x['etiqueta']) . '</th>', $c['columnas'])) . '</tr>';
				foreach (is_array($v) && $v ? $v : array(array()) as $fila) {
					$h .= '<tr>' . implode('', array_map(fn($x) => '<td>' . nl2br(Ui::e(Core_Model_Formato::texto($x, $x['tipo'] === 'calculado' ? Core_Model_Formato::calcular($x, $fila) : (isset($fila[$x['clave']]) ? $fila[$x['clave']] : '')))) . '&nbsp;</td>', $c['columnas'])) . '</tr>';
				}
				$h .= '</table>';
				continue;
			}
			if (in_array($c['tipo'], array('multiple', 'lista', 'si_no'))) {
				$op = $c['tipo'] === 'si_no' ? array(array('valor' => 'si', 'texto' => 'Sí'), array('valor' => 'no', 'texto' => 'No')) : $c['opciones'];
				$t = implode(' ', array_map(fn($o) => '<span class="op">' . (in_array($o['valor'], (array) $v, true) ? '☒' : '☐') . ' ' . Ui::e($o['texto']) . '</span>', $op));
			} else {
				$t = nl2br(Ui::e($d->valor($c['clave'])));
			}
			$filas .= '<tr><td class="e">' . Ui::e($c['etiqueta']) . '</td><td>' . $t . '&nbsp;</td></tr>';
		}
		$cierra();
		return $h;
	}

	protected static function _firma($d)
	{
		return '<h2>7. FIRMA DE LA SOLICITUD</h2><table><tr><th>Nombre del autorizado</th><th>Rol</th><th>Firma</th></tr><tr><td>' . Ui::e($d->valor('_firma_nombre')) . '&nbsp;</td><td>' . Ui::e($d->valor('_firma_rol')) . '</td><td>' . Ui::e($d->valor('_firma')) . '</td></tr></table>';
	}

	protected static function _comite($d)
	{
		if (!$d->cargos) {
			return '';
		}
		return '<h2>APROBACIÓN DE LA EJECUCIÓN</h2><table><tr><td class="e">Comité de Control de Cambios No.</td><td>' . (int) $d->item->sesion_numero . ', ' . Ui::fecha($d->item->sesion_fecha) . '</td></tr></table>' . self::_decisiones($d->cargos)
			. '<table><tr><td class="e">Cambio aprobado</td><td>' . ($d->valor('_aprobada=si') ? '☒' : '☐') . ' Sí &nbsp; ' . ($d->valor('_aprobada=no') ? '☒' : '☐') . ' No</td></tr><tr><td class="e">Observaciones</td><td>' . nl2br(Ui::e($d->valor('_observaciones'))) . '&nbsp;</td></tr></table>';
	}

	protected static function _decisiones(array $cargos)
	{
		$h = '<table><tr><th>Cargo</th><th>Persona</th><th>Decisión</th><th>Fecha</th><th>Comentario</th></tr>';
		foreach ($cargos as $c) {
			$com = array_filter(array_merge(array($c->aprobacion_comentario), array_values(json_decode((string) $c->aprobacion_secciones, true) ?: array())));
			$h .= '<tr><td>' . Ui::e($c->cargo_nombre) . '</td><td>' . Ui::e($c->aprobacion_nombre) . '</td><td>' . Ui::e($c->aprobacion_id ? Core_Model_Comite::DECISIONES[$c->aprobacion_decision][0] : 'Sin decisión') . '</td><td>' . Ui::fecha($c->aprobacion_fecha) . '</td><td>' . nl2br(Ui::e(implode("\n", $com))) . '</td></tr>';
		}
		return $h . '</table>';
	}

	public static function acta($se)
	{
		$h = self::_encabezado('ACTA DE SESIÓN DEL COMITÉ', Ui::e($se->comite_nombre), '<strong>Sesión:</strong> ' . (int) $se->sesion_numero . ' (' . ($se->sesion_tipo === 'extraordinaria' ? 'extraordinaria' : 'ordinaria') . ') &nbsp; <strong>Inicio:</strong> ' . Ui::fecha($se->sesion_abierta) . ' &nbsp; <strong>Fin:</strong> ' . Ui::fecha($se->sesion_cerrada) . ' &nbsp; <strong>Lugar:</strong> ' . Ui::e($se->sesion_lugar ?: 'Sin definir'));
		$h .= '<h2>ASISTENCIA</h2><table><tr><th>Nombre</th><th>Cargo o empresa</th><th>Asistió</th></tr>';
		foreach (Core_Model_Comite::participantes($se) as $p) {
			$h .= '<tr><td>' . Ui::e($p->user_names) . '</td><td>' . Ui::e($p->cargo ?: $p->empresa_nombre) . '</td><td>' . ($p->presente ? 'Sí' : 'No') . '</td></tr>';
		}
		$h .= '</table><h2>SOLICITUDES TRATADAS</h2>';
		foreach (Core_Model_Comite::agenda($se->sesion_id) as $n => $i) {
			$h .= '<table style="margin-top:6pt"><tr><th colspan="2" style="font-size:8.5pt">' . ($n + 1) . '. ' . Ui::e("{$i->solicitud_codigo} · {$i->solicitud_titulo}") . '</th></tr><tr><td class="e">Proveedor</td><td>' . Ui::e($i->empresa_nombre) . '</td></tr><tr><td class="e">Presentó</td><td>' . Ui::e($i->item_presentador) . '&nbsp;</td></tr><tr><td class="e">Ventana propuesta</td><td>' . Ui::fecha($i->solicitud_inicio) . ' a ' . Ui::fecha($i->solicitud_fin) . '</td></tr><tr><td class="e">Resultado</td><td><strong>' . Ui::e(isset(Core_Model_Comite::RESULTADOS[$i->item_resultado]) ? Core_Model_Comite::RESULTADOS[$i->item_resultado][0] : '') . '</strong></td></tr>' . ($i->item_nota ? '<tr><td class="e">Nota</td><td>' . nl2br(Ui::e($i->item_nota)) . '</td></tr>' : '') . '</table>' . self::_decisiones($i->cargos);
		}
		$h .= $se->sesion_notas ? '<h2>NOTAS</h2><table><tr><td>' . nl2br(Ui::e($se->sesion_notas)) . '</td></tr></table>' : '';
		return self::_pdf($h, "Acta de la sesión {$se->sesion_numero} · Generada el " . date('d/m/Y H:i'));
	}
}
