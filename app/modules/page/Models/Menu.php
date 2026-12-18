<?php

/**
 * El menu del header, venga de donde venga.
 *
 * Hay dos fuentes de opciones y el sitio puede usar una, la otra o las dos
 * (constante MENU_MODO, en app/bootstrap.php):
 *
 *   paginas  las filas de `paginas` marcadas para el menu, cada una con su
 *            URL propia (/page/about). Es lo historico.
 *   anclas   los contenedores de nivel raiz marcados en el administrador de
 *            contenidos, como ancla al lugar donde ya se pintan
 *            (/#nosotros). Un sitio de una sola pagina.
 *
 * Las dos salen normalizadas a la misma forma —url, pagina_titulo, hijos— asi
 * el header y el pie las dibujan con un solo foreach y no saben de donde vino
 * cada una. Lo unico que las distingue es `ancla`, que el header usa para dos
 * cosas: no dejar que htmx intercepte el clic (reemplazaria el <main> y se
 * llevaria la pagina al tope, asi que el salto no llegaria a ningun lado) y no
 * comparar ese enlace contra location.pathname.
 */
class Page_Model_Menu
{
	/**
	 * El ancla de un contenedor: lo que va despues del # y lo que se emite como
	 * id del <section>.
	 *
	 * La escribe el editor (contenido_ancla) para que el enlace se lea
	 * —/#nosotros— en vez de /#seccion-999051. Vacia se cae a "seccion-<id>",
	 * que es lo que el sitio emitia antes de que el campo existiera: por eso un
	 * contenido ya publicado no cambia de direccion al aparecer la columna.
	 *
	 * Vive aca y no en la vista porque la usan los dos extremos del enlace —el
	 * href que arma el menu y el id que pinta seccion.php— y tienen que dar
	 * exactamente lo mismo o el enlace no lleva a ningun lado.
	 */
	public static function ancla($contenedor)
	{
		$ancla = isset($contenedor->contenido_ancla) ? trim((string) $contenedor->contenido_ancla) : '';
		if ($ancla !== '') {
			return $ancla;
		}
		return 'seccion-' . (int) $contenedor->contenido_id;
	}

	/**
	 * Modo efectivo. Un valor desconocido —o la constante sin definir, en una
	 * instalacion que no actualizo su bootstrap.php— se lee como 'paginas', que
	 * es como se comportaba el sitio antes de que esto existiera.
	 */
	public static function modo()
	{
		$modo = defined('MENU_MODO') ? MENU_MODO : 'paginas';
		return in_array($modo, array('paginas', 'anclas', 'mixto'), true) ? $modo : 'paginas';
	}

	/**
	 * Opciones del menu, ya en el orden en que se dibujan.
	 *
	 * El orden no es "primero unas y despues las otras" sino el de la
	 * estructura del sitio: **cada pagina y, detras, sus propias secciones**.
	 * Un ancla vive DENTRO de una pagina, asi que en modo mixto el home va
	 * primero y sus secciones cuelgan de el:
	 *
	 *     Home  ·  Nosotros  ·  Servicios  ·  Blog
	 *     └── pagina ──┴── anclas del home ──┴── pagina
	 *
	 * Poner todas las anclas adelante dejaba el home ultimo, detras de sus
	 * propias secciones.
	 *
	 * Cacheado entero: son dos consultas mas las de `paginas` y el resultado
	 * solo cambia cuando alguien guarda en el administrador, que vacia el cache
	 * completo (Administracion_mainController::_invalidarCacheSiEscribe).
	 */
	public static function opciones()
	{
		return Cache::getInstance()->remember('menu_navegacion_' . self::modo(), function () {
			$modo = self::modo();
			$paginaModel = new Page_Model_DbTable_Pagina();

			$porSeccion = ($modo === 'anclas' || $modo === 'mixto') ? self::anclas() : array();
			$paginas = ($modo === 'paginas' || $modo === 'mixto') ? $paginaModel->menu() : array();

			$opciones = array();
			foreach ($paginas as $pagina) {
				$pagina->ancla = false;
				$opciones[] = $pagina;

				$id = (int) $pagina->pagina_id;
				if (isset($porSeccion[$id])) {
					$opciones = array_merge($opciones, $porSeccion[$id]);
					unset($porSeccion[$id]);
				}
			}

			// Anclas de paginas que no estan en el menu —las programadas a mano
			// de SECCIONES_FIJAS no tienen fila, asi que caen siempre aca— o de
			// cualquier pagina en modo 'anclas', donde no hay ninguna pagina.
			// Van al final, agrupadas por seccion.
			foreach ($porSeccion as $grupo) {
				$opciones = array_merge($opciones, $grupo);
			}

			return $opciones;
		});
	}

	/**
	 * Secciones marcadas para el menu, de cualquier pagina.
	 *
	 * Se ordenan por seccion y despues por `orden`: dentro de una pagina salen
	 * en el mismo orden en que se leen al bajar, que es lo unico que un menu de
	 * anclas puede significar.
	 *
	 * Vuelven agrupadas por seccion —seccion_id => array de opciones— porque
	 * opciones() las intercala detras de su pagina.
	 */
	protected static function anclas()
	{
		$contenidoModel = new Page_Model_DbTable_Contenido();
		$filas = $contenidoModel->getList(
			"contenido_menu = 1 AND contenido_padre = 0 AND contenido_estado = '1'",
			"contenido_seccion ASC, orden ASC"
		);

		$urls = Page_Model_DbTable_Pagina::urlPorSeccion();
		$opciones = array();

		foreach ($filas as $fila) {
			$seccion = (int) $fila->contenido_seccion;
			// Una seccion sin URL conocida es una pagina programada a mano que
			// nadie sumo a SECCIONES_FIJAS: se saltea en vez de emitir un ancla
			// que no lleva a ningun lado.
			if (!isset($urls[$seccion])) {
				continue;
			}

			$base = $urls[$seccion];
			$opcion = new stdClass();
			// La barra de $base adelante es lo que hace que el enlace funcione
			// tambien desde otra pantalla: "#nosotros" a secas busca el ancla en
			// la pagina en la que ya se esta.
			$opcion->url = $base . '#' . self::ancla($fila);
			$opcion->pagina_titulo = self::titulo($fila);
			$opcion->hijos = array();
			$opcion->ancla = true;

			if (!isset($opciones[$seccion])) {
				$opciones[$seccion] = array();
			}
			$opciones[$seccion][] = $opcion;
		}

		return $opciones;
	}

	/**
	 * Texto de la opcion.
	 *
	 * El campo corto es lo que se pidio cargar; si esta vacio se cae al titulo
	 * del contenedor, en texto plano, porque ese titulo lo escribe un editor
	 * enriquecido y en el menu no puede entrar como HTML.
	 */
	protected static function titulo($fila)
	{
		$corto = trim((string) $fila->contenido_menu_titulo);
		if ($corto !== '') {
			return $corto;
		}
		return trim(html_entity_decode(strip_tags((string) $fila->contenido_titulo), ENT_QUOTES, 'UTF-8'));
	}
}
