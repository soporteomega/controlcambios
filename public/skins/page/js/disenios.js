/* ==========================================================================
   COMPORTAMIENTO DE LOS DISEÑOS DE CONTENIDO
   ==========================================================================

   Un solo archivo, cacheable, para todo el comportamiento de los templates de
   `app/modules/page/Views/template/`.

   Antes cada template emitia su propio <script> por instancia: una pagina con
   diez contadores del diseño 11 mandaba diez copias del mismo IIFE con el
   contenido_id incrustado, y cada slider repetia la configuracion completa de
   Slick. Aca todo se resuelve leyendo atributos data- del DOM.

   Todas las funciones de arranque reciben un `raiz` y son idempotentes: con la
   navegacion htmx (ver navegacion.js) el <main> se reemplaza sin recargar la
   pagina, asi que `iniciar()` se vuelve a llamar sobre el fragmento nuevo
   tantas veces como paginas visite el usuario. Inicializar dos veces el mismo
   nodo rompe Slick y duplica los listeners del carrusel, de ahi los marcadores
   data-*-listo.

   ========================================================================== */

(function () {
  "use strict";

  /**
   * Los nodos a inicializar dentro de `raiz`, incluyendo a `raiz` misma: tras
   * un swap de htmx el elemento reemplazado puede ser el propio componente.
   */
  function buscar(raiz, selector) {
    const encontrados = Array.prototype.slice.call(
      raiz.querySelectorAll(selector),
    );
    if (raiz.matches && raiz.matches(selector)) {
      encontrados.unshift(raiz);
    }
    return encontrados;
  }

  /**
   * ¿El usuario pidio menos animacion? Se respeta en el contador y en el
   * autoplay del carrusel.
   */
  function prefiereMenosMovimiento() {
    return (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    );
  }

  /* ------------------------------------------------------------------------
     DISEÑO 11 — contador animado
     ------------------------------------------------------------------------
     El template solo escribe:
        <div class="dsn11" data-dsn-count="500" data-dsn-count-locale="es">
          ... <span class="dsn11-count">0</span> ...
        </div>
     ---------------------------------------------------------------------- */

  function animarContador(caja) {
    const span = caja.querySelector(".dsn11-count");
    if (!span) {
      return;
    }

    const objetivo = parseInt(caja.getAttribute("data-dsn-count"), 10);
    if (isNaN(objetivo)) {
      return;
    }

    const locale = caja.getAttribute("data-dsn-count-locale") || "es";

    // Sin animacion: se pinta el valor final y listo.
    if (prefiereMenosMovimiento()) {
      span.textContent = objetivo.toLocaleString(locale);
      return;
    }

    const duracion = Math.min(2000, Math.max(800, objetivo * 1.5));
    let inicio = null;

    function paso(ts) {
      if (inicio === null) {
        inicio = ts;
      }
      const avance = Math.min((ts - inicio) / duracion, 1);
      // easeOutExpo
      const suavizado = avance === 1 ? 1 : 1 - Math.pow(2, -10 * avance);
      span.textContent = Math.round(suavizado * objetivo).toLocaleString(
        locale,
      );
      if (avance < 1) {
        requestAnimationFrame(paso);
      }
    }

    requestAnimationFrame(paso);
  }

  function iniciarContadores(raiz) {
    const cajas = buscar(raiz, "[data-dsn-count]").filter(function (caja) {
      return !caja.hasAttribute("data-dsn-count-listo");
    });
    if (!cajas.length) {
      return;
    }
    cajas.forEach(function (caja) {
      caja.setAttribute("data-dsn-count-listo", "1");
    });

    if (!("IntersectionObserver" in window)) {
      cajas.forEach(animarContador);
      return;
    }

    const observador = new IntersectionObserver(
      function (entradas) {
        entradas.forEach(function (entrada) {
          if (!entrada.isIntersecting) {
            return;
          }
          // Una sola vez por elemento: se deja de observar apenas arranca.
          observador.unobserve(entrada.target);
          animarContador(entrada.target);
        });
      },
      { threshold: 0.35 },
    );

    cajas.forEach(function (caja) {
      observador.observe(caja);
    });
  }

  /* ------------------------------------------------------------------------
     SLIDER (Slick) — contenido_tipo 8
     ------------------------------------------------------------------------
     Los seis disenios de slider se inicializan desde aca. El template no trae
     un <script> con el objeto de opciones: escribe que disenio es y sus pocos
     numeros editables como atributos data-, y la funcion de abajo arma las
     opciones de Slick que le correspondan.

        <div class="sliderCont"
             data-dsn-slider="columnas"   modo: que disenio de slider es
             data-dsn-slider-show="4"     columnas visibles en escritorio
             data-dsn-slider-speed="2000" ms entre avances del autoplay
             data-dsn-slider-total="6"    items reales, sin contar duplicados
             data-dsn-slider-tira="#id">  solo el modo miniaturas: su tira

     El modo sale de Page_Model_Slider_Registry, que es la misma lista que usa
     el front para elegir el template y el administrador para el selector.
     Un modo desconocido cae en "columnas", igual que el registro en PHP.
     ---------------------------------------------------------------------- */

  /**
   * Opciones de Slick por modo.
   *
   * Cada funcion recibe lo que el template dejo en los data- ya normalizado y
   * devuelve el objeto que se le pasa a slick(). Sumar un disenio nuevo es
   * agregar una entrada aca; lo comun (infinite, speed) queda en cada una a la
   * vista, porque justamente son los valores que cambian de un disenio a otro.
   */
  const modosSlider = {
    /* 1 — Columnas: varias imagenes en fila, avanzando de a una. */
    columnas: function (cfg) {
      return {
        infinite: true,
        slidesToShow: cfg.mostrar,
        slidesToScroll: 1,
        autoplay: cfg.autoplay,
        autoplaySpeed: cfg.velocidad,
        arrows: true,
        dots: false,
        speed: 500,
        responsive: [
          {
            breakpoint: 1024,
            settings: {
              slidesToShow: Math.min(cfg.mostrar, 3),
              slidesToScroll: 1,
            },
          },
          {
            breakpoint: 768,
            settings: {
              slidesToShow: Math.min(cfg.mostrar, 2),
              slidesToScroll: 1,
            },
          },
          {
            breakpoint: 600,
            settings: {
              slidesToShow: 1,
              slidesToScroll: 1,
              arrows: true,
              autoplay: cfg.autoplay,
            },
          },
        ],
      };
    },

    /* 2 — Ancho completo: imagenes cuadradas pegadas, de borde a borde.
       rows: 0 es obligatorio. Con el default (rows: 1) slick reenvuelve cada
       slide en dos divs y el aspect-ratio del item cae en el wrapper y no en
       nuestro .itemSliderAncho. */
    ancho: function (cfg) {
      return {
        infinite: true,
        slidesToShow: cfg.mostrar,
        slidesToScroll: 1,
        centerMode: false,
        rows: 0,
        autoplay: cfg.autoplay && cfg.varios,
        autoplaySpeed: cfg.velocidad,
        arrows: cfg.varios,
        dots: false,
        pauseOnHover: true,
        speed: 600,
        responsive: [
          {
            breakpoint: 1200,
            settings: { slidesToShow: cfg.mostrar, slidesToScroll: 1 },
          },
          { breakpoint: 992, settings: { slidesToShow: 2, slidesToScroll: 1 } },
          { breakpoint: 768, settings: { slidesToShow: 1, slidesToScroll: 1 } },
        ],
      };
    },

    /* 3 — Una imagen a la vez, con fundido.
       fade requiere slidesToShow: 1, que es justo lo que se quiere. Los puntos
       aca si sirven: se ve una imagen por vez, asi que la cantidad de puntos
       coincide con la de imagenes. adaptiveHeight deja que el alto acompañe a
       la foto que se esta viendo en vez de quedar fijo en la primera. */
    fade: function (cfg) {
      return {
        fade: true,
        infinite: true,
        slidesToShow: 1,
        slidesToScroll: 1,
        rows: 0,
        autoplay: cfg.autoplay && cfg.varios,
        autoplaySpeed: cfg.velocidad,
        arrows: cfg.varios,
        dots: cfg.varios,
        pauseOnHover: true,
        adaptiveHeight: true,
        speed: 600,
      };
    },

    /* 4 — Imagen grande con tira de miniaturas.
       Solo las opciones de la grande: la tira la inicializa iniciarSliders()
       antes que a ella, porque asNavFor necesita que el otro ya sea un slider.
       Sin autoplay a proposito: es un disenio para elegir, no para mirar. */
    miniaturas: function (cfg) {
      return {
        fade: true,
        slidesToShow: 1,
        slidesToScroll: 1,
        rows: 0,
        infinite: false,
        arrows: cfg.varios,
        dots: false,
        adaptiveHeight: true,
        speed: 400,
      };
    },

    /* 5 — Marquesina continua.
       El movimiento sin cortes sale de autoplaySpeed en 0 (sin espera entre
       avances, encadena uno con otro) y cssEase lineal (sin acelerar ni frenar
       en cada paso). speed es lo que tarda en correrse un logo: mas alto, mas
       lenta la cinta. Con prefers-reduced-motion no arranca: una cinta que no
       para nunca es justo lo que esa preferencia pide evitar. */
    marquesina: function (cfg) {
      return {
        infinite: true,
        slidesToShow: cfg.mostrar,
        slidesToScroll: 1,
        rows: 0,
        autoplay: cfg.autoplay,
        autoplaySpeed: 0,
        speed: 4000,
        cssEase: "linear",
        arrows: false,
        dots: false,
        pauseOnHover: true,
        pauseOnFocus: true,
        responsive: [
          { breakpoint: 1200, settings: { slidesToShow: 5 } },
          { breakpoint: 992, settings: { slidesToShow: 4 } },
          { breakpoint: 768, settings: { slidesToShow: 3 } },
          { breakpoint: 576, settings: { slidesToShow: 2 } },
        ],
      };
    },

    /* 6 — Imagen con panel de texto.
       Una pieza por vez: ya viene partida en dos adentro. adaptiveHeight en
       false para que todas compartan alto y el bloque no salte al avanzar
       aunque un texto sea mas largo que otro. Sin puntos: competirian con el
       boton, que vive justo en el borde de abajo. */
    panel: function (cfg) {
      return {
        infinite: true,
        slidesToShow: 1,
        slidesToScroll: 1,
        rows: 0,
        autoplay: cfg.autoplay && cfg.varios,
        autoplaySpeed: cfg.velocidad,
        pauseOnHover: true,
        arrows: cfg.varios,
        dots: false,
        adaptiveHeight: false,
        speed: 500,
      };
    },
  };

  function iniciarSliders(raiz) {
    const sliders = buscar(raiz, "[data-dsn-slider]");
    if (!sliders.length) {
      return;
    }

    if (typeof window.jQuery === "undefined" || !window.jQuery.fn.slick) {
      // Sin Slick el slider queda como una lista de imagenes apiladas, que es
      // degradacion aceptable. No tiene sentido llenar la consola por eso.
      return;
    }

    sliders.forEach(function (nodo) {
      const $slider = window.jQuery(nodo);

      // Slick se rompe si se inicializa dos veces sobre el mismo nodo.
      if ($slider.hasClass("slick-initialized")) {
        return;
      }

      const modo = nodo.getAttribute("data-dsn-slider") || "columnas";
      const armar = modosSlider[modo] || modosSlider.columnas;

      // total lo escribe el template contando los items REALES: varios
      // disenios duplican la lista para que slick tenga con que clonar, asi
      // que contar los slides del DOM daria de mas y un slider de una sola
      // imagen terminaria con flechas y autoplay.
      let total = parseInt(nodo.getAttribute("data-dsn-slider-total"), 10);
      if (isNaN(total)) {
        total = nodo.children.length;
      }

      const cfg = {
        mostrar: parseInt(nodo.getAttribute("data-dsn-slider-show"), 10) || 4,
        velocidad:
          parseInt(nodo.getAttribute("data-dsn-slider-speed"), 10) || 2000,
        autoplay: !prefiereMenosMovimiento(),
        total: total,
        varios: total > 1,
      };

      // La tira de miniaturas se inicializa primero y de a pares con su
      // slider: slick resuelve asNavFor contra un elemento que ya tiene que
      // ser un slider, asi que si la grande fuera primero el vinculo quedaria
      // a medias. Por eso la tira no lleva data-dsn-slider propio.
      const opciones = armar(cfg);
      const selectorTira = nodo.getAttribute("data-dsn-slider-tira");
      const $tira = selectorTira ? window.jQuery(selectorTira) : null;

      if ($tira && $tira.length && !$tira.hasClass("slick-initialized")) {
        const thumbs =
          parseInt($tira.attr("data-dsn-slider-show"), 10) || 5;

        $tira.slick({
          slidesToShow: thumbs,
          slidesToScroll: 1,
          rows: 0,
          asNavFor: "#" + nodo.id,
          focusOnSelect: true,
          // infinite: false es importante. Con infinite la tira clona
          // miniaturas y .slick-current cae en el clon, con lo que queda
          // resaltada la miniatura equivocada.
          infinite: false,
          arrows: false,
          dots: false,
          responsive: [
            { breakpoint: 992, settings: { slidesToShow: 4 } },
            { breakpoint: 576, settings: { slidesToShow: 3 } },
          ],
        });

        opciones.asNavFor = selectorTira;
      }

      $slider.slick(opciones);
    });
  }

  /* ------------------------------------------------------------------------
     CARRUSEL horizontal — contenido_tipo 6
     ------------------------------------------------------------------------
     Las flechas .left_scroll / .right_scroll existian en el markup desde
     siempre pero no habia ningun JS que las escuchara: eran decorativas.
     ---------------------------------------------------------------------- */

  function iniciarCarruseles(raiz) {
    const carruseles = buscar(raiz, ".carouselsection");

    carruseles.forEach(function (carrusel) {
      const pista = carrusel.querySelector(".carousel_inner");
      const anterior = carrusel.querySelector(".left_scroll");
      const siguiente = carrusel.querySelector(".right_scroll");

      if (!pista) {
        return;
      }

      // Sin este corte, cada navegacion htmx sumaria otro par de listeners de
      // click a las flechas y el carrusel avanzaria dos, tres, cuatro items.
      if (carrusel.hasAttribute("data-carrusel-listo")) {
        return;
      }
      carrusel.setAttribute("data-carrusel-listo", "1");

      function desplazar(direccion) {
        const primerItem = pista.querySelector("li");
        // Si no se puede medir un item se desplaza el ancho visible completo.
        const paso = primerItem ? primerItem.offsetWidth + 16 : pista.clientWidth;
        pista.scrollBy({
          left: paso * direccion,
          behavior: prefiereMenosMovimiento() ? "auto" : "smooth",
        });
      }

      // La pista scrollea de verdad en vez de transformarse: asi funciona el
      // gesto tactil en movil sin codigo adicional.
      pista.style.overflowX = "auto";
      pista.style.scrollBehavior = "smooth";

      if (anterior) {
        anterior.addEventListener("click", function () {
          desplazar(-1);
        });
      }
      if (siguiente) {
        siguiente.addEventListener("click", function () {
          desplazar(1);
        });
      }

      function actualizarFlechas() {
        // El listener de resize vive en `window`, que sobrevive a los cambios
        // de pagina de htmx; la pista, no. Cuando el nodo ya salio del
        // documento el listener se da de baja solo, en vez de acumular una
        // referencia muerta por cada carrusel visitado.
        if (!pista.isConnected) {
          window.removeEventListener("resize", actualizarFlechas);
          return;
        }

        const maximo = pista.scrollWidth - pista.clientWidth - 1;
        if (anterior) {
          anterior.style.visibility = pista.scrollLeft <= 0 ? "hidden" : "";
        }
        if (siguiente) {
          siguiente.style.visibility =
            pista.scrollLeft >= maximo ? "hidden" : "";
        }
      }

      pista.addEventListener("scroll", actualizarFlechas);
      window.addEventListener("resize", actualizarFlechas);
      actualizarFlechas();
    });
  }

  /* ---------------------------------------------------------------------- */

  /**
   * @param {Element|Document} [raiz] fragmento a inicializar. Por defecto todo
   *        el documento; navegacion.js pasa el nodo que htmx acaba de insertar.
   */
  function iniciar(raiz) {
    raiz = raiz || document;
    iniciarContadores(raiz);
    iniciarSliders(raiz);
    iniciarCarruseles(raiz);
  }

  // Expuesto para que navegacion.js pueda volver a arrancar los diseños del
  // contenido que llega por htmx, donde DOMContentLoaded ya no se dispara.
  window.PageDisenios = { iniciar: iniciar };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      iniciar(document);
    });
  } else {
    iniciar(document);
  }
})();
