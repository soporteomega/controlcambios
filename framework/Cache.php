<?php

/**
 * Cache de archivos para datos ya resueltos.
 *
 * El armado de una pagina de contenido hace una consulta por cada contenedor,
 * una por cada hijo y una por cada nieto: una seccion con diez bloques puede
 * pasar de treinta consultas. Como ese contenido solo cambia cuando alguien
 * guarda en el administrador, se resuelve una vez y se guarda en disco.
 *
 * Se cachean datos, no HTML. Asi un cambio en una plantilla se ve de inmediato
 * y el cache no depende del usuario en sesion ni del modo de edicion.
 *
 * Esta desactivado en desarrollo para no tener que limpiarlo a cada cambio.
 *
 * GENERACION. El nombre de cada archivo incluye la generacion vigente, que
 * flush() cambia. Sin eso habia una carrera que dejaba datos viejos una hora
 * entera:
 *
 *   1. un visitante pide una pagina sin cache y lee la base (datos viejos);
 *   2. mientras tanto el administrador guarda y flush() borra el cache;
 *   3. la peticion del visitante termina y ESCRIBE los datos viejos.
 *
 * Con la generacion, el paso 3 escribe en un archivo de la generacion anterior
 * que ya nadie lee. Funciona porque la generacion se lee ANTES de consultar la
 * base, y el administrador vacia DESPUES de escribir en ella: quien ve la
 * generacion nueva ve tambien los datos nuevos. Los archivos huerfanos de
 * generaciones viejas se borran en el siguiente flush().
 */
final class Cache
{
    const DEFAULT_TTL = 3600;

    /** Archivo que guarda la generacion vigente. No termina en .cache a proposito: flush() no lo borra. */
    const GENERATION_FILE = 'generacion';

    private static $_instance = null;

    private $_enabled = null;
    private $_ttl = null;
    private $_generation = null;

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (null === self::$_instance) {
            self::$_instance = new Cache();
        }
        return self::$_instance;
    }

    public function isEnabled()
    {
        if (null !== $this->_enabled) {
            return $this->_enabled;
        }

        $this->_enabled = false;

        if (!defined('CACHE_PATH')) {
            return $this->_enabled;
        }

        try {
            $configurado = Config_Config::getInstance()->getValue('cache/enabled');
        } catch (\Throwable $e) {
            $configurado = null;
        }

        // Si la instalacion no trae la clave en config.php, el cache queda
        // apagado: es preferible perder rendimiento que servir datos viejos
        // sin que nadie lo haya pedido.
        $this->_enabled = ($configurado == 1);

        return $this->_enabled;
    }

    public function getTtl()
    {
        if (null !== $this->_ttl) {
            return $this->_ttl;
        }

        try {
            $ttl = (int) Config_Config::getInstance()->getValue('cache/ttl');
        } catch (\Throwable $e) {
            $ttl = 0;
        }

        $this->_ttl = $ttl > 0 ? $ttl : self::DEFAULT_TTL;
        return $this->_ttl;
    }

    /**
     * Devuelve el valor cacheado, o null si no existe o ya vencio.
     */
    public function get($key)
    {
        if (!$this->isEnabled()) {
            return null;
        }

        $file = $this->_path($key);
        if (!file_exists($file)) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $payload = @unserialize($raw);
        if (!is_array($payload) || !isset($payload['expira'])) {
            return null;
        }

        if ($payload['expira'] < time()) {
            @unlink($file);
            return null;
        }

        return $payload['valor'];
    }

    public function set($key, $value, $ttl = null)
    {
        if (!$this->isEnabled()) {
            return false;
        }

        if (!$this->_ensureDir()) {
            return false;
        }

        $ttl = (null === $ttl) ? $this->getTtl() : (int) $ttl;
        $payload = serialize(array(
            'expira' => time() + $ttl,
            'valor'  => $value,
        ));

        // Escritura atomica: si dos peticiones escriben a la vez, ninguna deja
        // un archivo a medio escribir que la siguiente intente deserializar.
        $file = $this->_path($key);
        $tmp = $file . '.' . getmypid() . '.tmp';

        if (@file_put_contents($tmp, $payload, LOCK_EX) === false) {
            return false;
        }

        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }

        return true;
    }

    /**
     * Devuelve el valor cacheado y, si no esta, ejecuta $callback, guarda su
     * resultado y lo devuelve.
     */
    public function remember($key, $callback, $ttl = null)
    {
        $cached = $this->get($key);
        if (null !== $cached) {
            return $cached;
        }

        $value = call_user_func($callback);
        $this->set($key, $value, $ttl);

        return $value;
    }

    public function delete($key)
    {
        $file = $this->_path($key);
        if (file_exists($file)) {
            return @unlink($file);
        }
        return false;
    }

    /**
     * Vacia el cache. Se llama al guardar contenido desde el administrador.
     *
     * Primero cambia la generacion, despues borra los archivos. Lo que
     * invalida es lo primero: aunque un archivo no se pudiera borrar (permisos)
     * ya no se lee. Borrar es limpieza de disco.
     *
     * Los fallos se registran en el log en vez de callarse: un flush que no
     * puede escribir es un sitio que sirve datos viejos sin que nadie sepa por
     * que.
     */
    public function flush()
    {
        if (!defined('CACHE_PATH') || !is_dir(CACHE_PATH)) {
            return false;
        }

        $ok = $this->_writeGeneration(bin2hex(random_bytes(8)));
        if (!$ok) {
            Log::getInstance()->error('Cache: no se pudo escribir la generacion; el sitio puede seguir sirviendo datos viejos', [
                'archivo' => CACHE_PATH . self::GENERATION_FILE,
            ]);
        }

        $files = glob(CACHE_PATH . '*.cache');
        $fallidos = 0;
        foreach ($files ?: array() as $file) {
            if (!@unlink($file) && file_exists($file)) {
                $fallidos++;
            }
        }
        if ($fallidos > 0) {
            Log::getInstance()->warning('Cache: no se pudieron borrar algunos archivos (revisar permisos de cache/)', [
                'fallidos' => $fallidos,
            ]);
        }

        return $ok;
    }

    /**
     * Generacion vigente. Se lee una vez por peticion: lo que importa es
     * leerla antes de la primera consulta a la base (ver el comentario de la
     * clase).
     */
    private function _generation()
    {
        if (null === $this->_generation) {
            $raw = @file_get_contents(CACHE_PATH . self::GENERATION_FILE);
            $this->_generation = ($raw === false) ? '0' : trim($raw);
        }
        return $this->_generation;
    }

    private function _writeGeneration($generation)
    {
        if (!$this->_ensureDir()) {
            return false;
        }

        $file = CACHE_PATH . self::GENERATION_FILE;
        $tmp = $file . '.' . getmypid() . '.tmp';
        if (@file_put_contents($tmp, $generation, LOCK_EX) === false) {
            return false;
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            return false;
        }

        $this->_generation = $generation;
        return true;
    }

    private function _path($key)
    {
        return CACHE_PATH . sha1($this->_generation() . '|' . (string) $key) . '.cache';
    }

    private function _ensureDir()
    {
        if (is_dir(CACHE_PATH)) {
            return true;
        }
        return @mkdir(CACHE_PATH, 0775, true);
    }
}
