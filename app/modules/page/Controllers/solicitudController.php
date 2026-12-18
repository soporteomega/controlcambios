<?php

use Core_Model_Solicitud_Flujo as Flujo;

/** Solicitudes: lista, detalle, wizard y lo que se puede hacer en cada estado. */
class Page_solicitudController extends Page_appController
{
	protected $vistas = 'solicitud';
	protected $botonpanel = 30;
	protected $menu = 'solicitudes';

	protected function _solicitud()
	{
		$s = Core_Model_Alcance::solicitud($this->id());
		if (!$s) {
			$this->noEncontrado();
		}
		return $s;
	}

	protected function _url($id, $accion = 'ver', $extra = '')
	{
		return "{$this->zona}/solicitud/$accion?id=" . Core_Model_IdCrypt::encrypt($id) . $extra;
	}

	/** Una accion del flujo: ejecuta y vuelve al detalle. */
	protected function _accion(callable $trabajo, $ok, $avisado = '')
	{
		$s = $this->_solicitud();
		$this->hacer(function () use ($trabajo, $s) {
			$trabajo((int) $s->solicitud_id);
		}, $ok, $this->_url($s->solicitud_id), $avisado);
	}

	public function indexAction()
	{
		$this->titulo('Solicitudes');
		$f = array('q' => $this->texto('q'), 'estado' => $this->texto('estado'), 'empresa' => $this->usuario->empresa_tipo === 'opain' ? $this->id('empresa') : 0, 'urgencia' => $this->texto('urgencia'), 'desde' => $this->texto('desde'), 'hasta' => $this->texto('hasta'));
		$total = Core_Model_Solicitud_Consulta::contar($f);
		$paginas = max(1, (int) ceil($total / 20));
		$pagina = min($paginas, max(1, (int) $this->texto('pagina')));
		$this->_view->lista = Core_Model_Solicitud_Consulta::listar($f, $this->texto('orden'), 20, ($pagina - 1) * 20);
		$this->_view->paginacion = compact('total', 'paginas', 'pagina');
		$this->_view->filtro = $f + array('orden' => $this->texto('orden'));
		$this->_view->empresas = $this->usuario->empresa_tipo === 'opain' ? $this->_empresas() : array();
	}

	protected function _empresas()
	{
		return App::getDbConnection()->execute("SELECT empresa_id, empresa_nombre, empresa_nit FROM empresa WHERE empresa_tipo = 'proveedor' AND empresa_estado = 1 ORDER BY empresa_nombre")->fetchAsObject();
	}

	public function nuevaAction()
	{
		if (!Flujo::puedeIniciar()) {
			$this->noEncontrado();
		}
		$this->titulo('Nueva solicitud');
		$opain = $this->usuario->empresa_tipo === 'opain';
		$this->_view->empresas = $opain ? $this->_empresas() : array();
		$this->_view->encargados = $opain ? array() : Flujo::encargados();
		$this->_view->formatos = Core_Model_Formato::publicados();
		$this->_view->d = array('titulo' => '', 'encargo' => '', 'ticket' => '', 'empresa' => 0, 'persona' => 0, 'version' => 0);
		$this->_view->errores = array();
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}
		$this->exigirPost();
		$d = array('titulo' => $this->texto('titulo'), 'encargo' => $this->texto('encargo'), 'ticket' => $this->texto('ticket'), 'empresa' => $this->id('empresa'), 'persona' => $this->id('persona'), 'version' => $this->id('version'));
		try {
			$id = Flujo::crear($d);
		} catch (Core_Model_Aviso $e) {
			$this->_view->d = $d;
			$this->_view->errores = $e->campos + array('general' => $e->getMessage());
			return;
		}
		$this->aviso($opain ? 'Solicitud creada. Complete sus datos y asígnela.' : 'Solicitud creada. Diligénciela y envíela a OPAIN; hasta entonces solo la ve su empresa.');
		$this->ir($this->_url($id, 'paso'));
	}

	/** Queda en la auditoria quien abrio la solicitud y en que pantalla. */
	protected function _registrarApertura($s, $pantalla)
	{
		Core_Model_Auditoria::registrar('solicitud.ver', array('entidad' => 'solicitud', 'entidad_id' => $s->solicitud_id, 'solicitud' => $s->solicitud_id, 'despues' => array('pantalla' => $pantalla)));
	}

	public function verAction()
	{
		$s = $this->_solicitud();
		$this->_registrarApertura($s, 'Detalle');
		$db = App::getDbConnection();
		$this->titulo($s->solicitud_codigo);
		$v = $this->_view;
		$v->s = $s;
		$v->x = new Core_Model_Solicitud_Expediente($s);
		$v->n = Core_Model_Solicitud_Expediente::nombres($s);
		$opain = $this->usuario->empresa_tipo === 'opain';
		$v->comentarios = $db->execute('SELECT c.*, u.user_names, e.empresa_nombre FROM comentario c INNER JOIN user u ON u.user_id = c.comentario_user INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id WHERE comentario_solicitud = ?' . ($opain ? '' : ' AND comentario_interno = 0') . ' ORDER BY comentario_id', array($s->solicitud_id))->fetchAsObject();
		// Lo del comite es interno: al proveedor solo se le muestra el resultado.
		$textos = $opain ? self::HISTORIA : array('solicitud.decidir' => 'Registró el resultado') + array_diff_key(self::HISTORIA, array('solicitud.agendar' => 1, 'solicitud.aplazar' => 1));
		$v->historia = $db->execute("SELECT a.auditoria_fecha, a.auditoria_accion, a.auditoria_despues, u.user_names FROM auditoria a LEFT JOIN user u ON u.user_id = a.auditoria_user WHERE auditoria_solicitud = ? AND auditoria_accion IN ('" . implode("','", array_keys($textos)) . "') ORDER BY auditoria_id DESC LIMIT 60", array($s->solicitud_id))->fetchAsObject();
		foreach ($opain ? array() : $v->historia as $h) {
			if ($h->auditoria_accion === 'solicitud.decidir') {
				$h->user_names = 'OPAIN';
			}
		}
		$v->revisiones = $db->execute('SELECT revision_id, revision_numero, revision_firma_nombre, revision_firma_rol, revision_fecha FROM solicitud_revision WHERE revision_solicitud = ? ORDER BY revision_numero DESC', array($s->solicitud_id))->fetchAsObject();
		$v->decisiones = Core_Model_Comite::historial($s->solicitud_id);
		$v->misCargos = Flujo::puede('decidir', $s) ? Core_Model_Comite::misCargos() : array();
		$v->equipo = Flujo::puede('reasignar', $s) ? $db->execute('SELECT user_id, user_names FROM user WHERE user_id IN (' . implode(',', Flujo::conPermiso(array('solicitud.completar'), $s->solicitud_empresa) ?: array(0)) . ') ORDER BY user_names')->fetchAsObject() : array();
		$v->encargados = Flujo::puede('transferir', $s) ? array_filter(Flujo::encargados(), fn($u) => (int) $u->user_id !== (int) $s->solicitud_solicitante) : array();
		$v->textos = $textos;
	}

	const HISTORIA = array('solicitud.crear' => 'Creó la solicitud', 'solicitud.asignar' => 'La asignó al proveedor', 'solicitud.tomar' => 'La tomó', 'solicitud.liberar' => 'La liberó', 'solicitud.reasignar' => 'La reasignó', 'solicitud.enviar' => 'La envió a revisión', 'solicitud.transferir' => 'La pasó a otra persona de OPAIN', 'solicitud.observar' => 'La devolvió con observaciones', 'solicitud.firmar' => 'La firmó', 'solicitud.agendar' => 'La agregó a una sesión', 'solicitud.aplazar' => 'La aplazó', 'solicitud.decidir' => 'Registró el resultado del comité', 'solicitud.ejecutar' => 'Registró la ejecución', 'solicitud.cerrar' => 'La cerró', 'solicitud.cancelar' => 'La canceló');

	/** Wizard: una seccion a la vez. s=revisar es la vista previa. */
	public function pasoAction()
	{
		$s = $this->_solicitud();
		$x = new Core_Model_Solicitud_Expediente($s);
		$editables = $x->editables();
		$clave = $this->texto('s');
		$secciones = $x->visibles();
		if ($clave !== 'revisar' && !isset($secciones[$clave])) {
			$clave = $editables ? $editables[0] : 'revisar';
		}
		$this->_registrarApertura($s, 'Formulario: ' . ($clave === 'revisar' ? 'Vista previa' : $secciones[$clave]['titulo']));
		$this->titulo($s->solicitud_codigo . ': ' . ($clave === 'revisar' ? 'Vista previa' : $secciones[$clave]['titulo']));
		$v = $this->_view;
		$v->s = $s;
		$v->x = $x;
		$v->n = Core_Model_Solicitud_Expediente::nombres($s);
		$v->clave = $clave;
		$v->editables = $editables;
		$faltan = array();
		foreach ($secciones as $k => $sec) {
			// Lo que llena OPAIN despues no es algo que le falte al proveedor.
			$ajena = $sec['responsable'] === 'secretario' || $s->solicitud_iniciador && $sec['responsable'] === 'opain' && $this->usuario->empresa_tipo !== 'opain';
			$faltan[$k] = $ajena && !in_array($k, $editables, true) ? array() : $x->errores($k);
		}
		$v->faltan = $faltan;
		$v->encargados = $s->solicitud_estado === 'borrador' && $s->solicitud_iniciador ? Flujo::encargados() : array();
		$v->errores = $this->texto('rev') !== '' && $clave !== 'revisar' ? $faltan[$clave] : array();
		// Sin JavaScript, "agregar fila" vuelve con una fila vacia de mas.
		$mas = $this->texto('mas');
		if ($mas !== '' && isset($x->valores[$mas]) && is_array($x->valores[$mas])) {
			$x->valores[$mas][] = array();
		}
		$claves = array_merge(array_keys($secciones), array('revisar'));
		$i = array_search($clave, $claves, true);
		$v->anterior = $i > 0 ? $claves[$i - 1] : null;
		$v->siguiente = isset($claves[$i + 1]) ? $claves[$i + 1] : null;
	}

	public function guardarAction()
	{
		$this->exigirPost();
		$s = $this->_solicitud();
		$id = (int) $s->solicitud_id;
		$clave = $this->texto('seccion');
		$auto = $this->esFetch();
		try {
			$version = Flujo::guardarSeccion($id, $clave, $this->arreglo('c'), (int) $this->texto('version'), $auto);
			if ($auto) {
				$this->json(array('version' => $version, 'hora' => date('H:i')));
			}
			$this->_subir($s, $clave);
			if ($this->texto('quitar') !== '') {
				Core_Model_Adjunto::quitar($s, $this->id('quitar'));
				$this->ir($this->_url($id, 'paso', '&s=' . urlencode($clave)));
			}
		} catch (Core_Model_Aviso $e) {
			if ($auto) {
				$this->json(array('error' => $e->getMessage()), isset($e->campos['conflicto']) ? 409 : 422);
			}
			$this->aviso($e->getMessage(), 'error');
			$this->ir($this->_url($id, 'paso', '&s=' . urlencode($clave)));
		}
		if ($this->texto('agregar') !== '') {
			$this->ir($this->_url($id, 'paso', '&s=' . urlencode($clave) . '&mas=' . urlencode($this->texto('agregar'))));
		}
		$ir = $this->texto('ir');
		if ($ir === 'salir') {
			$this->aviso('Avance guardado.');
			$this->ir($this->_url($id));
		}
		$x = new Core_Model_Solicitud_Expediente(Core_Model_Alcance::solicitud($id));
		$n = count($x->errores($clave));
		if ($n) {
			$this->aviso("Se guardó su avance. Falta corregir $n " . ($n === 1 ? 'campo' : 'campos') . ' de esta sección; puede hacerlo ahora o volver después.', 'warn');
			$this->ir($this->_url($id, 'paso', '&rev=1&s=' . urlencode($clave)));
		}
		$this->ir($this->_url($id, 'paso', '&s=' . urlencode($ir)));
	}

	/** Guarda los archivos del formulario, si esa seccion se puede editar. */
	protected function _subir($s, $clave)
	{
		$nuevos = array();
		$x = new Core_Model_Solicitud_Expediente($s);
		foreach (isset($_FILES['archivos']['name']) && is_array($_FILES['archivos']['name']) ? $_FILES['archivos']['name'] : array() as $campo => $nombres) {
			$def = isset($x->formato->campos[$campo]) ? $x->formato->campos[$campo] : null;
			if (!$def || $def['tipo'] !== 'archivo' || $def['seccion'] !== $clave || !in_array($clave, $x->editables(), true)) {
				throw new Core_Model_Aviso('Esta sección ya no está disponible para editar.');
			}
			foreach ((array) $nombres as $i => $nombre) {
				$f = array();
				foreach (array('name', 'tmp_name', 'size', 'error') as $k) {
					$f[$k] = $_FILES['archivos'][$k][$campo][$i];
				}
				if ($f['error'] !== UPLOAD_ERR_NO_FILE) {
					$nuevos[] = Core_Model_Adjunto::guardar($s, $campo, $f);
				}
			}
		}
		return $nuevos;
	}

	public function subirAction()
	{
		$this->exigirPost();
		$s = $this->_solicitud();
		try {
			$ids = $this->_subir($s, $this->texto('seccion'));
			$html = '';
			foreach (Core_Model_Adjunto::deSolicitud($s->solicitud_id, $ids) as $lista) {
				foreach ($lista as $a) {
					$html .= Core_Model_Formato_Pintor::archivo($a, true);
				}
			}
			$this->json(array('html' => $html));
		} catch (Core_Model_Aviso $e) {
			$this->json(array('error' => $e->getMessage()), 422);
		}
	}

	public function quitarAction()
	{
		$this->exigirPost();
		$s = $this->_solicitud();
		$x = new Core_Model_Solicitud_Expediente($s);
		$id = $this->id('archivo');
		foreach ($x->archivos as $campo => $lista) {
			foreach ($lista as $a) {
				if ((int) $a->adjunto_id === $id && in_array($x->formato->campos[$campo]['seccion'], $x->editables(), true)) {
					Core_Model_Adjunto::quitar($s, $id);
					$this->json(array('ok' => true));
				}
			}
		}
		$this->json(array('error' => 'Ese archivo ya no se puede quitar.'), 422);
	}

	public function adjuntoAction()
	{
		$a = Core_Model_Adjunto::paraDescargar($this->id());
		if (!$a) {
			$this->noEncontrado();
		}
		Core_Model_Auditoria::registrar('adjunto.descargar', array('entidad' => 'adjunto', 'entidad_id' => $a->adjunto_id, 'solicitud' => $a->adjunto_solicitud, 'despues' => array('archivo' => $a->adjunto_nombre)));
		$this->descargar($a->adjunto_nombre, $a->adjunto_tipo, file_get_contents($a->ruta));
	}

	/** Documento oficial en Excel o PDF; con rev, el de una revision firmada. */
	protected function _documento($tipo)
	{
		$s = $this->_solicitud();
		$rev = (int) $this->texto('rev');
		try {
			$d = new Core_Model_Exportar_Datos($s, $rev);
			$contenido = $tipo === 'excel' ? Core_Model_Exportar_Excel::generar($d) : Core_Model_Exportar_Pdf::solicitud($d);
		} catch (Core_Model_Aviso $e) {
			$this->aviso($e->getMessage(), 'error');
			$this->ir($this->_url($s->solicitud_id));
		}
		Core_Model_Auditoria::registrar('solicitud.descargar', array('entidad' => 'solicitud', 'entidad_id' => $s->solicitud_id, 'solicitud' => $s->solicitud_id, 'despues' => array('documento' => $tipo, 'revision' => $d->revision ? $d->revision->revision_numero : 'sin firmar')));
		$nombre = $s->solicitud_codigo . ($d->revision ? ' rev ' . $d->revision->revision_numero : ' borrador');
		$tipo === 'excel' ? $this->descargar("$nombre.xlsx", 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', $contenido) : $this->descargar("$nombre.pdf", 'application/pdf', $contenido);
	}

	/** El Excel oficial trae impreso lo del comite: solo para OPAIN. La empresa descarga el PDF. */
	public function excelAction()
	{
		if (Core_Model_Zona::esProveedor()) {
			$this->noEncontrado();
		}
		$this->_documento('excel');
	}
	public function pdfAction() { $this->_documento('pdf'); }

	public function asignarAction() { $this->_accion(fn($id) => Flujo::asignar($id), 'Solicitud asignada.', 'Se avisó al proveedor.'); }
	public function tomarAction()
	{
		$s = $this->_solicitud();
		$this->hacer(function () use ($s) {
			Flujo::tomar($s->solicitud_id);
			return $this->_url($s->solicitud_id, 'paso');
		}, 'La solicitud es suya. Su avance se guarda solo.', $this->_url($s->solicitud_id));
	}
	public function liberarAction() { $this->_accion(fn($id) => Flujo::liberar($id), 'Liberada. Otra persona de su empresa la puede tomar.'); }
	public function reasignarAction() { $this->_accion(fn($id) => Flujo::reasignar($id, $this->id('usuario')), 'Solicitud reasignada.'); }
	public function enviarAction() { $this->_accion(fn($id) => Flujo::enviar($id, $this->id('persona') ?: null), 'Enviada.'); }
	public function transferirAction()
	{
		$s = $this->_solicitud();
		// Vuelve a la lista: quien la pasa puede dejar de verla.
		$this->hacer(function () use ($s) {
			Flujo::transferir((int) $s->solicitud_id, $this->id('persona'));
			return $this->zona . '/solicitud';
		}, "{$s->solicitud_codigo} quedó a cargo de otra persona.", $this->_url($s->solicitud_id), 'Se le avisó.');
	}
	public function devolverAction() { $this->_accion(fn($id) => Flujo::devolver($id, $this->arreglo('obs')), 'Devuelta con observaciones.'); }
	public function firmarAction() { $this->_accion(fn($id) => Flujo::firmar($id, $this->texto('nombre'), $this->texto('rol'), $this->texto('acepta') === '1', $this->arreglo('c')), 'Firmada.', 'Se avisó a quienes deciden en el comité.'); }
	public function decidirAction()
	{
		$aprueba = $this->texto('decision') === 'aprobar';
		$this->_accion(fn($id) => Core_Model_Comite::decidir($id, $this->id('cargo'), $this->texto('decision'), $this->texto('comentario'), $this->arreglo('obs'), $this->texto('numero')), $aprueba ? 'Aprobada.' : 'Devuelta para corregir.', $aprueba ? 'Se avisó al solicitante y a la empresa.' : 'Se avisó a quien debe corregir.');
	}
	public function cancelarAction() { $this->_accion(fn($id) => Flujo::cancelar($id, $this->texto('motivo')), 'Solicitud cancelada.'); }
	public function ejecutarAction() { $this->_accion(fn($id) => Flujo::ejecutar($id, array('resultado' => $this->texto('resultado'), 'inicio' => $this->texto('inicio'), 'fin' => $this->texto('fin'), 'nota' => $this->texto('nota'))), 'Ejecución registrada.'); }
	public function cerrarAction() { $this->_accion(fn($id) => Flujo::cerrar($id, $this->texto('nota'), $this->texto('acepta') === '1'), 'Solicitud cerrada.'); }
	public function ticketAction() { $this->_accion(fn($id) => Flujo::ticket($id, $this->texto('ticket')), 'Ticket guardado.'); }
	public function empresaAction() { $this->_accion(fn($id) => Flujo::empresa($id, $this->id('empresa')), 'Proveedor actualizado.'); }
	public function comentarAction() { $this->_accion(fn($id) => Flujo::comentar($id, $this->texto('texto'), $this->texto('compartir') === '1'), 'Comentario guardado.'); }
}
