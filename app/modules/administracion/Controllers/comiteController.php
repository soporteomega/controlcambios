<?php

/** Comites: cargos que deciden, con titular y suplente, y asistentes. */
class Administracion_comiteController extends Administracion_mainController
{
	public $botonpanel = 24;
	protected $permiso = 'comite.administrar';
	protected $_csrf_section = 'administracion_comite';

	public function indexAction()
	{
		$this->_titulo('Comités');
		$this->_view->lista = App::getDbConnection()->execute('SELECT c.*, (SELECT COUNT(*) FROM comite_cargo WHERE cargo_comite = comite_id AND cargo_estado = 1) AS cargos, (SELECT COUNT(*) FROM comite_miembro WHERE miembro_comite = comite_id) AS miembros FROM comite c ORDER BY comite_nombre')->fetchAsObject();
	}

	public function manageAction()
	{
		$id = $this->_getDecryptedIdParam('id');
		$db = App::getDbConnection();
		$c = $db->execute('SELECT * FROM comite WHERE comite_id = ?', array($id))->fetchAsObject();
		if (!$c) {
			$this->_noEncontrado();
		}
		$this->_titulo($c[0]->comite_nombre);
		$v = $this->_view;
		$v->comite = $c[0];
		$v->cargos = Core_Model_Comite::cargos($id);
		$v->deciden = $this->_gente(array('comite.decidir'));
		$v->miembros = $db->execute('SELECT user_id, user_names, user_state, empresa_nombre FROM comite_miembro INNER JOIN user ON user_id = miembro_user INNER JOIN empresa ON empresa_id = user_empresa_id WHERE miembro_comite = ? ORDER BY user_names', array($id))->fetchAsObject();
		$ya = array_map(fn($m) => (int) $m->user_id, $v->miembros);
		$v->disponibles = array_filter($this->_gente(array('comite.asistir')), fn($u) => !in_array((int) $u->user_id, $ya, true));
	}

	/** Personas activas de OPAIN con alguno de estos permisos, segun sus roles y ajustes. */
	protected function _gente(array $permisos)
	{
		$in = implode(',', array_fill(0, count($permisos), '?'));
		$lista = App::getDbConnection()->execute("SELECT DISTINCT u.user_id, u.user_names, e.empresa_nombre FROM user u INNER JOIN empresa e ON e.empresa_id = u.user_empresa_id
			WHERE u.user_state = 1 AND e.empresa_tipo = 'opain'
			AND (EXISTS (SELECT 1 FROM user_rol INNER JOIN rol_permiso ON rolper_rol = userrol_rol WHERE userrol_user = u.user_id AND rolper_permiso IN ($in)) OR EXISTS (SELECT 1 FROM user_permiso WHERE userper_user = u.user_id AND userper_efecto = 'agregado' AND userper_permiso IN ($in)))
			AND NOT EXISTS (SELECT 1 FROM user_permiso WHERE userper_user = u.user_id AND userper_efecto = 'quitado' AND userper_permiso IN ($in)) ORDER BY u.user_names", array_merge($permisos, $permisos, $permisos))->fetchAsObject();
		return $lista;
	}

	protected function _cambiar(callable $trabajo, $ok, $accion)
	{
		$id = $this->_getDecryptedIdParam('id');
		$this->_hacer(function () use ($id, $trabajo, $accion) {
			App::getDbConnection()->transaccion(function ($db) use ($id, $trabajo, $accion) {
				$foto = fn() => array('cargos' => array_map(fn($c) => "{$c->cargo_nombre}: " . ($c->titular ?: 'vacante') . ($c->suplente ? " / {$c->suplente}" : ''), Core_Model_Comite::cargos($id)), 'asistentes' => array_map(fn($m) => $m->user_names, $db->execute('SELECT user_names FROM comite_miembro INNER JOIN user ON user_id = miembro_user WHERE miembro_comite = ? ORDER BY user_names', array($id))->fetchAsObject()));
				$antes = $foto();
				$trabajo($db, $id);
				Core_Model_Auditoria::registrar($accion, array('entidad' => 'comite', 'entidad_id' => $id, 'antes' => $antes, 'despues' => $foto()));
			});
		}, $ok, '/administracion/comite/manage?id=' . $this->encryptId($id));
	}

	public function saveAction()
	{
		$this->_hacer(function () {
			$nombre = trim($this->_getRawParam('comite_nombre'));
			if ($nombre === '') {
				throw new Core_Model_Aviso('Escriba el nombre del comité.');
			}
			$db = App::getDbConnection();
			$db->execute('INSERT INTO comite (comite_nombre) VALUES (?)', array($nombre));
			$id = $db->getInsertId();
			Core_Model_Auditoria::registrar('comite.crear', array('entidad' => 'comite', 'entidad_id' => $id, 'despues' => array('nombre' => $nombre)));
			return '/administracion/comite/manage?id=' . $this->encryptId($id);
		}, 'Comité creado. Agregue sus cargos.', '/administracion/comite');
	}

	public function cargosAction()
	{
		$this->_cambiar(function ($db, $id) {
			$filas = $this->getRequest()->_getParam('cargo', array());
			$pueden = array_map(fn($u) => (int) $u->user_id, $this->_gente(array('comite.decidir')));
			foreach (is_array($filas) ? $filas : array() as $cargoId => $c) {
				$nombre = trim(isset($c['nombre']) ? (string) $c['nombre'] : '');
				$persona = function ($k) use ($c, $pueden, $nombre) {
					$u = (int) Core_Model_IdCrypt::decrypt(isset($c[$k]) ? (string) $c[$k] : '');
					if ($u && !in_array($u, $pueden, true)) {
						throw new Core_Model_Aviso("Quien ocupe «{$nombre}» debe ser de OPAIN y tener el permiso para decidir.");
					}
					return $u ?: null;
				};
				if ($cargoId === 'nuevo') {
					if ($nombre !== '') {
						$db->execute('INSERT INTO comite_cargo (cargo_comite, cargo_nombre, cargo_orden, cargo_requerido, cargo_titular, cargo_suplente) SELECT ?, ?, COALESCE(MAX(cargo_orden), 0) + 1, 1, ?, ? FROM comite_cargo WHERE cargo_comite = ?', array($id, $nombre, $persona('titular'), $persona('suplente'), $id));
					}
					continue;
				}
				if ($nombre === '') {
					throw new Core_Model_Aviso('El nombre del cargo no puede quedar vacío.');
				}
				if (!empty($c['quitar'])) {
					if ($db->execute("SELECT 1 FROM item_cargo INNER JOIN sesion_item ON item_id = itemcar_item WHERE itemcar_cargo = ? AND item_estado <> 'cerrado'", array((int) $cargoId))->fetchAsObject()) {
						throw new Core_Model_Aviso("«{$nombre}» decide en una sesión abierta. Quítelo después de cerrarla.");
					}
					$db->execute('UPDATE comite_cargo SET cargo_estado = 2 WHERE cargo_id = ? AND cargo_comite = ?', array((int) $cargoId, $id));
					continue;
				}
				$db->execute('UPDATE comite_cargo SET cargo_nombre = ?, cargo_titular = ?, cargo_suplente = ?, cargo_requerido = ? WHERE cargo_id = ? AND cargo_comite = ?', array($nombre, $persona('titular'), $persona('suplente'), empty($c['requerido']) ? 0 : 1, (int) $cargoId, $id));
			}
		}, 'Cargos actualizados.', 'comite.cargos');
	}

	public function miembroAction()
	{
		$this->_cambiar(function ($db, $id) {
			if ($quitar = $this->_getDecryptedIdParam('quitar')) {
				$db->execute('DELETE FROM comite_miembro WHERE miembro_comite = ? AND miembro_user = ?', array($id, $quitar));
				return;
			}
			$usuarios = $this->getRequest()->_getParam('usuarios', array());
			$pueden = array_map(fn($u) => (int) $u->user_id, $this->_gente(array('comite.asistir')));
			foreach (is_array($usuarios) ? $usuarios : array() as $t) {
				$u = (int) Core_Model_IdCrypt::decrypt((string) $t);
				if (in_array($u, $pueden, true)) {
					$db->execute('INSERT IGNORE INTO comite_miembro VALUES (?, ?)', array($id, $u));
				}
			}
		}, 'Asistentes actualizados.', 'comite.asistentes');
	}
}
