<?php

class Page_inicioController extends Page_appController
{
	protected $vistas = 'inicio';
	protected $botonpanel = 19;
	protected $menu = 'inicio';

	public function indexAction()
	{
		$this->titulo('Inicio');
		$this->_view->pendientes = Core_Model_Solicitud_Consulta::pendientes();
		$this->_view->porEstado = Core_Model_Solicitud_Consulta::porEstado();
		$this->_view->enComite = $this->usuario->empresa_tipo === 'opain' ? Core_Model_Solicitud_Consulta::listar(array('estado' => 'en_comite'), 'ventana') : array();
		$this->_view->decisiones = Core_Model_Comite::porDecidir();
	}

	public function avisosAction()
	{
		$this->menu = '';
		$this->titulo('Avisos');
		$this->_view->lista = (new Core_Model_DbTable_Notificacion())->ultimas($this->usuario->user_id, 100);
	}

	/** Lo que muestra el panel de la campana. */
	public function campanaAction()
	{
		$avisos = new Core_Model_DbTable_Notificacion();
		$e = fn($t) => Core_Model_Ui::e($t);
		$h = '';
		foreach ($avisos->ultimas($this->usuario->user_id, 8) as $x) {
			// "CC-2026-0001: Aprobada" se muestra con el codigo abajo, junto al titulo de la solicitud.
			list($codigo, $titulo) = preg_match('/^(CC-[\d-]+): (.+)$/su', $x->notificacion_titulo, $m) ? array($m[1] . ' · ', $m[2]) : array('', $x->notificacion_titulo);
			list($icono, $color) = Core_Model_DbTable_Notificacion::icono($titulo);
			$h .= '<a class="campana-aviso' . ($x->notificacion_leida ? '' : ' campana-aviso--nuevo') . '" href="' . $this->zona . '/inicio/aviso?id=' . $e(Core_Model_IdCrypt::encrypt($x->notificacion_id)) . '"><span class="campana-aviso__icono' . ($color ? " campana-aviso__icono--$color" : '') . '">' . Core_Model_Ui::icono($icono) . '</span><span><span class="campana-aviso__titulo">' . $e($titulo) . ($x->notificacion_leida ? '' : '<span class="visually-hidden solo-lector"> (sin leer)</span>') . '</span><span class="campana-aviso__texto">' . $e($codigo . strtok($x->notificacion_texto, "\n")) . '</span><span class="campana-aviso__hora">' . $e(Core_Model_Ui::hace($x->notificacion_fecha)) . '</span></span></a>';
		}
		$this->json(array('html' => $h, 'sinLeer' => $avisos->sinLeer($this->usuario->user_id), 'csrf' => $this->_csrf->generateCode(self::CSRF)));
	}

	/** Abre un aviso: lo marca como leido y lleva a lo que cuenta. */
	public function avisoAction()
	{
		$ruta = (new Core_Model_DbTable_Notificacion())->abrir($this->id(), $this->usuario->user_id);
		if ($ruta === null) {
			$this->noEncontrado();
		}
		$this->ir($ruta ?: $this->zona . '/inicio/avisos');
	}

	public function leidosAction()
	{
		if ($this->esFetch()) {
			$this->exigirPost();
			(new Core_Model_DbTable_Notificacion())->marcarLeidas($this->usuario->user_id);
			$this->json(array('ok' => true));
		}
		$this->hacer(fn() => (new Core_Model_DbTable_Notificacion())->marcarLeidas($this->usuario->user_id), 'Avisos marcados como leídos.', $this->zona . '/inicio/avisos');
	}
}
