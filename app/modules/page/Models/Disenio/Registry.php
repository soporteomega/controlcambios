<?php

/**
 * Catalogo de disenios de contenido, para el administrador.
 *
 * El front NO usa esta clase: seccion.php incluye directamente
 * disenio{N}.php segun contenido_disenio, comprobando que el archivo exista.
 * Agregar un disenio nuevo al sitio es crear ese archivo y nada mas.
 *
 * Esta clase existe para el formulario del administrador, que necesita saber
 * cosas que el nombre del archivo no dice:
 *
 *   - como se llama el disenio y que resuelve, para las tarjetas de seleccion
 *   - que significa cada campo en ese disenio, para la ayuda contextual
 *
 * Lo segundo importa porque el mismo campo cambia de sentido segun el disenio:
 * en el 11 contenido_titulo es "el numero", y en el 10 contenido_vermas puede
 * ser el cargo del autor o la cantidad de estrellas. Antes eso solo estaba
 * escrito en un comentario dentro del template, donde el editor no lo ve.
 *
 * Para que un disenio nuevo aparezca en el administrador, agregarlo aca:
 *
 *   nombre      etiqueta corta que ve el editor
 *   descripcion que resuelve, en una linea
 *   thumb       'imagen' usa /skins/administracion/images/{thumb_src};
 *               'css' dibuja la miniatura en _thumb-disenio.php
 *   campos      que campo usa y con que sentido
 */
class Page_Model_Disenio_Registry
{
    private static $_disenios = null;

    private static function _definicion()
    {
        return array(

            1 => array(
                'nombre' => 'Texto con imagen a la derecha',
                'descripcion' => 'Descripcion a la izquierda, imagen chica a la derecha.',
                'thumb' => 'imagen',
                'thumb_src' => 'forma1.png',
                'campos' => array(
                    'contenido_titulo' => 'Titulo (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto principal',
                    'contenido_imagen' => 'Imagen lateral (opcional)',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_fondo_color' => 'Color de fondo de la caja',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            2 => array(
                'nombre' => 'Texto con imagen a la izquierda',
                'descripcion' => 'Igual que el 1 pero con la imagen del otro lado.',
                'thumb' => 'imagen',
                'thumb_src' => 'forma2.png',
                'campos' => array(
                    'contenido_titulo' => 'Titulo (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto principal',
                    'contenido_imagen' => 'Imagen lateral (opcional)',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_fondo_color' => 'Color de fondo de la caja',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            3 => array(
                'nombre' => 'Imagen arriba, texto abajo',
                'descripcion' => 'Tarjeta vertical clasica.',
                'thumb' => 'imagen',
                'thumb_src' => 'forma3.png',
                'campos' => array(
                    'contenido_titulo' => 'Titulo (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto principal',
                    'contenido_imagen' => 'Imagen superior',
                    'contenido_fondo_color' => 'Color de fondo de la caja',
                    'contenido_borde' => 'Activado: borde redondeado, la imagen se recorta al radio',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            4 => array(
                'nombre' => 'Tarjeta clicable completa',
                'descripcion' => 'Toda la tarjeta es un enlace: imagen, titulo y texto.',
                'thumb' => 'imagen',
                'thumb_src' => 'forma4.png',
                'campos' => array(
                    'contenido_titulo' => 'Titulo (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto principal',
                    'contenido_imagen' => 'Imagen superior',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_fondo_color' => 'Color de fondo de la caja',
                    'contenido_borde' => 'Activado: borde redondeado, la imagen se recorta al radio',
                    'contenido_enlace' => 'URL a la que apunta toda la tarjeta',
                    'contenido_vermas' => 'Texto del boton al pie',
                ),
            ),

            5 => array(
                'nombre' => 'Caja con imagen de fondo',
                'descripcion' => 'Imagen de fondo con un panel de texto encima.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_titulo' => 'Titulo (se muestra si "Mostrar Titulo" esta activo)',
                    'contenido_descripcion' => 'Texto principal',
                    'contenido_imagen' => 'Imagen superior (opcional)',
                    'contenido_fondo_imagen' => 'Imagen de fondo de la caja',
                    'contenido_fondo_color' => 'Color detras de la imagen',
                    'contenido_borde' => 'Activado: borde redondeado',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            6 => array(
                'nombre' => 'Boton que abre modal',
                'descripcion' => 'Caja con el titulo; al hacer clic abre el contenido en una ventana.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_titulo' => 'Texto del boton y titulo del modal (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Contenido del modal',
                    'contenido_imagen' => 'Imagen dentro del modal (opcional)',
                    'contenido_fondo_color' => 'Color de fondo de la caja',
                    'contenido_borde' => 'Activado: borde redondeado',
                    'contenido_enlace' => 'URL del boton dentro del modal',
                    'contenido_vermas' => 'Texto de ese boton',
                ),
            ),

            7 => array(
                'nombre' => 'Hero con Overlay',
                'descripcion' => 'Imagen a sangre completa con degradado y texto encima.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Imagen de fondo',
                    'contenido_fondo_color' => 'Color del velo sobre la imagen (por defecto negro translucido)',
                    'contenido_titulo' => 'Titulo principal (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Bajada, se recorta a 3 lineas',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            8 => array(
                'nombre' => 'Split Media',
                'descripcion' => 'Imagen y contenido lado a lado, en columnas.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Imagen del panel izquierdo',
                    'contenido_fondo_color' => 'Color de acento (linea y boton)',
                    'contenido_borde' => 'Activado: agrega borde y sombra a la tarjeta',
                    'contenido_titulo' => 'Titulo (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Texto del panel derecho',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_enlace' => 'URL del boton',
                    'contenido_vermas' => 'Texto del boton',
                ),
            ),

            9 => array(
                'nombre' => 'Card Blog / Noticia',
                'descripcion' => 'Imagen 16:9 con zoom, etiqueta de categoria y extracto.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Imagen principal, se recorta a 16:9',
                    'contenido_fondo_color' => 'Color de la etiqueta de categoria',
                    'contenido_borde' => 'Activado: sombra mas marcada',
                    'contenido_titulo' => 'Titulo, se recorta a 2 lineas (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Extracto, se recorta a 3 lineas',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_enlace' => 'URL de "Leer mas"',
                    'contenido_vermas' => 'Texto del boton. Si empieza con "#" se usa como etiqueta de categoria: "#Tecnologia"',
                ),
            ),

            10 => array(
                'nombre' => 'Testimonial / Quote',
                'descripcion' => 'Cita con estrellas, foto del autor y cargo.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_descripcion' => 'El texto de la cita',
                    'contenido_titulo' => 'Nombre del autor (requiere "Mostrar Titulo")',
                    'contenido_imagen' => 'Foto del autor, circular',
                    'contenido_fondo_color' => 'Color de acento y estrellas',
                    'contenido_borde' => 'Activado: variante oscura',
                    'contenido_vermas' => 'Cargo del autor. Si es un numero del 1 al 5 se muestran esas estrellas',
                ),
            ),

            11 => array(
                'nombre' => 'Numero / Estadistica',
                'descripcion' => 'Numero grande con contador animado y etiqueta.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_titulo' => 'El numero a mostrar. Admite prefijo y sufijo: "$ 500", "98 %", "15+" (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Etiqueta debajo del numero',
                    'contenido_imagen' => 'Icono, se tine del color de acento',
                    'contenido_fondo_color' => 'Color de acento del numero y el icono',
                    'contenido_borde' => 'Activado: fondo con degradado suave',
                    'contenido_enlace' => 'URL. Sin texto de boton, toda la tarjeta es clicable',
                    'contenido_vermas' => 'Texto del boton (opcional)',
                ),
            ),

            12 => array(
                'nombre' => 'Feature con Barra',
                'descripcion' => 'Barra de acento lateral, icono, titulo y texto.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Icono, se tine del color de acento',
                    'contenido_fondo_color' => 'Color de la barra y del icono',
                    'contenido_borde' => 'Activado: variante "paso numerado". Toma el numero del inicio del titulo: "1. Diagnostico"',
                    'contenido_titulo' => 'Titulo (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Detalle',
                    'contenido_archivo' => 'Archivo descargable (opcional)',
                    'contenido_enlace' => 'URL del enlace al pie',
                    'contenido_vermas' => 'Texto de ese enlace',
                ),
            ),

            13 => array(
                'nombre' => 'Hero dividido',
                'descripcion' => 'Cabecera de pagina: titulo grande y dos botones a la izquierda, imagen a la derecha.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_introduccion' => 'Texto chico en mayusculas arriba del titulo ("Empresa de tecnologia"). Se muestra como texto plano',
                    'contenido_titulo' => 'Titulo principal de la pagina, en 3 o 4 lineas (requiere "Mostrar Titulo"). Usar uno solo por pagina',
                    'contenido_descripcion' => 'Bajada de 2 o 3 lineas',
                    'contenido_imagen' => 'Imagen de la derecha, proporcion 536x370',
                    'contenido_imagen_responsive' => 'La misma imagen para movil (opcional)',
                    'contenido_enlace' => 'URL del boton principal. Para un segundo boton, las dos separadas por "|": /page/contacto | /page/servicios',
                    'contenido_vermas' => 'Texto del boton. Para dos botones, separados por "|": Hablemos de su proyecto | Ver servicios',
                ),
            ),

            14 => array(
                'nombre' => 'Tarjeta de servicio',
                'descripcion' => 'Icono, titulo y texto corto en una tarjeta con borde. Para ir de a cuatro.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Icono, PNG con fondo transparente. Se tine del color de marca',
                    'contenido_fondo_color' => 'Color del icono (opcional; por defecto el de marca)',
                    'contenido_titulo' => 'Titulo (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Descripcion de 2 o 3 lineas',
                    'contenido_enlace' => 'URL opcional: toda la tarjeta pasa a ser el enlace',
                ),
            ),

            15 => array(
                'nombre' => 'Paso numerado',
                'descripcion' => 'Numero, titulo y texto, sin caja. Para contar un proceso de a tres o cuatro pasos.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_titulo' => 'Titulo del paso (requiere "Mostrar Titulo")',
                    'contenido_descripcion' => 'Texto de 2 o 3 lineas',
                    'orden' => 'El numero (01, 02...) no se escribe: sale del orden de los contenidos',
                ),
            ),

            16 => array(
                'nombre' => 'Caso de cliente',
                'descripcion' => 'Logo, nombre del cliente y lista de lo que se le hizo. Para ir de a cuatro.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_imagen' => 'Logo del cliente. Se muestra sobre fondo blanco tambien en modo oscuro',
                    'contenido_titulo' => 'Nombre del cliente (requiere "Mostrar Titulo")',
                    'contenido_introduccion' => 'Nota corta bajo el nombre, opcional ("En alianza")',
                    'contenido_descripcion' => 'Lo que se le hizo. Usar una lista con viñetas',
                    'contenido_enlace' => 'URL opcional, por ejemplo el sitio del cliente: el nombre pasa a ser el enlace',
                ),
            ),

            17 => array(
                'nombre' => 'Formulario de contacto',
                'descripcion' => 'El formulario de contacto con los datos del sitio al lado. Uno solo por pagina, ancho completo.',
                'thumb' => 'css',
                'campos' => array(
                    'contenido_titulo' => 'Solo para reconocerlo en el listado: no se muestra. El titulo visible va en la seccion',
                    'informacion' => 'Telefono, WhatsApp, correo, direccion y el texto de la izquierda se cargan en "Informacion de la pagina"',
                ),
            ),
        );
    }

    /**
     * Todos los disenios, indexados por id.
     */
    public static function todos()
    {
        if (null === self::$_disenios) {
            self::$_disenios = self::_definicion();
        }
        return self::$_disenios;
    }

    /**
     * Se usa al guardar, para no aceptar un id de disenio inventado.
     */
    public static function existe($id)
    {
        $disenios = self::todos();
        return isset($disenios[(int) $id]);
    }
}
