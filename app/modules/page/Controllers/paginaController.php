<?php

/**
 * Sirve cualquier pagina creada desde el administrador.
 *
 * No sabe cual: App le pasa la pagina ya resuelta desde la URL. El contenido y
 * los banners salen del mismo motor que usa el resto del sitio, tomando el
 * pagina_id como numero de seccion.
 */
class Page_paginaController extends Page_mainController
{
  protected $pagina;

  public function setPagina($pagina)
  {
    $this->pagina = $pagina;
  }

  public function indexAction()
  {
    $seccion = $this->pagina->pagina_id;

    $this->getLayout()->setTitle($this->pagina->pagina_titulo);
    if ($this->pagina->pagina_descripcion) {
      $this->getLayout()->setData("meta_description", $this->pagina->pagina_descripcion);
    }

    if ($this->pagina->pagina_banner_tipo == 1) {
      $this->_view->banner = $this->template->bannerPrincipal($seccion);
    } else if ($this->pagina->pagina_banner_tipo == 2) {
      $this->_view->banner = $this->template->bannerInternas($seccion);
    } else {
      $this->_view->banner = '';
    }

    $this->_view->contenido = $this->template->getContentseccion($seccion);
  }
}
