<?php

/**
 * Helpers de escape para plantillas.
 *
 * Esta es la defensa contra XSS del sistema, y vive en un trait porque hacen
 * falta en dos objetos distintos: dentro de una vista $this es un View, pero
 * dentro de un layout $this es un Layout, y el layout tambien imprime datos
 * (el <title>, el favicon, las meta). Sin esto, la mitad de las plantillas no
 * tendria como escapar nada.
 *
 * La regla es una sola: se escapa al imprimir, nunca al guardar. En la entrada
 * no se sabe en que contexto va a terminar el dato, y un mismo campo puede
 * salir en un <h2>, en un atributo alt y en un JSON. Cada contexto tiene aca
 * su propio metodo.
 */
trait Escaper
{
    /**
     * Escapa un valor para imprimirlo como texto HTML o dentro de un atributo
     * entrecomillado. Es el metodo por defecto: ante la duda, este.
     *
     * Escapa con doble codificacion (el comportamiento por defecto de PHP), que
     * es lo correcto para texto plano: un "&" guardado se imprime como "&amp;"
     * y el navegador muestra "&". Antes iba con $double_encode = false porque
     * el esquema era latin1 y el texto se guardaba con las tildes convertidas a
     * entidades ("&oacute;"); con esa bandera activada se veria literalmente
     * "&oacute;" en pantalla. Ahora la base es utf8mb4 y guarda "ó", asi que la
     * excepcion sobra —y de paso desaparece la unica concesion que hacia el
     * escaper: ya no hay que confiar en que un "&xxx;" almacenado sea una
     * entidad legitima.
     *
     * OJO: solo sirve dentro de atributos ENTRECOMILLADOS. Un atributo sin
     * comillas (class=<?= ... ?>) se rompe con un espacio, asi que en las
     * plantillas todos los atributos van entre comillas dobles.
     */
    public function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Convierte un campo con HTML del editor en texto plano escapado.
     *
     * Hace falta porque varios campos ricos terminan en sitios donde el HTML no
     * puede ir: el atributo alt de una imagen, un aria-label, la meta
     * description. Ahi "<p>Hola</p>" no se renderiza como parrafo, se ve
     * literal o rompe el atributo.
     *
     * El orden importa:
     *   1. strip_tags  quita las etiquetas del editor.
     *   2. decode      "&oacute;" vuelve a ser "ó", porque en un atributo o en
     *                  una meta el valor tiene que ser texto real.
     *   3. e()         vuelve a escapar lo minimo para no salirse del atributo.
     */
    public function eText($value)
    {
        $value = strip_tags((string) $value);
        $value = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
        return $this->e(trim($value));
    }

    /**
     * Imprime un valor SIN escapar, de forma explicita.
     *
     * Es para los campos que guardan HTML a proposito: lo que el administrador
     * escribe en CKEditor y se guarda con _getSanitizedParamHtml (titulos,
     * introducciones, descripciones), y para los parciales ya renderizados que
     * el layout inserta (header, footer, contenido).
     *
     * No hace nada mas que devolver el valor: existe para que en la plantilla
     * se distinga a simple vista entre "esto va sin escapar porque es HTML" y
     * "aca falto un e()". Si algun dia se agrega un sanitizador de HTML (tipo
     * HTMLPurifier), este es el unico punto que hay que tocar.
     *
     * Nunca debe usarse con datos que provengan de un visitante anonimo.
     */
    public function raw($value)
    {
        return (string) $value;
    }

    /** Etiquetas que puede producir el editor y se conservan. */
    protected static $_richTags = array(
        'p', 'br', 'hr', 'div', 'span',
        'strong', 'b', 'em', 'i', 'u', 's', 'strike', 'sub', 'sup', 'mark', 'small',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'ul', 'ol', 'li', 'dl', 'dt', 'dd',
        'blockquote', 'pre', 'code', 'q', 'cite',
        'a', 'img', 'figure', 'figcaption',
        'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th', 'caption', 'col', 'colgroup',
    );

    /** Atributos permitidos, por etiqueta. '*' aplica a todas. */
    protected static $_richAttrs = array(
        '*'   => array('class', 'style', 'title', 'dir', 'lang'),
        'a'   => array('href', 'target', 'rel', 'name'),
        'img' => array('src', 'alt', 'width', 'height', 'loading'),
        'td'  => array('colspan', 'rowspan', 'headers', 'scope'),
        'th'  => array('colspan', 'rowspan', 'headers', 'scope'),
        'col' => array('span'),
        'colgroup' => array('span'),
        'ol'  => array('start', 'type'),
    );

    /**
     * Limpia el HTML que escribe el administrador en el editor y lo devuelve
     * listo para imprimir.
     *
     * Estos campos (titulo, introduccion, descripcion) guardan HTML a proposito:
     * escaparlos con e() mostraria "<p>" en pantalla en vez de aplicar el
     * formato. Pero imprimirlos tal cual tampoco sirve, porque entonces un
     * "<script>" guardado en base de datos se ejecuta en el sitio publico. La
     * respuesta correcta para un campo rico no es escapar, es sanear: se
     * conserva el formato y se tira todo lo que pueda ejecutar codigo.
     *
     * Se filtra con DOM y no con expresiones regulares. Una regex sobre HTML
     * siempre se puede evadir (atributos partidos, comillas raras, etiquetas sin
     * cerrar); el parser, en cambio, ve el mismo arbol que vera el navegador, y
     * sobre ese arbol se aplican dos listas blancas: etiquetas permitidas y,
     * dentro de cada una, atributos permitidos. Lo que no esta en la lista no
     * pasa, sin importar como venga escrito.
     *
     * Las etiquetas no permitidas se desenvuelven (se pierde la etiqueta, se
     * conserva el texto) salvo script y style, que se eliminan con su contenido:
     * ese contenido es codigo, no texto para leer.
     *
     * Sigue siendo una lista blanca casera. Si algun dia entra HTML de fuentes
     * menos confiables que el propio administrador, conviene reemplazar el
     * cuerpo de este metodo por HTMLPurifier; el resto del sistema no se entera.
     */
    public function richText($value)
    {
        $value = (string) $value;

        if (trim($value) === '') {
            return '';
        }

        // Sin ext-dom no hay forma fiable de sanear. Se degrada a escapar: el
        // contenido se vera con las etiquetas a la vista, pero es preferible a
        // servir HTML sin revisar.
        if (!class_exists('DOMDocument')) {
            return $this->e($value);
        }

        $doc = new DOMDocument('1.0', 'UTF-8');

        // El meta con el charset es la unica forma fiable de que loadHTML no
        // interprete el UTF-8 como ISO-8859-1 y parta las tildes.
        $previo = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML(
            '<?xml encoding="UTF-8"><div id="rich-root">' . $value . '</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previo);

        if (!$ok) {
            return $this->e($value);
        }

        $root = $doc->getElementById('rich-root');
        if ($root === null) {
            $root = $doc->documentElement;
        }
        if ($root === null) {
            return $this->e($value);
        }

        $this->_richClean($root);

        $salida = '';
        foreach ($root->childNodes as $hijo) {
            $salida .= $doc->saveHTML($hijo);
        }

        return $salida;
    }

    /**
     * Recorre el arbol quitando lo que no esta en la lista blanca.
     *
     * Se itera sobre una copia de los hijos porque el recorrido modifica la
     * lista: removeChild() sobre un DOMNodeList en vivo se saltea nodos.
     */
    protected function _richClean(DOMNode $nodo)
    {
        $hijos = array();
        foreach ($nodo->childNodes as $hijo) {
            $hijos[] = $hijo;
        }

        foreach ($hijos as $hijo) {
            if ($hijo->nodeType === XML_TEXT_NODE) {
                continue;
            }

            // Comentarios, CDATA, instrucciones de proceso: fuera.
            if ($hijo->nodeType !== XML_ELEMENT_NODE) {
                $nodo->removeChild($hijo);
                continue;
            }

            $tag = strtolower($hijo->nodeName);

            if ($tag === 'script' || $tag === 'style') {
                $nodo->removeChild($hijo);
                continue;
            }

            if (!in_array($tag, self::$_richTags, true)) {
                // Se desenvuelve: los hijos suben al lugar que ocupaba la
                // etiqueta, para no perder el texto que hubiera dentro.
                $this->_richClean($hijo);
                while ($hijo->firstChild !== null) {
                    $nodo->insertBefore($hijo->firstChild, $hijo);
                }
                $nodo->removeChild($hijo);
                continue;
            }

            $this->_richCleanAttrs($hijo, $tag);
            $this->_richClean($hijo);
        }
    }

    protected function _richCleanAttrs(DOMElement $el, $tag)
    {
        $permitidos = self::$_richAttrs['*'];
        if (isset(self::$_richAttrs[$tag])) {
            $permitidos = array_merge($permitidos, self::$_richAttrs[$tag]);
        }

        $attrs = array();
        foreach ($el->attributes as $attr) {
            $attrs[] = $attr;
        }

        foreach ($attrs as $attr) {
            $nombre = strtolower($attr->nodeName);

            // Los manejadores de evento (onclick, onerror, onload...) son la via
            // de ejecucion mas comun y ninguno esta en la lista blanca, pero se
            // descartan aparte para dejarlo explicito.
            if (strpos($nombre, 'on') === 0 || !in_array($nombre, $permitidos, true)) {
                $el->removeAttribute($attr->nodeName);
                continue;
            }

            if ($nombre === 'href' || $nombre === 'src') {
                $url = $this->safeUrl($attr->nodeValue);
                if ($url === '') {
                    $el->removeAttribute($attr->nodeName);
                } else {
                    $el->setAttribute($attr->nodeName, $url);
                }
                continue;
            }

            if ($nombre === 'style' && !$this->_richStyleValida($attr->nodeValue)) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        // Un enlace a otro sitio que se abre en pestaña nueva sin rel se lleva
        // una referencia a window.opener. Se agrega siempre que haya target.
        if ($tag === 'a' && $el->getAttribute('target') !== '') {
            $el->setAttribute('rel', 'noopener noreferrer');
        }
    }

    /**
     * El atributo style se conserva porque el editor lo usa para alinear texto
     * y dimensionar tablas, pero no puede traer nada que cargue un recurso ni
     * que ejecute codigo.
     */
    protected function _richStyleValida($style)
    {
        $style = strtolower((string) $style);

        foreach (array('url(', 'expression', 'javascript', '@import', 'behavior', '\\') as $prohibido) {
            if (strpos($style, $prohibido) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Escapa un valor para incrustarlo dentro de un bloque <script>.
     *
     * json_encode con estos flags deja el resultado seguro para el parser de JS
     * y para el de HTML a la vez: sin JSON_HEX_TAG, un valor que contenga
     * "</script>" cerraria el bloque y lo que siguiera se interpretaria como
     * HTML.
     */
    public function js($value)
    {
        return json_encode(
            $value,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
        );
    }

    /**
     * Valida un nombre de archivo guardado (imagen o documento) para imprimirlo
     * en un src, en un href o dentro de un url() de CSS.
     *
     * e() no alcanza en el caso de CSS. Una imagen de fondo se imprime asi:
     *
     *     style="--dsn-bg-image:url('/images/<?= $fondo ?>')"
     *
     * y ahi hay dos parsers encadenados: el navegador primero decodifica las
     * entidades del atributo y despues le pasa el resultado al parser de CSS.
     * Un apostrofo escapado como "&#039;" vuelve a ser "'" en ese paso
     * intermedio, cierra la cadena de CSS y deja inyectar reglas. Por eso aca
     * se valida con lista blanca en vez de escapar.
     *
     * El patron es el que ya produce el uploader (Upload_Image::clearName deja
     * solo letras, numeros, punto, guion y guion bajo), asi que ningun archivo
     * legitimo se pierde. Los ".." se rechazan aparte para que un nombre
     * escrito a mano en base de datos no pueda salir del directorio publico.
     */
    public function mediaFile($value)
    {
        $value = trim((string) $value);

        if ($value === '' || strpos($value, '..') !== false) {
            return '';
        }

        if (!preg_match('/^[A-Za-z0-9._-]+$/', $value)) {
            return '';
        }

        return $value;
    }

    /**
     * Valida un color para interpolarlo dentro de una hoja de estilos.
     *
     * Los templates de disenio meten contenido_fondo_color directamente en un
     * bloque <style> o en una custom property. Ese campo pasa por
     * _getSanitizedParam(), que filtra HTML pero no CSS: un valor como
     *
     *     rojo; } body { display: none; } .x {
     *
     * cierra la regla e inyecta CSS arbitrario en la pagina. Solo lo escribe un
     * administrador, asi que el riesgo es acotado, pero no hay ninguna razon
     * para aceptar algo que no sea un color.
     *
     * Se admite hex (#abc, #aabbcc, #aabbccdd), las funciones rgb/rgba/hsl/hsla
     * y los nombres de color CSS (letras sueltas). Cualquier otra cosa devuelve
     * $porDefecto, que es lo que el template ya usaba cuando el campo venia
     * vacio.
     */
    public function cssColor($value, $porDefecto = '')
    {
        $value = trim(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'));

        if ($value === '') {
            return $porDefecto;
        }

        // #rgb  #rgba  #rrggbb  #rrggbbaa
        if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value)) {
            return $value;
        }

        // rgb() rgba() hsl() hsla() con numeros, %, comas, barras y espacios
        if (preg_match('/^(rgb|rgba|hsl|hsla)\(\s*[0-9a-z.,%\/\s+-]+\s*\)$/i', $value)) {
            return $value;
        }

        // nombres de color CSS: red, transparent, currentColor...
        if (preg_match('/^[a-z]{3,20}$/i', $value)) {
            return $value;
        }

        return $porDefecto;
    }

    /**
     * Valida una URL para usarla en un href/src.
     *
     * Bloquea los esquemas ejecutables (javascript:, data:, vbscript:) y deja
     * pasar rutas relativas, absolutas, http(s), mailto y tel. El valor sigue
     * teniendo que escaparse al imprimirlo: esto decide si la URL puede usarse,
     * no como se imprime. Para imprimir directamente, usar href().
     *
     * Devuelve cadena vacia si la URL no es aceptable, para que la plantilla
     * pueda decidir no pintar el enlace.
     */
    public function safeUrl($value)
    {
        $value = trim(html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8'));

        if ($value === '') {
            return '';
        }

        // Se quitan caracteres de control y espacios internos antes de mirar el
        // esquema: "java\tscript:" y "java\nscript:" los ejecutan varios
        // navegadores, pero no pasarian una comparacion ingenua.
        $normalizada = preg_replace('/[\x00-\x20]+/', '', $value);

        if (preg_match('/^(javascript|data|vbscript|file):/i', $normalizada)) {
            return '';
        }

        return $value;
    }

    /**
     * URL lista para imprimir dentro de un href/src: validada por safeUrl() y
     * escapada por e(). Devuelve cadena vacia si la URL no es usable, asi que
     * sigue sirviendo como condicion (if ($enlace)).
     *
     * Los dos pasos hacen falta y son distintos: safeUrl() decide si la URL
     * puede usarse (bloquea javascript:), e() impide que se salga del atributo.
     */
    public function href($value)
    {
        return $this->e($this->safeUrl($value));
    }

    /**
     * <source> con la version movil de una imagen, para poner adentro de un
     * <picture> antes del <img> de siempre.
     *
     * Devuelve cadena vacia si el contenido no tiene imagen responsive: en ese
     * caso el <picture> queda con un solo hijo y el navegador usa el <img>.
     *
     * El corte es el breakpoint mediano del proyecto (768px, ver tokens.css).
     */
    public function fuenteMovil($value)
    {
        $archivo = $this->mediaFile($value);

        if ($archivo === '') {
            return '';
        }

        return '<source media="(max-width: 767.98px)" srcset="/images/' . $archivo . '">';
    }
}
