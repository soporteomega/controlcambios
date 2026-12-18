<?php

/**
 *
 */

class Session
{
    protected static $_instance = null;

    private function __construct()
    {
    }

    public function set($name, $value)
    {
        $_SESSION[$name] = $value;
    }

    public function get($name, $default = null)
    {
        return $_SESSION[$name] ?? $default;
    }

    /**
     * Cierra la sesion de verdad.
     *
     * session_destroy() por si solo borra el archivo de sesion en el servidor
     * pero deja $_SESSION cargado durante el resto de la peticion y deja la
     * cookie viva en el navegador, asi que el usuario seguia "logueado" hasta
     * la siguiente peticion. Aca se limpian las tres cosas.
     */
    public function destroy()
    {
        $_SESSION = array();

        if (ini_get('session.use_cookies') && !headers_sent()) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => isset($params['samesite']) && $params['samesite'] !== '' ? $params['samesite'] : 'Lax'
            ]);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function getInstance()
    {
        if (null == self::$_instance) {
            self::$_instance = new Session();
        }
        return self::$_instance;
    }
}