<?php

/**
 * Lo que necesita el formulario de contacto antes de pintarse.
 *
 * El formulario se dibuja en dos lugares: la pagina /page/contacto y el
 * diseño 17 de contenidos, que lo pone dentro de cualquier seccion (en un
 * sitio de una sola pagina, al final del home). Los dos tienen que dejar la
 * sesion igual que espera Page_contactoController::enviarAction(), y por eso
 * esto vive aca y no repetido en cada uno.
 */
class Page_Model_Contacto
{
	/**
	 * Prepara la sesion y devuelve el token CSRF del formulario.
	 *
	 * - Seccion propia de CSRF ('contacto'): la "general" que genera el
	 *   controlador abstracto no sirve para un formulario que el visitante
	 *   tarda minutos en llenar.
	 * - Momento en que se sirvio el formulario, para el filtro de tiempo
	 *   minimo de enviarAction().
	 *
	 * Lo llama la vista del diseño 17 y no un controlador porque el home no
	 * sabe si alguna de sus secciones trae el formulario: eso lo decide el
	 * editor en el administrador. El HTML de los contenidos no va al cache
	 * (solo el arbol de datos, ver Template::getContentseccion), asi que esto
	 * corre en cada carga y el token es siempre el de la sesion de quien mira.
	 */
	public static function prepararFormulario()
	{
		new Core_Model_Csrf('contacto');
		Session::getInstance()->set('contacto_form_time', time());

		$csrf = Session::getInstance()->get('csrf');
		return (is_array($csrf) && isset($csrf['contacto'])) ? $csrf['contacto'] : '';
	}
}
