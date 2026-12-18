<?php

/**
 * Pagina de Servicios: banner interno + bloques de contenido armables desde
 * el administrador, igual que una pagina creada en el panel.
 *
 * Usa la seccion 3: es el numero que hay que elegir en Contenidos y
 * Publicidad del administrador para cargarle banners o bloques a esta pagina.
 */
class Page_serviciosController extends Page_mainController
{
  const SECCION = 3;

  public function indexAction()
  {
    $this->getLayout()->setTitle('Servicios');
    $this->_view->banner = $this->template->bannerInternas(self::SECCION);
    $this->_view->contenido = $this->template->getContentseccion(self::SECCION);
  }
}