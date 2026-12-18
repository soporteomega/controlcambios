<?php

/**
 * Catalogo de disenios de slider (contenido_tipo 8).
 *
 * Mismo patron que Page_Model_Disenio_Registry, pero para los sliders. Son
 * dos listas separadas a proposito: un slider nunca usa un disenio de
 * contenido ni al reves, y mezclarlas hacia que el formulario ofreciera
 * opciones que el template nunca iba a pintar.
 *
 * El valor se guarda en la MISMA columna que el disenio de contenido
 * (contenido_disenio); lo que cambia es el campo del formulario, que viaja
 * como contenido_disenio_slider. Los dos grupos de radios no pueden compartir
 * el name: el navegador admite un solo marcado por grupo y el ultimo checked
 * del documento le gana al anterior, asi que elegir el disenio del slider
 * quedaba a merced del orden del HTML.
 *
 * A diferencia del registro de contenido, aca el front SI usa la clase:
 * seccion.php le pide el template a template(). Un id que no exista cae en el
 * 1, que es como se venian pintando todos los sliders antes de que la opcion
 * existiera.
 *
 * Para sumar un disenio:
 *
 *   1. una entrada aca (nombre, descripcion, template, modo, campos)
 *   2. el archivo app/modules/page/Views/template/{template}
 *   3. su rama en iniciarSliders() de public/skins/page/js/disenios.js, si
 *      necesita opciones de Slick propias
 *   4. su miniatura en Views/contenido/_thumb-slider.php del administrador
 *
 * Claves de cada entrada:
 *
 *   nombre       etiqueta corta que ve el editor
 *   descripcion  que resuelve, en una linea
 *   template     archivo de Views/template/ que lo pinta
 *   modo         valor de data-dsn-slider: lo lee disenios.js para saber que
 *                opciones de Slick aplicar
 *   campos       que campo del item usa y con que sentido
 */
class Page_Model_Slider_Registry
{
    /**
     * Disenio con el que se pinta un slider que no tenga uno valido guardado.
     *
     * Es el de columnas, que es exactamente como se veian todos los sliders
     * cuando seccion.php incluia slider.php sin mirar contenido_disenio.
     */
    const DEFECTO = 1;

    private static $_sliders = null;

    private static function _definicion()
    {
        return array(

            1 => array(
                'nombre' => 'Columnas',
                'descripcion' => 'Varias imagenes a la vez en fila, avanzando de a una.',
                'template' => 'slider.php',
                'modo' => 'columnas',
                'campos' => array(
                    'contenido_imagen' => 'La imagen del item',
                    'contenido_titulo' => 'Texto alternativo de la imagen',
                    'contenido_enlace' => 'URL a la que lleva la imagen (opcional)',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),

            2 => array(
                'nombre' => 'Ancho completo',
                'descripcion' => 'Imagenes cuadradas de borde a borde de la pantalla, sin margenes.',
                'template' => 'sliderancho.php',
                'modo' => 'ancho',
                'campos' => array(
                    'contenido_imagen' => 'La imagen del item, se recorta a cuadrado',
                    'contenido_titulo' => 'Texto alternativo de la imagen',
                    'contenido_enlace' => 'URL a la que lleva la imagen (opcional)',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),

            3 => array(
                'nombre' => 'Una imagen a la vez',
                'descripcion' => 'Una sola imagen por vez, con transicion suave y puntos de navegacion.',
                'template' => 'sliderfade.php',
                'modo' => 'fade',
                'campos' => array(
                    'contenido_imagen' => 'La imagen del item, se muestra entera sin recortar',
                    'contenido_titulo' => 'Texto alternativo de la imagen',
                    'contenido_enlace' => 'URL a la que lleva la imagen (opcional)',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),

            4 => array(
                'nombre' => 'Imagen con miniaturas',
                'descripcion' => 'Imagen grande arriba y una tira de miniaturas abajo para saltar a cualquiera.',
                'template' => 'sliderminiaturas.php',
                'modo' => 'miniaturas',
                'campos' => array(
                    'contenido_imagen' => 'La imagen del item, se recorta a 16:9 en la grande',
                    'contenido_titulo' => 'Texto alternativo de la imagen',
                    'contenido_enlace' => 'URL a la que lleva la imagen (opcional)',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),

            5 => array(
                'nombre' => 'Marquesina continua',
                'descripcion' => 'Cinta que se desplaza sola y sin cortes. Pensada para logos o patrocinadores.',
                'template' => 'slidermarquesina.php',
                'modo' => 'marquesina',
                'campos' => array(
                    'contenido_imagen' => 'El logo, se ajusta a un alto comun sin deformarse',
                    'contenido_titulo' => 'Texto alternativo del logo',
                    'contenido_enlace' => 'URL a la que lleva el logo (opcional)',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),

            6 => array(
                'nombre' => 'Imagen con panel de texto',
                'descripcion' => 'Imagen a la izquierda y panel de color con texto a la derecha, con boton al pie.',
                'template' => 'sliderpanel.php',
                'modo' => 'panel',
                'campos' => array(
                    'contenido_imagen' => 'La imagen de la pieza',
                    'contenido_titulo' => 'Titulo del panel (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto del panel',
                    'contenido_fondo_color' => 'Color del panel de esta pieza. Vacio: usa el "Color Fondo" del Slider',
                    'contenido_enlace' => 'URL del boton. Sin enlace no se dibuja el boton',
                    'contenido_vermas' => 'Texto del boton (por defecto "Ver Mas")',
                    'contenido_enlace_abrir' => 'Abrir el enlace en una pestaña nueva',
                ),
            ),
        );
    }

    /**
     * Todos los disenios de slider, indexados por id.
     */
    public static function todos()
    {
        if (null === self::$_sliders) {
            self::$_sliders = self::_definicion();
        }
        return self::$_sliders;
    }

    /**
     * Se usa al guardar, para no aceptar un id de disenio inventado.
     */
    public static function existe($id)
    {
        $sliders = self::todos();
        return isset($sliders[(int) $id]);
    }

    /**
     * Id valido a partir de lo que haya guardado.
     *
     * Los sliders creados antes de que existiera el selector tienen en
     * contenido_disenio lo que hubiera quedado del grupo de radios de
     * contenido, que para un slider no significa nada. Cualquiera de esos
     * valores cae aca en el disenio por defecto.
     */
    public static function normalizar($id)
    {
        return self::existe($id) ? (int) $id : self::DEFECTO;
    }

    /**
     * Ruta absoluta del template que pinta el disenio.
     */
    public static function template($id)
    {
        $sliders = self::todos();
        $slider = $sliders[self::normalizar($id)];
        return APP_PATH . 'modules/page/Views/template/' . $slider['template'];
    }

    /**
     * Valor de data-dsn-slider, que es lo que lee disenios.js.
     */
    public static function modo($id)
    {
        $sliders = self::todos();
        $slider = $sliders[self::normalizar($id)];
        return $slider['modo'];
    }
}
