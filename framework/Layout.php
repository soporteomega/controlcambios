<?php

class Layout
{
    // El layout tambien imprime datos (el <title>, el favicon, las meta), asi
    // que necesita los mismos helpers de escape que la vista. Ver
    // framework/Escaper.php.
    use Escaper;

    protected $_view;
    protected $_layoutFilename;
    protected $_content = '';
    protected $_titlepage = DEFAULT_TITLE;
    protected $_data = array();

    function __construct($layoutName)
    {
        $layoutName = str_replace('_', '/', $layoutName);
        $this->_layoutFilename = LAYOUTS_PATH . $layoutName . '.php';
    }

    public function setView($view)
    {
        $this->_view = $view;
    }
    public function setTitle($title)
    {
        $this->_titlepage = $title;
    }

    public function getTitle()
    {
        return $this->_titlepage;
    }

    public function setData($name, $data)
    {
        $this->_data[$name] = $data;
    }

    public function render($viewFilename)
    {
        $this->_content = $this->_view->render($viewFilename);
        if (is_readable($this->_layoutFilename)) {
            ob_start();
            include $this->_layoutFilename;
            return ob_get_clean();
        }
        return $this->_content;
    }
}