<?php

use Core_Model_Comite as Comite;

/** Comite: lo que espera decision y, por sesion, lo ya decidido. Se decide desde la solicitud. */
class Page_sesionesController extends Page_appController
{
	protected $vistas = 'sesiones';
	protected $botonpanel = 31;
	protected $menu = 'comite';
	protected $permiso = array('comite.sesiones', 'comite.decidir', 'comite.asistir', 'comite.administrar', 'auditoria.ver');

	protected function _url($id)
	{
		return "{$this->zona}/sesiones/sesion?id=" . Core_Model_IdCrypt::encrypt($id);
	}

	public function indexAction()
	{
		$this->titulo('Comité');
		$this->_view->enComite = Core_Model_Solicitud_Consulta::listar(array('estado' => 'en_comite'), 'ventana');
		$this->_view->decide = (bool) Comite::misCargos();
		$this->_view->sesiones = Comite::sesiones();
	}

	public function sesionAction()
	{
		$se = Comite::sesion($this->id());
		if (!$se) {
			$this->ir($this->zona . '/sesiones'); // un aviso viejo, de una sesion que ya no existe
		}
		$this->titulo('Sesión ' . $se->sesion_numero);
		$this->_view->se = $se;
		$this->_view->decididas = Comite::decididas($se->sesion_id);
		$this->_view->administra = Core_Model_Permisos::puede('comite.sesiones');
	}

	/** La sala ya no existe: los enlaces viejos llevan a la sesion. */
	public function salaAction()
	{
		$this->ir($this->_url($this->id()));
	}

	public function notasAction()
	{
		$id = $this->id();
		$this->hacer(function () use ($id) {
			Comite::notas($id, $this->texto('notas'));
		}, 'Notas guardadas.', $this->_url($id));
	}

	public function moverAction()
	{
		$id = $this->id();
		$this->hacer(fn() => $this->_url(Comite::mover($id, $this->id('item'), $this->texto('numero'))), 'Número de sesión corregido.', $this->_url($id));
	}

	public function actaAction()
	{
		$se = Comite::sesion($this->id());
		if (!$se || $this->usuario->empresa_tipo !== 'opain') {
			$this->noEncontrado();
		}
		Core_Model_Auditoria::registrar('sesion.acta', array('entidad' => 'sesion', 'entidad_id' => $se->sesion_id));
		$this->descargar("Acta comite {$se->sesion_numero}.pdf", 'application/pdf', Core_Model_Exportar_Pdf::acta($se));
	}
}
