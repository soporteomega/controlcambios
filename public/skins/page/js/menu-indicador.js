/* ==========================================================================
   INDICADOR DEL MENU + MARCADO DE LA OPCION ACTIVA
   ==========================================================================

   El menu del header (header.php) trae un <span data-nav-indicador> dentro
   del <ul data-nav-menu>. Este script lo lleva a la opcion activa y mantiene
   la clase "active" al dia.

   Hay DOS fuentes de "activo" y las dos conviven:

     - la URL, para las opciones que apuntan a una pagina (/page/about);
     - el scroll, para las que apuntan a una seccion de la pagina en la que ya
       se esta (/#nosotros, ver Page_Model_Menu y MENU_MODO en bootstrap.php),
       porque al bajar por un one-page el pathname no cambia.

   Por que hace falta en JS y no alcanza con PHP: con la navegacion sin
   recarga (navegacion.js) htmx solo reemplaza <main> — el header nunca se
   vuelve a pedir al servidor, asi que la clase "active" que header.php
   calculo en el primer render se queda vieja apenas el visitante cambia de
   pagina. Este script la recalcula contra location.pathname despues de cada
   navegacion htmx, y tambien sin htmx (recarga normal) deja todo listo en el
   primer pintado.

   TODO lo que sigue salio de un sintoma medido en un navegador real. Si algo
   parece de mas, esta el numero al lado: volver a medirlo antes de sacarlo.

   ========================================================================== */

(function () {
  "use strict";

  function normalizar(ruta) {
    if (!ruta) {
      return "/";
    }
    ruta = ruta.replace(/\/+$/, "");
    return ruta === "" ? "/" : ruta;
  }

  function iniciar() {
    const menu = document.querySelector("[data-nav-menu]");
    const indicador = document.querySelector("[data-nav-indicador]");
    if (!menu || !indicador) {
      return;
    }

    const enlaces = Array.prototype.slice.call(menu.querySelectorAll(".nav-link"));

    function activoActual() {
      return menu.querySelector(".nav-link.active") || null;
    }

    /* ------------------------------------------------------------------
       EL INDICADOR CAMBIA DE LUGAR CON UN FUNDIDO, NO DESLIZANDOSE

       Se apaga donde esta y aparece en la opcion nueva. Nunca recorre el
       camino entre las dos.

       Antes se deslizaba, y con eso pasaba por encima de cada opcion del
       medio: un clic en la ultima del menu se veia como si el indicador
       fuera eligiendo Nosotros, despues Numeros y despues la que se habia
       pedido. En un menu de anclas eso es exactamente lo que NO paso,
       porque el salto es directo.

       El indicador tampoco sigue al mouse (ver mas abajo): marca una sola
       cosa, donde estas.
       ------------------------------------------------------------------ */

    // En que opcion esta parado. Sirve para no rehacer el fundido cuando la
    // activa no cambio: sincronizar() se llama en cada cuadro de scroll.
    let posicionActual = null;
    let temporizadorFundido = null;

    /*
      Cuanto tarda en irse, leido de la transicion de opacidad del CSS
      (.nav-menu-indicador en page/css/global.css) para no repetir el numero
      en dos lugares. Con prefers-reduced-motion el CSS la deja en 0s y el
      cambio pasa a ser instantaneo, que es lo que corresponde.
    */
    function duracionFundido() {
      const declarada = getComputedStyle(indicador).transitionDuration.split(",")[0].trim();
      const ms = parseFloat(declarada) * (declarada.indexOf("ms") >= 0 ? 1 : 1000);
      return isNaN(ms) ? 0 : ms;
    }

    function aparecerEn(enlace) {
      // Se reubica con la transicion apagada: lo que se funde es la opacidad,
      // no el recorrido.
      indicador.classList.add("sin-transicion");
      indicador.style.width = enlace.offsetWidth + "px";
      indicador.style.height = enlace.offsetHeight + "px";
      indicador.style.transform = "translate(" + enlace.offsetLeft + "px, " + enlace.offsetTop + "px)";
      // Forzar el reflow antes de devolverle la transicion: si no, la opacidad
      // salta a 1 en el mismo fotograma en vez de fundirse.
      void indicador.offsetWidth;
      indicador.classList.remove("sin-transicion");
      indicador.classList.add("visible");
    }

    function mover(enlace, conTransicion) {
      window.clearTimeout(temporizadorFundido);

      if (!enlace) {
        indicador.classList.remove("visible");
        posicionActual = null;
        return;
      }

      if (conTransicion && enlace === posicionActual) {
        return;
      }

      const duracion = duracionFundido();
      posicionActual = enlace;

      /*
        Sin fundido en tres casos:

        - conTransicion === false: al cargar, al cambiar el ancho de la ventana
          y al abrir el menu en movil. Ahi no hay un cambio que anunciar, solo
          hay que volver a medir.
        - el indicador ya esta apagado: no hay de donde irse.
        - duracion 0: prefers-reduced-motion. Sin esto se esperaria un
          temporizador de 0ms, o sea un cuadro en blanco.
      */
      if (!conTransicion || !indicador.classList.contains("visible") || duracion === 0) {
        aparecerEn(enlace);
        return;
      }

      indicador.classList.remove("visible");
      temporizadorFundido = window.setTimeout(function () {
        aparecerEn(enlace);
      }, duracion);
    }

    /* ------------------------------------------------------------------
       Un ancla es cualquier opcion que apunte a un lugar DENTRO de una
       pagina ("/#nosotros"). Se reconoce por el "#" y no por un atributo:
       asi entra tambien cualquier ancla que header.php escriba fija, fuera
       del menu que arma Page_Model_Menu.
       ------------------------------------------------------------------ */
    function esAncla(href) {
      return href !== "#" && href.indexOf("#") >= 0;
    }

    /* ------------------------------------------------------------------
       Estado activo segun la URL actual. header.php ya lo calculo para el
       primer render; esto es lo que lo mantiene al dia tras cada
       navegacion sin recarga.
       ------------------------------------------------------------------ */
    function actualizarActivos() {
      const actual = normalizar(window.location.pathname);

      enlaces.forEach(function (enlace) {
        const href = enlace.getAttribute("href") || "";
        if (href === "#" || href.indexOf("/") !== 0) {
          // El toggle del desplegable ("#") y cualquier link externo no
          // participan de esta comparacion.
          return;
        }
        if (esAncla(href)) {
          // Un ancla apunta a un lugar dentro de una pagina, no a una pagina:
          // "/#nosotros" nunca va a coincidir con location.pathname y
          // compararlo solo serviria para apagar lo que marco el scroll-spy.
          return;
        }
        const esActivo = normalizar(href) === actual;
        enlace.classList.toggle("active", esActivo);
        if (esActivo) {
          enlace.setAttribute("aria-current", "page");
        } else {
          enlace.removeAttribute("aria-current");
        }
      });

      // El toggle del desplegable no tiene href propio: se marca activo si
      // alguno de sus hijos lo esta.
      Array.prototype.forEach.call(menu.querySelectorAll(".nav-item.dropdown"), function (item) {
        const toggle = item.querySelector(".dropdown-toggle");
        const hijoActivo = item.querySelector(".dropdown-item.active");
        if (!toggle) {
          return;
        }
        toggle.classList.toggle("active", !!hijoActivo);
        if (hijoActivo) {
          toggle.setAttribute("aria-current", "page");
        } else {
          toggle.removeAttribute("aria-current");
        }
      });

      Array.prototype.forEach.call(menu.querySelectorAll(".dropdown-item"), function (item) {
        const href = item.getAttribute("href") || "";
        const esActivo = href.indexOf("/") === 0 && normalizar(href) === actual;
        item.classList.toggle("active", esActivo);
      });
    }

    /* ------------------------------------------------------------------
       SCROLL-SPY DE LAS ANCLAS

       Con MENU_MODO en 'anclas' o 'mixto' el header trae opciones que
       apuntan a una seccion de la pagina ("/#nosotros", ver
       Page_Model_Menu). Esas no se pueden marcar comparando la URL: el
       pathname no cambia al bajar. Lo que las marca es cual seccion se
       esta leyendo.

       LA LINEA DE LECTURA
       La seccion activa es la que cruza una linea horizontal, y esa linea
       tiene que estar EXACTAMENTE donde queda el borde superior de una
       seccion cuando se salta a ella: en scroll-padding-top del <html>
       (page/css/global.css). Se lee del CSS en vez de repetirla aca, asi
       las dos no pueden desacomodarse.

       No sirven los margenes de un IntersectionObserver puestos en el
       30%-40% del alto de la ventana, que es lo que se hace por defecto:
       de ahi sale el sintoma "hago clic en una y me marca la siguiente".
       Al saltar a una seccion esta queda pegada a la linea, arriba de
       todo, y la franja del 30-40% cae entera por debajo de ella; una
       seccion mas baja que el 40% de la ventana NUNCA puede ser la marcada
       estando parado en ella.

       ABAJO DE TODO
       Al final del documento ya no queda scroll para que la ultima
       seccion llegue a la linea. Si es corta y el pie es alto, no se
       marcaria nunca: por eso el ultimo tramo es un caso aparte.

       MIENTRAS DURA UN SALTO NO SE ESPIA
       Al hacer clic en una opcion el navegador recorre la pagina
       (scroll-behavior: smooth), y sin esto el indicador va saltando por
       cada opcion intermedia — "Home → Nosotros → Numeros → Testimonios"
       para un solo clic. Se fija la opcion elegida y no se vuelve a mirar
       el scroll hasta que el recorrido termina.

       Se rearma despues de cada navegacion htmx: el <main> se reemplaza
       entero, asi que las secciones que habia medidas ya no estan en el
       documento.
       ------------------------------------------------------------------ */
    let anclaActiva = null;
    // [{ enlace, seccion }] en orden de documento.
    let espiadas = [];
    // Opcion fijada mientras el navegador recorre la pagina hacia un ancla.
    let fijada = null;
    let temporizadorFijada = null;
    let cuadroPendiente = false;

    /*
      El menu tiene DOS fuentes de "activo" —la URL y el scroll-spy— y en el
      home marcan las dos a la vez: "Home" coincide con el pathname y ademas
      siempre hay alguna seccion en pantalla. Con dos .active, activoActual()
      devuelve el primero que encuentra en el DOM, que no es el que
      corresponde, y de ahi sale un indicador que salta.

      Aca se resuelve el conflicto en un solo lugar. Cuando hay una seccion
      en la linea de lectura gana el ancla —es lo que el lector esta
      mirando—; sin ninguna (arriba de todo, o en una pagina sin secciones
      marcadas) vuelve a mandar la URL.

      Todo lo que cambie el activo tiene que pasar por aca, no por
      actualizarActivos() a secas.
    */
    function sincronizar() {
      actualizarActivos();

      enlaces.forEach(function (enlace) {
        if (enlace === anclaActiva) {
          return;
        }
        /*
          Se apaga en dos casos:

          - si es un ancla, siempre. actualizarActivos() no las toca, asi que
            la que estuviera marcada conservaria su .active aunque el lector ya
            no este ahi: al volver al tope de la pagina quedaban encendidos
            "Home" (por la URL) y la ultima seccion visitada.
          - si hay un ancla activa, todo lo demas tambien. Es lo que garantiza
            un solo activo cuando la URL y el scroll marcan cosas distintas.
        */
        if (anclaActiva || esAncla(enlace.getAttribute("href") || "")) {
          enlace.classList.remove("active");
          enlace.removeAttribute("aria-current");
        }
      });

      if (anclaActiva) {
        anclaActiva.classList.add("active");
        anclaActiva.setAttribute("aria-current", "true");
      }

      mover(activoActual(), true);
    }

    /*
      Donde queda el borde superior de una seccion recien saltada: el
      scroll-padding-top del <html>, que existe justamente para que el header
      fijo no la tape. El +1 evita que un redondeo de subpixel deje la
      seccion "un pelo por debajo" de su propia linea.

      Si el valor no es una longitud (queda en "auto" porque el calc() del CSS
      es invalido, o porque el navegador no lo soporta), se mide el header,
      que es de donde sale ese numero en el CSS. Sin este respaldo parseFloat
      devuelve NaN y la comparacion de mas abajo no marca nunca nada.
    */
    function lineaLectura() {
      const declarado = parseFloat(getComputedStyle(document.documentElement).scrollPaddingTop);
      if (!isNaN(declarado)) {
        return declarado + 1;
      }
      const cabecera = document.querySelector(".global-navbar");
      return (cabecera ? cabecera.getBoundingClientRect().height : 0) + 1;
    }

    function anclaSegunScroll() {
      if (!espiadas.length) {
        return null;
      }

      // Ultimo tramo del documento: gana la ultima seccion espiada. Ver
      // "ABAJO DE TODO" arriba. El margen de 2px absorbe el redondeo del
      // zoom del navegador, que hace que la suma no de nunca exacta.
      if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 2) {
        return espiadas[espiadas.length - 1].enlace;
      }

      const linea = lineaLectura();
      let elegida = null;
      espiadas.forEach(function (par) {
        // espiadas esta en orden de documento, asi que la ultima que ya
        // cruzo la linea es la que la contiene.
        if (par.seccion.getBoundingClientRect().top <= linea) {
          elegida = par.enlace;
        }
      });
      return elegida;
    }

    function recalcular() {
      cuadroPendiente = false;
      if (fijada) {
        return;
      }
      const nueva = anclaSegunScroll();
      if (nueva === anclaActiva) {
        return;
      }
      anclaActiva = nueva;
      sincronizar();
    }

    // El scroll dispara decenas de veces por segundo y cada pasada lee la
    // posicion de cada seccion: se agrupa en un cuadro de animacion para que
    // sea una sola medicion por fotograma.
    function alDesplazar() {
      if (fijada) {
        /*
          El recorrido hacia el ancla sigue en curso: se pospone la suelta y
          no se mira la posicion, que es lo que evita el desfile de opciones.

          NO sirve un temporizador fijo: un recorrido largo tarda mas de lo
          que se le ponga. Medido en una ventana de 390x844 con un documento
          de 8679px, el salto de la primera opcion a la ultima tarda 1742ms,
          asi que con los 1000ms tipicos el menu se destraba a mitad de
          camino, marca la seccion por la que va pasando y recien 209ms
          despues llega a la pedida.
        */
        esperarReposo();
        return;
      }
      if (cuadroPendiente) {
        return;
      }
      cuadroPendiente = true;
      window.requestAnimationFrame(recalcular);
    }

    /*
      El recorrido termino cuando dejaron de llegar eventos de scroll.

      Es una medida del hecho y no una prediccion: un desplazamiento suave
      emite un evento por fotograma, asi que 150ms de silencio son de sobra
      para distinguir "sigue andando" de "llego", sin importar cuanto mida el
      salto ni que tan rapido lo haga el navegador. Cubre ademas el clic que
      no mueve nada porque ya se estaba ahi, donde no llega ni un evento.
    */
    function esperarReposo() {
      window.clearTimeout(temporizadorFijada);
      temporizadorFijada = window.setTimeout(soltarAncla, 150);
    }

    function fijarAncla(enlace) {
      fijada = enlace;
      anclaActiva = enlace;
      sincronizar();
      esperarReposo();
    }

    function soltarAncla() {
      window.clearTimeout(temporizadorFijada);
      if (!fijada) {
        return;
      }
      fijada = null;
      anclaActiva = anclaSegunScroll();
      sincronizar();
    }

    function iniciarScrollSpy() {
      window.clearTimeout(temporizadorFijada);
      fijada = null;
      anclaActiva = null;
      espiadas = [];

      enlaces.forEach(function (enlace) {
        const href = enlace.getAttribute("href") || "";
        if (!esAncla(href)) {
          return;
        }

        const corte = href.indexOf("#");
        // Un ancla puede apuntar a una seccion de OTRA pagina: ahi no hay
        // nada que espiar hasta que el visitante llegue a esa pagina.
        if (normalizar(href.slice(0, corte)) !== normalizar(window.location.pathname)) {
          return;
        }

        const seccion = document.getElementById(href.slice(corte + 1));
        if (seccion) {
          espiadas.push({ enlace: enlace, seccion: seccion });
        }
      });

      // Por posicion en el documento y no por orden del menu: un ancla que
      // header.php escriba fija va al final de la lista aunque su seccion no
      // sea la ultima, y anclaSegunScroll() cuenta con que esten en orden.
      espiadas.sort(function (a, b) {
        return a.seccion.getBoundingClientRect().top - b.seccion.getBoundingClientRect().top;
      });

      recalcular();
    }

    // Una sola vez: el header no se reemplaza al navegar, asi que estos
    // escuchas sobreviven a iniciarScrollSpy().
    window.addEventListener("scroll", alDesplazar, { passive: true });
    window.addEventListener("resize", alDesplazar);
    // scrollend avisa cuando el recorrido suave termino de verdad, y suelta
    // sin esperar los 150ms. Donde no existe (Safari anterior al 17) la suelta
    // queda enteramente en manos de esperarReposo().
    window.addEventListener("scrollend", soltarAncla);

    // Si el visitante toma el control con la rueda o con el dedo, el recorrido
    // que habia pedido dejo de importar: se suelta en el acto en vez de
    // mostrarle la opcion en la que hizo clic mientras el ya esta en otra.
    window.addEventListener("wheel", soltarAncla, { passive: true });
    window.addEventListener("touchstart", soltarAncla, { passive: true });

    menu.addEventListener("click", function (evento) {
      const enlace = evento.target.closest(".nav-link");
      if (!enlace) {
        return;
      }
      const espiada = espiadas.filter(function (par) {
        return par.enlace === enlace;
      })[0];
      if (!espiada) {
        return;
      }

      /*
        En movil el menu esta desplegado por encima de la pagina y ocupa casi
        toda la pantalla: sin cerrarlo, el visitante toca una opcion, la pagina
        se desplaza detras y el se queda mirando el menu. Medido con el menu
        abierto, la seccion de destino quedaba 227px por debajo del borde del
        header desplegado.

        Solo para las anclas: un enlace a otra pagina se lleva el menu puesto
        igual, porque el documento se reemplaza.
      */
      const colapsable = document.getElementById("globalNavbar");
      if (colapsable && colapsable.classList.contains("show") && window.bootstrap) {
        window.bootstrap.Collapse.getOrCreateInstance(colapsable).hide();
      }

      fijarAncla(enlace);
    });

    /* ------------------------------------------------------------------
       EL HOVER NO MUEVE EL INDICADOR

       Aca habia cuatro escuchas —mouseenter, mouseleave, focusin y
       focusout— que llevaban el indicador a la opcion que el mouse o el
       teclado estuvieran tocando, y lo devolvian a la activa al salir.

       El problema no era como se veia sino que el recuadro significaba dos
       cosas a la vez: "donde estas" y "que estas apuntando". Al pasar el
       mouse por una opcion quedaba igual que si estuviera seleccionada, y
       al hacer clic el indicador ya estaba ahi, asi que el gesto se hacia
       dos veces.

       Ahora el recuadro marca una sola cosa. Lo que responde al mouse y al
       teclado es el color del texto (.global-navbar .nav-link:hover y
       :focus-visible, en page/css/global.css), que se distingue del
       recuadro por su naturaleza y no por su intensidad.
       ------------------------------------------------------------------ */

    /* ------------------------------------------------------------------
       Reposicionar sin animar: al cargar, al abrir el menu en movil (que
       hasta ese momento esta en display:none y mide 0) y al cambiar el
       ancho de ventana.
       ------------------------------------------------------------------ */
    function reposicionarInstantaneo() {
      mover(activoActual(), false);
    }

    const colapsable = document.getElementById("globalNavbar");
    if (colapsable && window.bootstrap) {
      colapsable.addEventListener("shown.bs.collapse", reposicionarInstantaneo);
    }

    let resizeTimeout;
    window.addEventListener("resize", function () {
      window.clearTimeout(resizeTimeout);
      resizeTimeout = window.setTimeout(reposicionarInstantaneo, 120);
    });

    /* ------------------------------------------------------------------
       Navegacion sin recarga: rearmar el scroll-spy contra las secciones
       nuevas y recalcular activos. Sin htmx en la pagina esto simplemente
       no se dispara nunca, y el estado que trajo header.php alcanza.
       ------------------------------------------------------------------ */
    document.addEventListener("htmx:afterSettle", function () {
      iniciarScrollSpy();
      sincronizar();
    });

    iniciarScrollSpy();
    sincronizar();
    reposicionarInstantaneo();
    menu.classList.add("js-listo");
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", iniciar);
  } else {
    iniciar();
  }
})();
