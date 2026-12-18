<?php

use Core_Model_Comite as Comite;

class Page_sesionesController extends Page_appController
{
	protected $vistas = 'sesiones';
	protected $botonpanel = 31;
	protected $menu = 'comite';
	protected $permiso = array('comite.sesiones', 'comite.decidir', 'comite.asistir', 'comite.administrar', 'auditoria.ver');

	protected function _sesion()
	{
		$se = Comite::sesion($this->id());
		if (!$se) {
			$this->noEncontrado();
		}
		return $se;
	}

	protected function _url($id, $accion = 'sesion')
	{
		return "{$this->zona}/sesiones/$accion?id=" . Core_Model_IdCrypt::encrypt($id);
	}

	protected function _accion(callable $trabajo, $ok, $vuelve = 'sesion')
	{
		$id = $this->id();
		$this->hacer(function () use ($trabajo, $id) {
			$trabajo($id);
		}, $ok, $this->_url($id, $vuelve));
	}

	public function indexAction()
	{
		$this->titulo('Comité');
		$this->_view->sesiones = Comite::sesiones();
		$this->_view->comites = App::getDbConnection()->execute('SELECT * FROM comite WHERE comite_estado = 1 ORDER BY comite_nombre')->fetchAsObject();
	}

	public function crearAction()
	{
		$this->hacer(fn() => $this->_url(Comite::guardarSesion(0, array('comite' => $this->id('comite'), 'tipo' => $this->texto('tipo'), 'fecha' => $this->texto('fecha'), 'lugar' => $this->texto('lugar')))), 'Sesión creada. Arme la agenda.', $this->zona . '/sesiones');
	}

	public function sesionAction()
	{
		$se = $this->_sesion();
		$this->titulo('Sesión ' . $se->sesion_numero);
		$v = $this->_view;
		$v->se = $se;
		$v->agenda = Comite::agenda($se->sesion_id);
		$v->cargos = Comite::cargos($se->sesion_comite);
		$v->gente = Comite::participantes($se);
		$v->administra = Core_Model_Permisos::puede('comite.sesiones');
		$v->listas = $v->administra ? Core_Model_Solicitud_Consulta::listar(array('estado' => 'lista_comite')) : array();
	}

	public function guardarAction() { $this->_accion(fn($id) => Comite::guardarSesion($id, array('tipo' => $this->texto('tipo'), 'fecha' => $this->texto('fecha'), 'lugar' => $this->texto('lugar'))), 'Sesión actualizada.'); }
	public function agregarAction() { $this->_accion(fn($id) => Comite::agregar($id, array_filter(array_map(fn($t) => (int) Core_Model_IdCrypt::decrypt($t), $this->arreglo('solicitudes')))), 'Agenda actualizada.'); }
	public function itemAction() { $this->_accion(fn($id) => Comite::editarItem($id, $this->id('item'), $this->texto('presentador'), $this->arreglo('cargos')), 'Punto actualizado.'); }
	public function moverAction() { $this->_accion(fn($id) => Comite::mover($id, $this->id('item'), (int) $this->texto('paso')), 'Orden actualizado.'); }
	public function quitarAction() { $this->_accion(fn($id) => Comite::quitar($id, $this->id('item')), 'Solicitud fuera de la agenda. Sigue lista para otra sesión.'); }
	public function convocarAction() { $this->_accion(fn($id) => Comite::convocar($id), 'Convocatoria enviada.'); }
	public function iniciarAction() { $this->_accion(fn($id) => Comite::iniciar($id), 'Sesión iniciada.', 'sala'); }
	public function cancelarAction() { $this->_accion(fn($id) => Comite::cancelarSesion($id), 'Sesión cancelada. Sus solicitudes quedaron listas para otra.'); }
	public function presentarAction() { $this->_accion(fn($id) => Comite::presentar($id, $this->id('item')), 'Punto en pantalla.', 'sala'); }
	public function asistenciaAction() { $this->_accion(fn($id) => Comite::asistencia($id, array_map(fn($t) => (int) Core_Model_IdCrypt::decrypt($t), $this->arreglo('presentes')), $this->texto('notas')), 'Asistencia guardada.', 'sala'); }
	public function decidirAction() { $this->_accion(fn($id) => Comite::decidir($id, $this->id('item'), $this->id('cargo'), $this->texto('decision'), $this->texto('comentario'), $this->arreglo('obs')), 'Su decisión quedó registrada.', 'sala'); }
	public function cerraritemAction() { $this->_accion(fn($id) => Comite::cerrarItem($id, $this->id('item'), $this->texto('aplazar') === '1', $this->texto('nota')), 'Punto cerrado.', 'sala'); }
	public function cerrarAction() { $this->_accion(fn($id) => Comite::cerrarSesion($id), 'Sesión cerrada. Ya puede descargar el acta.'); }

	/** Pantalla de la reunion: se proyecta y tambien se usa desde el celular. */
	public function salaAction()
	{
		$se = $this->_sesion();
		if ($se->sesion_estado !== 'en_curso') {
			$this->ir($this->_url($se->sesion_id));
		}
		$this->titulo('Sesión ' . $se->sesion_numero . ' en curso');
		$v = $this->_view;
		$v->se = $se;
		$v->agenda = Comite::agenda($se->sesion_id);
		$v->actual = self::_actual($v->agenda);
		$v->administra = Core_Model_Permisos::puede('comite.sesiones');
		$v->gente = $v->administra ? Comite::participantes($se) : array();
		$v->x = $v->actual ? new Core_Model_Solicitud_Expediente(Core_Model_Alcance::solicitud($v->actual->solicitud_id)) : null;
		if ($v->x) {
			Core_Model_Auditoria::registrar('solicitud.ver', array('entidad' => 'solicitud', 'entidad_id' => $v->x->solicitud->solicitud_id, 'solicitud' => $v->x->solicitud->solicitud_id, 'despues' => array('pantalla' => 'Sesión ' . $se->sesion_numero . ' del comité')));
		}
		$v->huella = self::_huella($se, $v->agenda);
	}

	protected static function _actual(array $agenda)
	{
		foreach ($agenda as $i) {
			if ($i->item_estado === 'presentando') {
				return $i;
			}
		}
		return null;
	}

	/** Cambia cuando hay algo que obligue a recargar la pantalla completa. */
	protected static function _huella($se, array $agenda)
	{
		$a = self::_actual($agenda);
		return md5(json_encode(array($se->sesion_estado, $a ? $a->item_id : 0, array_map(fn($i) => array($i->item_id, $i->item_estado), $agenda))));
	}

	/** Estado en vivo para la sala. */
	public function estadoAction()
	{
		$se = $this->_sesion();
		$agenda = Comite::agenda($se->sesion_id);
		$actual = self::_actual($agenda);
		$this->json(array('huella' => self::_huella($se, $agenda), 'cargos' => $actual ? self::cargosHtml($actual) : ''));
	}

	public static function cargosHtml($i)
	{
		$hechas = count(array_filter($i->cargos, fn($c) => $c->aprobacion_id));
		$n = count($i->cargos);
		$h = '<div class="pila"><div class="fila fila--entre"><strong>' . $hechas . ' de ' . $n . ' cargos han decidido</strong></div><div class="progreso" role="progressbar" aria-label="Decisiones" aria-valuemin="0" aria-valuemax="' . $n . '" aria-valuenow="' . $hechas . '"><i style="--v:' . ($n ? round($hechas / $n * 100) : 0) . '%"></i></div><div class="cargos">';
		foreach ($i->cargos as $c) {
			$d = $c->aprobacion_id ? Comite::DECISIONES[$c->aprobacion_decision] : null;
			$h .= '<div class="cargo' . ($d ? ' cargo--' . $c->aprobacion_decision : '') . '"><strong>' . Core_Model_Ui::e($c->cargo_nombre) . '</strong><span class="suave chico">' . Core_Model_Ui::e($d ? $c->aprobacion_nombre : ($c->titular ?: $c->suplente ?: 'Sin persona asignada')) . '</span><div>' . ($d ? Core_Model_Ui::badge($d[0], $d[1], $d[2]) : Core_Model_Ui::badge('Pendiente', '', 'reloj')) . '</div>';
			if ($c->aprobacion_comentario) {
				$h .= '<p class="texto chico">' . Core_Model_Ui::e($c->aprobacion_comentario) . '</p>';
			}
			foreach (json_decode((string) $c->aprobacion_secciones, true) ?: array() as $t) {
				$h .= '<p class="texto chico">' . Core_Model_Ui::e($t) . '</p>';
			}
			$h .= '</div>';
		}
		return $h . '</div></div>';
	}

	public function actaAction()
	{
		$se = $this->_sesion();
		if ($se->sesion_estado !== 'cerrada' || $this->usuario->empresa_tipo !== 'opain') {
			$this->noEncontrado();
		}
		Core_Model_Auditoria::registrar('sesion.acta', array('entidad' => 'sesion', 'entidad_id' => $se->sesion_id));
		$this->descargar("Acta comite {$se->sesion_numero}.pdf", 'application/pdf', Core_Model_Exportar_Pdf::acta($se));
	}
}
