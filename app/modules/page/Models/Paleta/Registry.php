<?php

/**
 * Catalogo de colores del sitio publico.
 *
 * Esta clase es la unica fuente de verdad de la paleta: dice que colores
 * existen, como se llama la variable CSS de cada uno, cuales son sus valores
 * por defecto y como se le explica al editor. De aca salen las tres cosas:
 *
 *   - el formulario de /administracion/paleta (etiquetas, grupos, ayuda)
 *   - la validacion al guardar (una clave que no este aca se descarta)
 *   - el bloque :root que se inyecta en el <head> del sitio
 *
 * Agregar un color nuevo es agregar una entrada a _definicion() y usar su
 * variable en el CSS. No hay migracion: la tabla `paleta` es clave/valor y solo
 * guarda lo que el editor cambio (ver sql/paleta.sql).
 *
 * MODO CLARO Y MODO OSCURO
 * ------------------------
 * Cada color tiene DOS valores, uno por modo, y son la misma variable CSS: el
 * sitio emite un :root con el modo claro y un segundo bloque que lo pisa
 * cuando el visitante esta en oscuro (ver css()). Asi ninguna hoja de estilo
 * tiene que saber que existen los modos — sigue escribiendo
 * var(--color-fondo) y le llega el valor del modo activo.
 *
 * En la tabla los dos modos conviven porque la clave guardada lleva el modo
 * adelante (ver claveGuardada): 'acento' es el claro y 'oscuro.acento' el
 * oscuro. El claro se guarda sin prefijo a proposito, para que las filas que
 * ya existian antes de que el modo oscuro existiera sigan valiendo.
 *
 * Cada entrada:
 *
 *   grupo           con que otros colores se agrupa en el formulario
 *   etiqueta        como lo ve el editor
 *   ayuda           que repinta exactamente, en una linea
 *   var             la variable CSS que se emite en :root
 *   defecto         el color si no hay nada guardado, en modo claro
 *   defecto_oscuro  idem en modo oscuro
 *
 * Hay ademas colores DERIVADOS (ver _derivados()): el acento translucido para
 * los fondos suaves, la sombra del boton, el hover del enlace, la linea tenue
 * de los separadores. Esos no se editan y se calculan POR MODO, porque sobre un
 * fondo oscuro las mismas formulas no sirven: un enlace se aclara en vez de
 * oscurecerse, y un velo al 7% de negro deja de verse.
 */
class Page_Model_Paleta_Registry
{
    /**
     * Clave del cache donde se guarda la paleta ya resuelta.
     *
     * Lleva version porque lo guardado cambio de forma al aparecer el modo
     * oscuro (antes era clave => color, ahora modo => (clave => color)): con la
     * clave vieja, un sitio que se actualiza con el cache lleno leeria la forma
     * anterior y se quedaria con los colores de fabrica hasta el primer guardado.
     */
    const CACHE_KEY = 'paleta_colores_v2';

    const MODO_CLARO = 'claro';
    const MODO_OSCURO = 'oscuro';

    private static $_colores = null;

    private static function _definicion()
    {
        return array(

            // ---- Marca -------------------------------------------------
            'acento' => array(
                'grupo' => 'marca',
                'etiqueta' => 'Color principal',
                'ayuda' => 'El color de marca: botones, iconos, acentos de los disenios y enlaces activos del menu.',
                'var' => '--color-acento',
                'defecto' => '#3d6fe0',
                // No es el #4f80ee de la referencia de DESIGN.md: blanco sobre
                // ese azul da 3.7:1 y el texto de un boton necesita 4.5:1. Este
                // da 4.6:1 y a la vista es el mismo azul. Sobre un fondo oscuro
                // el azul saturado se hunde: el modo oscuro usa la version
                // clara del mismo tono.
                'defecto_oscuro' => '#7fa3f5',
            ),
            'acento_hover' => array(
                'grupo' => 'marca',
                'etiqueta' => 'Principal al pasar el mouse',
                'ayuda' => 'La otra version del principal, para botones y enlaces bajo el cursor.',
                'var' => '--color-acento-hover',
                'defecto' => '#2f62d9',
                'defecto_oscuro' => '#9ab6f7',
            ),
            'acento_contraste' => array(
                'grupo' => 'marca',
                'etiqueta' => 'Texto sobre el principal',
                'ayuda' => 'El color de las letras dentro de un boton lleno. Si el principal es claro, conviene oscuro.',
                'var' => '--color-acento-contraste',
                'defecto' => '#ffffff',
                // El acento del modo oscuro es claro, asi que las letras de
                // adentro del boton van al reves que en el modo claro.
                'defecto_oscuro' => '#0b0f19',
            ),

            // ---- Textos ------------------------------------------------
            'texto' => array(
                'grupo' => 'texto',
                'etiqueta' => 'Titulos',
                'ayuda' => 'Titulos de seccion y de cada caja de contenido.',
                'var' => '--color-texto',
                'defecto' => '#0b0f19',
                'defecto_oscuro' => '#f3f4f6',
            ),
            'texto_suave' => array(
                'grupo' => 'texto',
                'etiqueta' => 'Parrafos',
                'ayuda' => 'El cuerpo del texto: descripciones e introducciones.',
                'var' => '--color-texto-suave',
                'defecto' => '#6b7280',
                'defecto_oscuro' => '#9ca3af',
            ),
            'texto_tenue' => array(
                'grupo' => 'texto',
                'etiqueta' => 'Texto secundario',
                'ayuda' => 'Datos de menor peso: cargos, fechas, etiquetas y textos al pie de una tarjeta.',
                'var' => '--color-texto-tenue',
                // En claro es el mismo gris que los parrafos: cualquier gris
                // mas claro sobre el fondo del sitio baja de 4.5:1, y estos
                // textos se leen. Se distinguen por tamaño, no por color. En
                // oscuro si hay margen para que sea un escalon mas apagado.
                'defecto' => '#6b7280',
                'defecto_oscuro' => '#7d8592',
            ),
            'enlace' => array(
                'grupo' => 'texto',
                'etiqueta' => 'Enlaces',
                'ayuda' => 'Los enlaces dentro del contenido. Su color al pasar el mouse se calcula solo.',
                'var' => '--color-enlace',
                // Un escalon mas oscuro que el principal: tambien pinta el
                // texto chico sobre el fondo (el eyebrow del hero), donde el
                // principal queda en 4.4:1.
                'defecto' => '#2f62d9',
                'defecto_oscuro' => '#7fa3f5',
            ),

            // ---- Fondos ------------------------------------------------
            // El fondo del sitio es el lienzo gris sobre el que se apoyan las
            // cajas, que son las blancas. Por eso el "de cajas" es el mas claro
            // de los dos y no al reves. En modo oscuro la relacion se mantiene
            // (la caja sigue siendo la mas clara), solo baja todo de nivel.
            'fondo' => array(
                'grupo' => 'fondo',
                'etiqueta' => 'Fondo del sitio',
                'ayuda' => 'El fondo general de la pagina, detras de todo el contenido.',
                'var' => '--color-fondo',
                'defecto' => '#f9fafc',
                'defecto_oscuro' => '#0b0f19',
            ),
            'fondo_alterno' => array(
                'grupo' => 'fondo',
                'etiqueta' => 'Fondo de cajas',
                'ayuda' => 'El fondo de las tarjetas y bloques que se apoyan sobre el fondo general.',
                'var' => '--color-fondo-alterno',
                'defecto' => '#ffffff',
                'defecto_oscuro' => '#121826',
            ),
            'borde' => array(
                'grupo' => 'fondo',
                'etiqueta' => 'Bordes y separadores',
                'ayuda' => 'Las lineas de las tarjetas, los separadores y los bordes de los formularios.',
                'var' => '--color-borde',
                'defecto' => '#e5e7eb',
                'defecto_oscuro' => '#1f2937',
            ),

            // ---- Header ------------------------------------------------
            'header_fondo' => array(
                'grupo' => 'header',
                'etiqueta' => 'Fondo del header',
                'ayuda' => 'La barra fija de arriba, donde estan el menu y las redes.',
                'var' => '--header-fondo',
                'defecto' => '#f9fafc',
                'defecto_oscuro' => '#0b0f19',
            ),
            'header_texto' => array(
                'grupo' => 'header',
                'etiqueta' => 'Texto del header',
                'ayuda' => 'Los nombres del menu y los iconos de redes. Si el fondo del header es oscuro, poner claro.',
                'var' => '--header-texto',
                'defecto' => '#6b7280',
                'defecto_oscuro' => '#9ca3af',
            ),
            'header_activo' => array(
                'grupo' => 'header',
                'etiqueta' => 'Menu al pasar el mouse',
                'ayuda' => 'El color que toma una opcion del menu bajo el cursor o cuando esta abierta.',
                'var' => '--header-activo',
                // Es el color del TEXTO de la opcion activa. La pildora de
                // fondo no es de paleta: se deriva en el CSS con color-mix del
                // texto y el fondo del header, asi sigue sola a los dos.
                'defecto' => '#0b0f19',
                'defecto_oscuro' => '#f3f4f6',
            ),

            // ---- Footer ------------------------------------------------
            'footer_fondo' => array(
                'grupo' => 'footer',
                'etiqueta' => 'Fondo del footer',
                'ayuda' => 'La franja fija de abajo, con los datos de contacto y las redes.',
                'var' => '--footer-fondo',
                'defecto' => '#ffffff',
                'defecto_oscuro' => '#121826',
            ),
            'footer_texto' => array(
                'grupo' => 'footer',
                'etiqueta' => 'Texto del footer',
                'ayuda' => 'Los derechos reservados y los datos de contacto del pie.',
                'var' => '--footer-texto',
                'defecto' => '#6b7280',
                'defecto_oscuro' => '#9ca3af',
            ),
            'footer_enlace' => array(
                'grupo' => 'footer',
                'etiqueta' => 'Enlaces del footer',
                'ayuda' => 'Los enlaces del pie, incluidos telefono, WhatsApp y redes.',
                'var' => '--footer-enlace',
                'defecto' => '#2f62d9',
                'defecto_oscuro' => '#7fa3f5',
            ),
        );
    }

    /**
     * Los dos modos, en el orden en que se muestran en el formulario.
     *
     * `esquema` es el valor de la propiedad CSS color-scheme que se emite con
     * cada bloque: de ahi sacan su color las barras de scroll, los <select> y
     * el resto de los controles que dibuja el navegador. Sin eso, un sitio
     * oscuro queda con formularios blancos.
     */
    public static function modos()
    {
        return array(
            self::MODO_CLARO => array(
                'titulo' => 'Modo claro',
                'icono' => 'fas fa-sun',
                'ayuda' => 'Los colores con los que se ve el sitio por defecto.',
                'esquema' => 'light',
            ),
            self::MODO_OSCURO => array(
                'titulo' => 'Modo oscuro',
                'icono' => 'fas fa-moon',
                'ayuda' => 'Los colores para el visitante que prefiere pantalla oscura, o que aprieta el boton del header.',
                'esquema' => 'dark',
            ),
        );
    }

    public static function esModo($modo)
    {
        $modos = self::modos();
        return isset($modos[$modo]);
    }

    /**
     * Los grupos del formulario, en el orden en que se muestran.
     */
    public static function grupos()
    {
        return array(
            'marca' => array(
                'titulo' => 'Marca',
                'icono' => 'fas fa-palette',
                'ayuda' => 'El color con el que se identifica el sitio. Es el que mas se nota al cambiarlo.',
            ),
            'texto' => array(
                'titulo' => 'Textos',
                'icono' => 'fas fa-font',
                'ayuda' => 'Titulos, parrafos y enlaces del contenido.',
            ),
            'fondo' => array(
                'titulo' => 'Fondos y bordes',
                'icono' => 'fas fa-fill-drip',
                'ayuda' => 'El fondo de la pagina y el de las cajas que van encima.',
            ),
            'header' => array(
                'titulo' => 'Header',
                'icono' => 'fas fa-window-maximize',
                'ayuda' => 'La barra de arriba con el menu.',
            ),
            'footer' => array(
                'titulo' => 'Footer',
                'icono' => 'fas fa-window-minimize',
                'ayuda' => 'La franja de abajo con los datos de contacto.',
            ),
        );
    }

    /**
     * Todos los colores editables, indexados por clave.
     */
    public static function todos()
    {
        if (null === self::$_colores) {
            self::$_colores = self::_definicion();
        }
        return self::$_colores;
    }

    /**
     * Los colores editables agrupados, para armar el formulario.
     */
    public static function porGrupo()
    {
        $agrupados = array();
        foreach (self::grupos() as $clave => $grupo) {
            $agrupados[$clave] = array('grupo' => $grupo, 'colores' => array());
        }
        foreach (self::todos() as $clave => $color) {
            $agrupados[$color['grupo']]['colores'][$clave] = $color;
        }
        return $agrupados;
    }

    /**
     * Se usa al guardar, para no aceptar una clave inventada.
     */
    public static function existe($clave)
    {
        $colores = self::todos();
        return isset($colores[$clave]);
    }

    /**
     * El valor por defecto de un color en un modo.
     */
    public static function defecto($clave, $modo = self::MODO_CLARO)
    {
        $colores = self::todos();
        if (!isset($colores[$clave])) {
            return '';
        }
        if ($modo === self::MODO_OSCURO) {
            return $colores[$clave]['defecto_oscuro'];
        }
        return $colores[$clave]['defecto'];
    }

    /**
     * clave => color por defecto, para un modo.
     */
    public static function defectos($modo = self::MODO_CLARO)
    {
        $defectos = array();
        foreach (array_keys(self::todos()) as $clave) {
            $defectos[$clave] = self::defecto($clave, $modo);
        }
        return $defectos;
    }

    /**
     * modo => (clave => color por defecto). Es la forma que tienen los valores
     * en todo el resto del sistema: siempre los dos modos juntos.
     */
    public static function defectosPorModo()
    {
        $porModo = array();
        foreach (array_keys(self::modos()) as $modo) {
            $porModo[$modo] = self::defectos($modo);
        }
        return $porModo;
    }

    /**
     * Con que clave se guarda un color en la tabla `paleta`.
     *
     * El modo claro va sin prefijo para no invalidar lo que ya estaba guardado
     * de antes; el oscuro lleva 'oscuro.' adelante. El separador es un punto y
     * no un guion bajo justamente para que nunca choque con la clave de un
     * color nuevo (ninguna puede tener un punto).
     */
    public static function claveGuardada($clave, $modo)
    {
        return $modo === self::MODO_OSCURO ? self::MODO_OSCURO . '.' . $clave : $clave;
    }

    /**
     * La vuelta de claveGuardada: 'oscuro.acento' => array('acento', 'oscuro').
     * Devuelve null si la fila no corresponde a ningun color del registro (un
     * color que se saco del sitio y quedo en la tabla).
     */
    public static function desdeClaveGuardada($claveGuardada)
    {
        $modo = self::MODO_CLARO;
        $clave = (string) $claveGuardada;

        if (strpos($clave, self::MODO_OSCURO . '.') === 0) {
            $modo = self::MODO_OSCURO;
            $clave = substr($clave, strlen(self::MODO_OSCURO) + 1);
        }

        return self::existe($clave) ? array($clave, $modo) : null;
    }

    /**
     * Como se llama el campo de un color en el formulario del administrador.
     *
     * Aca el separador es un guion bajo y no un punto: PHP convierte los puntos
     * de los nombres de campo en guiones bajos al armar $_POST, asi que una
     * clave con punto nunca llegaria como se mando.
     */
    public static function campo($clave, $modo)
    {
        return $modo . '_' . $clave;
    }

    /**
     * Unico formato aceptado, tanto al guardar como al emitir el CSS.
     *
     * Solo hexadecimal: es lo que devuelve el colorpicker del administrador y
     * lo unico desde lo que se pueden calcular los derivados. Ademas deja la
     * inyeccion de CSS fuera de discusion, sin depender de que la vista se
     * acuerde de escapar.
     */
    public static function esValido($valor)
    {
        return (bool) preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', (string) $valor);
    }

    /**
     * El CSS que se inyecta en el <head> del sitio publico.
     *
     * Son tres bloques y el orden importa:
     *
     *   1. :root con el modo claro — el que vale si nadie dice nada.
     *   2. el modo oscuro dentro de prefers-color-scheme, para el visitante
     *      cuyo sistema esta en oscuro. Va limitado a :not([data-tema="claro"])
     *      para que quien haya elegido claro a mano no lo reciba igual.
     *   3. el modo oscuro otra vez, para [data-tema="oscuro"]: es la eleccion
     *      explicita, y siendo el ultimo con la misma especificidad que el
     *      bloque de arriba, gana sin necesidad de !important.
     *
     * El bloque 2 es tambien lo que hace que el modo oscuro funcione sin
     * JavaScript: el atributo data-tema lo pone un script, pero la preferencia
     * del sistema se respeta aunque ese script nunca corra.
     *
     * @param array $porModo modo => (clave => color), ya resueltos contra los defaults
     */
    public static function css(array $porModo)
    {
        $claro = isset($porModo[self::MODO_CLARO]) ? $porModo[self::MODO_CLARO] : array();
        $oscuro = isset($porModo[self::MODO_OSCURO]) ? $porModo[self::MODO_OSCURO] : array();

        $bloqueClaro = self::_bloque(':root', $claro, self::MODO_CLARO);
        $bloqueOscuro = self::_bloque(':root[data-tema="oscuro"]', $oscuro, self::MODO_OSCURO);
        $bloqueSistema = self::_bloque(':root:not([data-tema="claro"])', $oscuro, self::MODO_OSCURO, '  ');

        return $bloqueClaro . "\n"
            . "@media (prefers-color-scheme: dark) {\n" . $bloqueSistema . "\n}\n"
            . $bloqueOscuro;
    }

    /**
     * Un bloque de declaraciones. $sangria desplaza todo para cuando el bloque
     * va dentro de una @media.
     */
    private static function _bloque($selector, array $valores, $modo, $sangria = '')
    {
        $modos = self::modos();
        $declaraciones = array($sangria . '  color-scheme: ' . $modos[$modo]['esquema'] . ';');

        foreach (self::todos() as $clave => $color) {
            $declaraciones[] = $sangria . '  ' . $color['var'] . ': ' . self::_resuelto($valores, $clave, $modo) . ';';
        }

        foreach (self::_derivados($valores, $modo) as $var => $valor) {
            $declaraciones[] = $sangria . '  ' . $var . ': ' . $valor . ';';
        }

        return $sangria . $selector . " {\n" . implode("\n", $declaraciones) . "\n" . $sangria . '}';
    }

    /**
     * Colores que no elige el editor porque se deducen de otros.
     *
     * Las formulas cambian segun el modo: sobre un fondo oscuro un enlace se
     * aclara al pasar el mouse (oscurecerlo lo hunde), y los velos y sombras
     * necesitan mas opacidad para verse.
     */
    private static function _derivados(array $valores, $modo)
    {
        $esOscuro = ($modo === self::MODO_OSCURO);

        $acento = self::_resuelto($valores, 'acento', $modo);
        $enlace = self::_resuelto($valores, 'enlace', $modo);
        $texto = self::_resuelto($valores, 'texto', $modo);
        $fondoAlterno = self::_resuelto($valores, 'fondo_alterno', $modo);

        return array(
            // Fondos muy suaves teñidos con la marca: la insignia de un
            // disenio, el fondo de una fila resaltada.
            '--color-acento-light' => self::_rgba($acento, $esOscuro ? 0.18 : 0.10),
            // El halo del boton "ver mas" al pasar el mouse.
            '--color-acento-sombra' => self::_rgba($acento, $esOscuro ? 0.40 : 0.28),
            // Los bordes teñidos, mas visibles que --color-borde.
            '--color-acento-borde' => self::_rgba($acento, $esOscuro ? 0.45 : 0.35),
            '--color-enlace-hover' => $esOscuro
                ? self::_aclarar($enlace, 0.22)
                : self::_oscurecer($enlace, 0.18),
            // Las lineas de pelo que separan dos secciones o el autor de su
            // testimonio: antes eran rgba(0, 0, 0, .07), que sobre un fondo
            // oscuro no existe. Salen del color del texto, asi que siempre
            // contrastan con el fondo del modo.
            '--color-linea-tenue' => self::_rgba($texto, $esOscuro ? 0.16 : 0.08),
            // El panel translucido que el disenio 5 apoya sobre la foto.
            '--color-panel-velo' => self::_rgba($fondoAlterno, 0.92),
            // Las sombras de las tarjetas. En oscuro tienen que ser mas negras
            // para que se noten contra un fondo que ya es oscuro.
            '--color-sombra' => 'rgba(0, 0, 0, ' . ($esOscuro ? '0.55' : '0.12') . ')',
        );
    }

    /**
     * El valor de un color, cayendo al default del modo si lo guardado no sirve.
     */
    private static function _resuelto(array $valores, $clave, $modo)
    {
        $valor = isset($valores[$clave]) ? $valores[$clave] : '';
        return self::esValido($valor) ? $valor : self::defecto($clave, $modo);
    }

    /**
     * '#4f46e5' → array(79, 70, 229). El valor ya viene validado por esValido().
     */
    private static function _rgb($hex)
    {
        $hex = ltrim((string) $hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        return array(
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        );
    }

    private static function _rgba($hex, $alpha)
    {
        $rgb = self::_rgb($hex);
        return 'rgba(' . $rgb[0] . ', ' . $rgb[1] . ', ' . $rgb[2] . ', ' . $alpha . ')';
    }

    /**
     * Acerca el color al negro en $factor (0 a 1), para los estados :hover.
     */
    private static function _oscurecer($hex, $factor)
    {
        $rgb = self::_rgb($hex);
        foreach ($rgb as $i => $canal) {
            $rgb[$i] = max(0, (int) round($canal * (1 - $factor)));
        }
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }

    /**
     * Lo mismo pero hacia el blanco: es el :hover cuando el fondo es oscuro.
     */
    private static function _aclarar($hex, $factor)
    {
        $rgb = self::_rgb($hex);
        foreach ($rgb as $i => $canal) {
            $rgb[$i] = min(255, (int) round($canal + (255 - $canal) * $factor));
        }
        return sprintf('#%02x%02x%02x', $rgb[0], $rgb[1], $rgb[2]);
    }
}
