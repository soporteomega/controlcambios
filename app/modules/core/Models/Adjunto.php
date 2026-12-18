<?php

/** Archivos de las solicitudes. Viven fuera de public y se sirven validando permiso. */
class Core_Model_Adjunto
{
	const MAXIMO = 15728640;
	const MAX_POR_SOLICITUD = 50;
	/** extension => tipos reales que se aceptan (los de Office son ZIP) */
	const TIPOS = array(
		'pdf' => array('application/pdf'),
		'docx' => array('application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'),
		'xlsx' => array('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'),
		'pptx' => array('application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip', 'application/octet-stream'),
		'doc' => array('application/msword', 'application/CDFV2', 'application/x-ole-storage'),
		'xls' => array('application/vnd.ms-excel', 'application/CDFV2', 'application/x-ole-storage'),
		'png' => array('image/png'), 'jpg' => array('image/jpeg'), 'jpeg' => array('image/jpeg'),
		'txt' => array('text/plain'), 'csv' => array('text/plain', 'text/csv', 'application/csv'),
		'zip' => array('application/zip'),
	);

	/** Revisa un archivo subido y devuelve su extension y tipo. */
	public static function revisar(array $f)
	{
		$nombre = basename(str_replace('\\', '/', (string) $f['name']));
		if (in_array($f['error'], array(UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE)) || $f['size'] > self::MAXIMO) {
			throw new Core_Model_Aviso("«{$nombre}» pesa más de 15 MB.");
		}
		if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] <= 0) {
			throw new Core_Model_Aviso("«{$nombre}» no se pudo subir o está vacío.");
		}
		$ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
		$tipo = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
		if (!isset(self::TIPOS[$ext]) || !in_array($tipo, self::TIPOS[$ext], true)) {
			throw new Core_Model_Aviso("«{$nombre}» no es de un tipo permitido, o su contenido no corresponde a la extensión.");
		}
		return array('nombre' => mb_substr(mb_scrub($nombre), -255), 'extension' => $ext, 'tipo' => $tipo);
	}

	public static function guardar($solicitud, $campo, array $f)
	{
		$db = App::getDbConnection();
		$info = self::revisar($f);
		if ($db->execute('SELECT COUNT(*) AS n FROM adjunto WHERE adjunto_solicitud = ? AND adjunto_quitado IS NULL', array($solicitud->solicitud_id))->fetchAsObject()[0]->n >= self::MAX_POR_SOLICITUD) {
			throw new Core_Model_Aviso('La solicitud ya tiene el máximo de ' . self::MAX_POR_SOLICITUD . ' archivos.');
		}
		$archivo = date('Y/m/') . bin2hex(random_bytes(20));
		$ruta = STORAGE_PATH . 'adjuntos/' . $archivo;
		if (!is_dir(dirname($ruta))) {
			mkdir(dirname($ruta), 0750, true);
		}
		$movio = is_uploaded_file($f['tmp_name']) ? move_uploaded_file($f['tmp_name'], $ruta) : (PHP_SAPI === 'cli' && copy($f['tmp_name'], $ruta));
		if (!$movio) {
			throw new Core_Model_Aviso("«{$info['nombre']}» no se pudo guardar.");
		}
		try {
			$db->execute('INSERT INTO adjunto (adjunto_solicitud, adjunto_campo, adjunto_nombre, adjunto_archivo, adjunto_tipo, adjunto_tamano, adjunto_user, adjunto_fecha) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', array($solicitud->solicitud_id, $campo, $info['nombre'], $archivo, $info['tipo'], $f['size'], Core_Model_Sesion::usuario()->user_id, date('Y-m-d H:i:s')));
			$id = $db->getInsertId();
			Core_Model_Auditoria::registrar('adjunto.subir', array('entidad' => 'adjunto', 'entidad_id' => $id, 'solicitud' => $solicitud->solicitud_id, 'despues' => array('archivo' => $info['nombre'])));
		} catch (\Throwable $e) {
			@unlink($ruta);
			throw $e;
		}
		return $id;
	}

	/** Se marca como quitado y no se borra: una revision firmada puede mostrarlo. */
	public static function quitar($solicitud, $id)
	{
		$db = App::getDbConnection();
		$db->execute('UPDATE adjunto SET adjunto_quitado = ? WHERE adjunto_id = ? AND adjunto_solicitud = ? AND adjunto_quitado IS NULL', array(date('Y-m-d H:i:s'), $id, $solicitud->solicitud_id));
		if ($db->getAffectedRows() > 0) {
			Core_Model_Auditoria::registrar('adjunto.quitar', array('entidad' => 'adjunto', 'entidad_id' => $id, 'solicitud' => $solicitud->solicitud_id));
		}
	}

	/** @param array|null $ids los de una revision firmada; null trae los vigentes */
	public static function deSolicitud($solicitudId, $ids = null)
	{
		$lista = array();
		foreach (App::getDbConnection()->execute('SELECT * FROM adjunto WHERE adjunto_solicitud = ? ORDER BY adjunto_id', array($solicitudId))->fetchAsObject() as $a) {
			if ($ids === null ? $a->adjunto_quitado === null : in_array((int) $a->adjunto_id, array_map('intval', $ids), true)) {
				$lista[$a->adjunto_campo][] = $a;
			}
		}
		return $lista;
	}

	/** El adjunto y su ruta, solo si se puede ver la solicitud a la que pertenece. */
	public static function paraDescargar($id)
	{
		$a = App::getDbConnection()->execute('SELECT * FROM adjunto WHERE adjunto_id = ?', array((int) $id))->fetchAsObject();
		if (!$a || !Core_Model_Alcance::solicitud($a[0]->adjunto_solicitud)) {
			return null;
		}
		$a[0]->ruta = STORAGE_PATH . 'adjuntos/' . $a[0]->adjunto_archivo;
		return is_file($a[0]->ruta) ? $a[0] : null;
	}

	public static function tamano($bytes)
	{
		return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', '.') . ' MB' : max(1, round($bytes / 1024)) . ' KB';
	}
}
