<?php

/**
* 
*/
class Http_Requests
{
	protected $_params;
	protected $_isPost = false;

	function __construct($get, $post)
    {
        if (count($post) > 0) {
            $this->_isPost = true;
        }
        $this->_params = array_merge($get, $post);
    }

    public function _getParam($name, $default = null)
    {
        if (isset($this->_params[$name])) {
            return $this->_params[$name];
        }
        return $default;
    }

    public function isPost()
    {
        return $this->_isPost;
    }
}