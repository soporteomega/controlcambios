<?php

class View
{
    // e(), eText(), raw(), js(), mediaFile(), cssColor(), safeUrl() y href().
    // Ver framework/Escaper.php.
    use Escaper;

    protected $_data;

    function __construct($data = array())
    {
        $this->_data = $data;
    }

    function __set($name, $value)
    {
        $this->_data[$name] = $value;
    }

    function __get($name)
    {
        return $this->_data[$name];
    }

    function __isset($name)
    {
        return isset($this->_data[$name]);
    }

    function __unset($name)
    {
        unset($this->_data[$name]);
    }

    public function getObjectVariable($object, $var)
    {
        if (isset($object) and isset($object->$var)) {
            return $object->$var;
        } else {
            return "";
        }
    }

    public function getArrayValue($array, $key)
    {
        if (is_array($array) && isset($array[$key])) {
            return $array[$key];
        }
        return "";
    }

    public function getRoutPHP($url, $parameter = '')
    {
        $rout = APP_PATH . $url;
        if (isset($rout) && file_exists($rout)) {
            ob_start();
            include($rout);
            $content = ob_get_clean();
            return $content;
        }
        return "";
    }

    public function render($filename)
    {
        if (is_readable($filename)) {
            ob_start();
            include $filename;
            return ob_get_clean();
        }
        return '';
    }

    public function id_youtube($url)
    {
        $patron = '%^ (?:https?://)? (?:www\.)? (?: youtu\.be/ | youtube\.com (?: /embed/ | /v/ | /watch\?v= ) ) ([\w-]{10,12}) $%x';
        $array = preg_match($patron, $url, $parte);
        if (false !== $array) {
            return $parte[1];
        }
        return false;
    }
}
