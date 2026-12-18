<?php

/**
 * Ingreso unico a la plataforma: login, salida, recuperacion de clave y
 * activacion de cuentas invitadas. El administrador usa este mismo ingreso.
 */
class Page_accesoController extends Controllers_Abstract
{
	const CSRF = 'app';

	public function init()
	{
		$this->setLayout('page_acceso');
		header('Cache-Control: no-store');
		$this->_view->aviso = Session::getInstance()->get('app_aviso');
		Session::getInstance()->set('app_aviso', null);
	}

	public function indexAction()
	{
		if (Core_Model_Sesion::usuario()) {
			$this->_ir(Core_Model_Sesion::inicio());
		}
		$this->getLayout()->setTitle('Ingresar');
		if ($this->_getRawParam('fin') === '1' && !$this->_view->aviso) {
			$this->_view->aviso = array('texto' => 'Su sesión terminó. Ingrese de nuevo.', 'tipo' => '');
		}
		$this->_view->recordado = RECORDAR_CUENTA_ENABLED ? (string) ($_COOKIE[RECORDAR_CUENTA_COOKIE] ?? '') : '';
	}

	public function entrarAction()
	{
		$user = trim($this->_getRawParam('user'));
		$clave = $this->_getRawParam('password');
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->_isValidCsrf(self::CSRF)) {
			$this->_avisar('El formulario expiró. Intente de nuevo.', '/page/acceso');
		}
		if ($user === '' || $clave === '') {
			$this->_avisar('Escriba su usuario y su contraseña.', '/page/acceso');
		}

		$ip = $_SERVER['REMOTE_ADDR'];
		$intentos = new Core_Model_DbTable_Intento();
		if (!$intentos->permitir('login', $user, $ip)) {
			Core_Model_Auditoria::registrar('login.bloqueado', array('usuario' => $user));
			$this->_avisar('Demasiados intentos. Espere ' . Core_Model_DbTable_Intento::MINUTOS_VENTANA . ' minutos y vuelva a intentarlo.', '/page/acceso');
		}

		$modelo = new Core_Model_DbTable_User();
		$cuenta = $modelo->autenticateUser($user, $clave) ? $modelo->searchUserByUser($user) : false;
		if ($cuenta) {
			Core_Model_Sesion::iniciar($cuenta);
		}
		// usuario() vuelve a comprobar que la cuenta y su empresa esten activas.
		if (!$cuenta || !Core_Model_Sesion::usuario()) {
			unset($_SESSION['kt_login_id']);
			Core_Model_Sesion::reiniciar();
			Core_Model_Auditoria::registrar('login.fallido', array('usuario' => $user));
			$this->_avisar($cuenta ? 'Su cuenta o su empresa está inactiva. Contacte al administrador.' : 'El usuario o la contraseña son incorrectos.', '/page/acceso');
		}
		$intentos->limpiar('login', $user, $ip);
		Core_Model_Auditoria::registrar('login');
		if (RECORDAR_CUENTA_ENABLED) {
			$recordar = $this->_getRawParam('recordar') === '1';
			setcookie(RECORDAR_CUENTA_COOKIE, $recordar ? $cuenta->user_user : '', array('expires' => $recordar ? time() + RECORDAR_CUENTA_LIFETIME : 1, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Lax'));
		}

		$this->_ir(Core_Model_Sesion::tomarVolver());
	}

	public function salirAction()
	{
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && $this->_isValidCsrf(self::CSRF)) {
			Core_Model_Auditoria::registrar('logout');
			Session::getInstance()->destroy();
		}
		$this->_ir('/page/acceso');
	}

	public function olvidoAction()
	{
		$this->getLayout()->setTitle('Recuperar contraseña');
	}

	/**
	 * La respuesta es la misma exista o no la cuenta: cualquier diferencia
	 * permitiria averiguar que correos estan registrados.
	 */
	public function enlaceAction()
	{
		if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !$this->_isValidCsrf(self::CSRF)) {
			$this->_avisar('El formulario expiró. Intente de nuevo.', '/page/acceso/olvido');
		}
		$email = trim($this->_getRawParam('email'));
		if (filter_var($email, FILTER_VALIDATE_EMAIL) && (new Core_Model_DbTable_Intento())->permitir('recuperacion', $email, $_SERVER['REMOTE_ADDR'])) {
			// El correo no es unico en la tabla: cada cuenta recibe su enlace.
			foreach ((new Core_Model_DbTable_User())->getList('user_email = ? AND user_state = 1', '', array($email)) as $user) {
				Core_Model_Invitacion::enviar($user->user_id, 'recuperacion');
			}
		}
		$this->_avisar('Si el correo está registrado, recibirá un enlace para cambiar su contraseña. Vence en ' . Core_Model_DbTable_Recuperacion::MINUTOS_VIGENCIA . ' minutos.', '/page/acceso/olvido', 'ok');
	}

	/** Definir la clave desde un enlace, por recuperacion o por invitacion. */
	public function claveAction()
	{
		$this->getLayout()->setTitle('Definir contraseña');
		$codigo = $this->_getRawParam('code');
		$enlaces = new Core_Model_DbTable_Recuperacion();
		$user = $enlaces->usuarioPorCodigo($codigo);
		if (!$user) {
			$this->_avisar('El enlace no es válido, ya se usó o venció. Solicite uno nuevo.', '/page/acceso/olvido');
		}
		$this->_view->codigo = $codigo;
		$this->_view->cuenta = $user->user_user;
		if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
			return;
		}
		$clave = $this->_getRawParam('password');
		$error = Core_Model_Clave::error($clave);
		if (!$this->_isValidCsrf(self::CSRF)) {
			$error = 'El formulario expiró. Intente de nuevo.';
		} elseif ($clave !== $this->_getRawParam('re_password')) {
			$error = 'Las dos contraseñas no son iguales.';
		}
		if ($error !== '') {
			$this->_view->aviso = array('texto' => $error, 'tipo' => 'error');
			return;
		}
		$listo = App::getDbConnection()->transaccion(function () use ($enlaces, $codigo, $user, $clave) {
			if (!$enlaces->consumir($codigo)) {
				return false;
			}
			(new Core_Model_DbTable_User())->changePassword($user->user_id, $clave);
			$enlaces->anular($user->user_id);
			Core_Model_Auditoria::registrar('usuario.clave', array('usuario' => $user->user_user, 'entidad' => 'user', 'entidad_id' => $user->user_id));
			return true;
		});
		$this->_avisar($listo ? 'Su contraseña quedó guardada. Ya puede ingresar.' : 'El enlace no es válido, ya se usó o venció. Solicite uno nuevo.', '/page/acceso', $listo ? 'ok' : 'error');
	}

	protected function _avisar($texto, $url, $tipo = 'error')
	{
		Session::getInstance()->set('app_aviso', array('texto' => $texto, 'tipo' => $tipo));
		$this->_ir($url);
	}

	protected function _ir($url)
	{
		header('Location: ' . $url);
		exit;
	}
}
