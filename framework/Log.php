<?php

/**
 * Log de archivo con rotacion por tamaño.
 *
 * El framework no registraba nada en disco: los `catch (\Throwable $e)` de
 * App.php y Cache.php se limitaban a no tumbar la peticion, y el error se
 * perdia. Esta clase les da un sitio donde dejar rastro sin arriesgar el
 * disco del servidor.
 *
 * La proteccion contra un archivo gigante tiene tres capas independientes:
 *   1. Cada linea se trunca a MAX_LINE_LENGTH, asi un solo mensaje enorme
 *      (p.ej. un contexto con un array grande) no puede saltarse el chequeo
 *      de tamaño escribiendo de una sola vez mas de lo permitido.
 *   2. Antes de escribir se compara el tamaño del archivo activo contra
 *      MAX_FILE_SIZE; si lo supera, rota a app.log.1, app.log.2, etc.
 *   3. Solo se conservan MAX_FILES rotados: el mas viejo se borra. El
 *      tamaño total en disco queda acotado en
 *      MAX_FILE_SIZE * (MAX_FILES + 1) sin importar cuanto trafico reciba
 *      el sitio.
 */
final class Log
{
    const FILE_NAME = 'app.log';
    const MAX_FILE_SIZE = 5242880; // 5 MB
    const MAX_FILES = 5;           // app.log.1 .. app.log.5 => ~30 MB en total
    const MAX_LINE_LENGTH = 8000;

    private static $_instance = null;

    private function __construct()
    {
    }

    public static function getInstance()
    {
        if (null === self::$_instance) {
            self::$_instance = new Log();
        }
        return self::$_instance;
    }

    public function error($mensaje, array $contexto = [])
    {
        return $this->write('error', $mensaje, $contexto);
    }

    public function warning($mensaje, array $contexto = [])
    {
        return $this->write('warning', $mensaje, $contexto);
    }

    public function info($mensaje, array $contexto = [])
    {
        return $this->write('info', $mensaje, $contexto);
    }

    /**
     * Atajo para el caso mas comun: registrar una excepcion capturada.
     */
    public function exception(\Throwable $e, array $contexto = [])
    {
        $mensaje = sprintf(
            '%s: %s en %s:%d',
            get_class($e),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        );
        return $this->write('error', $mensaje, $contexto);
    }

    /**
     * Registra una linea. Nunca lanza: un fallo al loguear no debe tumbar la
     * peticion que lo disparo (mismo criterio que Cache).
     */
    public function write($level, $mensaje, array $contexto = [])
    {
        if (!defined('LOGS_PATH')) {
            return false;
        }

        if (!$this->_ensureDir()) {
            return false;
        }

        $file = LOGS_PATH . self::FILE_NAME;

        try {
            $this->_rotateIfNeeded($file);
            $linea = $this->_formatLine($level, $mensaje, $contexto);
            return @file_put_contents($file, $linea, FILE_APPEND | LOCK_EX) !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function _formatLine($level, $mensaje, array $contexto)
    {
        $fecha = date('Y-m-d H:i:s');
        $contextoTexto = '';
        if (!empty($contexto)) {
            $contextoTexto = ' ' . @json_encode($contexto, JSON_UNESCAPED_UNICODE);
        }

        $linea = sprintf('[%s] %s: %s%s', $fecha, strtoupper($level), $mensaje, $contextoTexto);

        if (strlen($linea) > self::MAX_LINE_LENGTH) {
            $linea = substr($linea, 0, self::MAX_LINE_LENGTH) . '... [truncado]';
        }

        return $linea . PHP_EOL;
    }

    /**
     * Desplaza app.log -> app.log.1 -> app.log.2 ... y borra el que se cae
     * de la ventana de MAX_FILES. Se llama antes de escribir, no despues,
     * para que el archivo activo nunca supere MAX_FILE_SIZE de forma
     * duradera.
     */
    private function _rotateIfNeeded($file)
    {
        if (!file_exists($file) || filesize($file) < self::MAX_FILE_SIZE) {
            return;
        }

        $oldest = $file . '.' . self::MAX_FILES;
        if (file_exists($oldest)) {
            @unlink($oldest);
        }

        for ($i = self::MAX_FILES - 1; $i >= 1; $i--) {
            $from = $file . '.' . $i;
            $to = $file . '.' . ($i + 1);
            if (file_exists($from)) {
                @rename($from, $to);
            }
        }

        @rename($file, $file . '.1');
    }

    private function _ensureDir()
    {
        if (is_dir(LOGS_PATH)) {
            return true;
        }
        return @mkdir(LOGS_PATH, 0775, true);
    }
}
