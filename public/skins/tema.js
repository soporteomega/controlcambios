/**
 * Modo claro / oscuro. Lo usan los dos lados: el sitio publico
 * (app/layout/page/page.php) y el administrador (app/layout/administracion/panel.php),
 * porque la eleccion es una sola por navegador — quien pone el panel en oscuro
 * espera encontrar el sitio igual.
 *
 * Va en /skins y no en /skins/page ni /skins/administracion justamente por eso:
 * no es de ninguno de los dos skins, es del navegador del usuario.
 *
 * COMO SE DECIDE EL MODO
 * ----------------------
 * 1. Si el usuario aprieta el boton, su eleccion queda en localStorage y manda
 *    siempre: se escribe data-tema="claro" u "oscuro" en el <html>.
 * 2. Si nunca eligio, no se escribe nada y decide el sistema operativo, via el
 *    @media (prefers-color-scheme: dark) que emiten las hojas de estilo.
 *
 * Que el caso "no eligio" NO toque el atributo es a proposito: el CSS ya sabe
 * responder a la preferencia del sistema solo, asi que el sitio se ve bien
 * incluso si este archivo no llega a cargar, y si el usuario cambia el tema del
 * sistema con la pagina abierta, cambia sola.
 *
 * Se carga con <script src> normal (sin defer) en el <head>: tiene que correr
 * antes del primer pintado o se ve un parpadeo claro antes de aplicarse el
 * modo oscuro.
 */
(function () {
  "use strict";

  const CLAVE = "tema";
  const CLARO = "claro";
  const OSCURO = "oscuro";

  /**
   * El modo que el usuario eligio a mano, o "" si nunca eligio.
   *
   * localStorage puede tirar excepcion (modo privado de algunos navegadores,
   * cookies de terceros bloqueadas en un iframe): sin el, el modo sigue
   * funcionando, solo que no se recuerda entre paginas.
   */
  function elegido() {
    try {
      const valor = window.localStorage.getItem(CLAVE);
      return valor === CLARO || valor === OSCURO ? valor : "";
    } catch (e) {
      return "";
    }
  }

  function guardar(tema) {
    try {
      window.localStorage.setItem(CLAVE, tema);
    } catch (e) {
      /* Sin localStorage el modo dura lo que dura la pagina. */
    }
  }

  function delSistema() {
    return window.matchMedia && window.matchMedia("(prefers-color-scheme: dark)").matches
      ? OSCURO
      : CLARO;
  }

  /** El modo que se esta viendo de verdad, haya elegido el usuario o no. */
  function actual() {
    return elegido() || delSistema();
  }

  /**
   * Escribe el modo en el <html>. Son dos atributos distintos y cada uno tiene
   * su razon de ser:
   *
   *   data-tema         solo la eleccion explicita del usuario ("claro" u
   *                     "oscuro"), o nada si nunca eligio. Es el que usa el
   *                     sitio publico, porque asi el @media
   *                     (prefers-color-scheme) puede resolver el caso "no
   *                     eligio" sin JavaScript.
   *   data-tema-activo  el modo que se esta viendo de verdad, siempre escrito,
   *                     ya resuelto contra la preferencia del sistema. Lo usa
   *                     el administrador: al necesitar un solo selector en vez
   *                     de un bloque dentro de la @media y otro afuera, su hoja
   *                     de estilo no tiene los tokens del modo oscuro
   *                     duplicados. Se puede porque el panel ya no funciona sin
   *                     JavaScript (CKEditor, fileinput, jQuery).
   */
  function aplicar() {
    const tema = elegido();
    if (tema) {
      document.documentElement.setAttribute("data-tema", tema);
    } else {
      document.documentElement.removeAttribute("data-tema");
    }
    document.documentElement.setAttribute("data-tema-activo", actual());
    pintarBotones();
  }

  /**
   * Pone los botones acordes al modo que se esta viendo. El icono que se
   * muestra es el del modo al que se va a cambiar, no el actual: es lo que
   * hace entendible un boton de un solo click.
   */
  function pintarBotones() {
    const esOscuro = actual() === OSCURO;
    const botones = document.querySelectorAll("[data-boton-tema]");

    Array.prototype.forEach.call(botones, function (boton) {
      const etiqueta = esOscuro ? "Cambiar a modo claro" : "Cambiar a modo oscuro";
      boton.classList.toggle("es-oscuro", esOscuro);
      boton.setAttribute("aria-pressed", esOscuro ? "true" : "false");
      boton.setAttribute("aria-label", etiqueta);
      boton.setAttribute("title", etiqueta);
    });
  }

  function alternar() {
    guardar(actual() === OSCURO ? CLARO : OSCURO);
    aplicar();
  }

  // Antes del primer pintado: aca todavia no hay <body>, asi que esto solo
  // toca el <html> y los botones se pintan mas abajo, cuando existan.
  aplicar();

  document.addEventListener("DOMContentLoaded", function () {
    pintarBotones();

    // Delegado en el documento y no boton por boton: en el sitio publico el
    // header no se vuelve a pedir al navegar (htmx solo reemplaza el <main>),
    // pero en el panel cada pagina es una carga nueva y asi da igual cuando
    // aparezca el boton.
    document.addEventListener("click", function (evento) {
      const boton = evento.target.closest ? evento.target.closest("[data-boton-tema]") : null;
      if (boton) {
        evento.preventDefault();
        alternar();
      }
    });
  });

  // Si el usuario nunca eligio, el modo lo decide el sistema: cuando el sistema
  // cambia (anochece y macOS pasa a oscuro), el CSS se acomoda solo pero el
  // icono del boton se quedaria mostrando el modo equivocado.
  if (window.matchMedia) {
    const consulta = window.matchMedia("(prefers-color-scheme: dark)");
    const alCambiar = function () {
      if (!elegido()) {
        // aplicar() y no solo pintarBotones(): data-tema-activo tiene que
        // seguir al sistema, que es lo que repinta el administrador.
        aplicar();
      }
    };
    if (consulta.addEventListener) {
      consulta.addEventListener("change", alCambiar);
    } else if (consulta.addListener) {
      consulta.addListener(alCambiar);
    }
  }

  // Otra pestaña del mismo sitio cambio el modo: seguirla es lo que espera
  // cualquiera que tenga el sitio y el panel abiertos a la vez.
  window.addEventListener("storage", function (evento) {
    if (evento.key === CLAVE) {
      aplicar();
    }
  });
})();
