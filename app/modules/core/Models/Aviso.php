<?php

/**
 * Error que se le puede mostrar tal cual al usuario: una regla del negocio que
 * no se cumple. Cualquier otra excepcion es una falla y su detalle va al log.
 */
class Core_Model_Aviso extends Exception
{
	/** @var array campo => mensaje */
	public $campos = array();

	public function __construct($mensaje, array $campos = array())
	{
		parent::__construct($mensaje);
		$this->campos = $campos;
	}
}
