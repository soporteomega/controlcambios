/* ==========================================================================
   REVELADO AL ENTRAR EN PANTALLA
   ==========================================================================

   Las secciones de contenido aparecen cuando el lector llega a ellas. La
   apariencia vive en revelado.css; aca esta el que decide.

   Tres decisiones que son el 90% de la diferencia entre esto y un "fade-in en
   todo" de plantilla:

   1. Lo que ya se ve al cargar NO se anima. Si no, cada visita empieza con
      media pantalla apareciendo sola, que es la señal mas reconocible de sitio
      hecho con plantilla — y ademas retrasa la lectura de lo unico que el
      visitante ya tenia delante. Solo viaja lo que esta bajo el pliegue.
   2. Una sola vez por elemento. Al revelarse se deja de observar. Volver a
      animar cada vez que algo cruza la pantalla es una interfaz peleandose con
      quien la lee.
   3. Si algo puede fallar, se ve todo. Sin IntersectionObserver, con menos
      movimiento pedido, o si este archivo no llega a cargar, no se escribe el
      atributo que activa el CSS y la pagina queda completa y visible.

   Igual que disenios.js: `iniciar(raiz)` es idempotente y se vuelve a llamar
   sobre el fragmento nuevo en cada navegacion htmx (ver navegacion.js), asi
   que cada elemento lleva un marcador para no procesarse dos veces.

   ========================================================================== */

(function () {
  "use strict";

  /* Que se revela. Son los bloques con los que esta armada una seccion de
     contenido (ver Views/template/seccion.php): el titulo, los parrafos, el
     boton, y cada columna de la fila de tarjetas.

     El <section> entero NO esta en la lista a proposito: revelar el bloque
     completo de una vez hace que aparezca un rectangulo, no un contenido.
     Revelando sus partes, la seccion se arma. */
  const SELECTOR = [
    ".contenedor-seccion > .content-box > h2",
    ".contenedor-seccion > .content-box > .imagen-seccion",
    ".contenedor-seccion > .content-box > .descripcion-seccion",
    ".contenedor-seccion > .content-box > .boton",
    ".contenedor-seccion .fila-contenidos > [class*='col-']",
  ].join(",");

  /* Cuanto espera cada elemento respecto del anterior de su mismo grupo.
     60ms es suficiente para que la fila se lea como una secuencia y no como un
     bloque; mas que eso y el ultimo de una fila de cuatro llega tarde. */
  const ESCALON_MS = 60;

  /* Tope de escalonado. Sin esto, una fila de doce tarjetas le da 660ms de
     espera a la ultima y el lector la ve aparecer cuando ya la estaba
     mirando. */
  const ESCALON_MAXIMO = 4;

  function prefiereMenosMovimiento() {
    return (
      window.matchMedia &&
      window.matchMedia("(prefers-reduced-motion: reduce)").matches
    );
  }

  const soportado =
    "IntersectionObserver" in window && !prefiereMenosMovimiento();

  let observador = null;

  function obtenerObservador() {
    if (observador) {
      return observador;
    }
    observador = new IntersectionObserver(
      function (entradas) {
        entradas.forEach(function (entrada) {
          if (!entrada.isIntersecting) {
            return;
          }
          /* Gracias al rootMargin de arriba, "intersecta" incluye lo que ya
             quedo por encima de la pantalla. Eso hay que distinguirlo: se
             revela igual, pero sin animar. */
          const quedoArriba = entrada.boundingClientRect.bottom < 0;
          // Una sola vez: se deja de observar apenas se revela.
          observador.unobserve(entrada.target);
          /* Lo que se salteo aparece puesto, sin viaje: animar algo que quedo
             fuera de pantalla es gastar 400ms en algo que nadie va a ver, y
             deja el elemento a medio camino si el lector vuelve enseguida. */
          if (quedoArriba) {
            entrada.target.classList.add("revelado-inmediato");
          }
          entrada.target.classList.add("revelado-visible");
        });
      },
      {
        /* Un 10% del elemento alcanza para disparar: pedir mas hace que una
           tarjeta alta recien aparezca cuando ya ocupa media pantalla. */
        threshold: 0.1,

        /* El margen de arriba es la parte importante y no es un numero al
           azar: estira la zona de deteccion 9999px hacia ARRIBA, de modo que
           todo lo que ya quedo por encima de la pantalla siga contando como
           "dentro".

           Sin eso, un salto de scroll —arrastrar la barra, la tecla Fin,
           entrar por un ancla #seccion-N, o el scroll que el navegador
           restaura al recargar— lleva un elemento de "todavia no llego" a "ya
           lo pase" en un solo fotograma. Como el observador solo avisa cuando
           se cruza el umbral, y ahi la proporcion visible va de 0 a 0 sin
           pasar por 0.1, no avisa nunca: el elemento se queda oculto para
           siempre y no hay forma de recuperarlo, porque ya no va a volver a
           entrar por abajo.

           Con la zona estirada, ese mismo elemento queda 100% dentro, el
           umbral se cruza y se revela. El margen de abajo sigue siendo
           negativo para que lo que todavia no llego no se adelante. */
        rootMargin: "9999px 0px -10% 0px",
      },
    );
    return observador;
  }

  function iniciar(raiz) {
    if (!soportado) {
      return;
    }

    const contexto = raiz && raiz.querySelectorAll ? raiz : document;
    const elementos = Array.prototype.slice
      .call(contexto.querySelectorAll(SELECTOR))
      .filter(function (el) {
        return !el.hasAttribute("data-revelado-listo");
      });

    if (!elementos.length) {
      return;
    }

    /* El atributo que enciende el CSS. Se escribe aca y no en el HTML para que
       nada quede oculto si este archivo no llego a ejecutarse. */
    document.documentElement.setAttribute("data-revelado", "");

    /* El escalonado se cuenta por padre: las cuatro tarjetas de una fila se
       escalonan entre ellas, pero la primera tarjeta de la fila de mas abajo
       vuelve a empezar de cero. Un contador global le daria a la ultima
       seccion de una pagina larga un retraso absurdo. */
    const indicePorPadre = new Map();
    const alto = window.innerHeight || document.documentElement.clientHeight;

    elementos.forEach(function (el) {
      el.setAttribute("data-revelado-listo", "1");
      el.classList.add("revelado");

      /* Lo que ya se ve al cargar aparece puesto, sin viaje y sin retraso. */
      if (el.getBoundingClientRect().top < alto) {
        el.classList.add("revelado-inmediato");
        return;
      }

      const padre = el.parentNode;
      const i = indicePorPadre.get(padre) || 0;
      indicePorPadre.set(padre, i + 1);

      if (i > 0) {
        el.style.transitionDelay =
          Math.min(i, ESCALON_MAXIMO) * ESCALON_MS + "ms";
      }

      obtenerObservador().observe(el);
    });
  }

  window.PageRevelado = { iniciar: iniciar };

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      iniciar(document);
    });
  } else {
    iniciar(document);
  }
})();
