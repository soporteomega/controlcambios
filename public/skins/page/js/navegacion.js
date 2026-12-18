/* ==========================================================================
   NAVEGACION SIN RECARGA (htmx)
   ==========================================================================

   Que hace, en tres pasos:

   1. `hx-boost="true"` en el <body> del layout hace que htmx intercepte los
      clics en los enlaces internos del sitio.
   2. Pide la misma URL por fetch. El servidor ve la cabecera `HX-Request` y
      devuelve solo la vista, sin layout (ver Controllers_Abstract::render).
   3. htmx reemplaza el contenido de <main>, actualiza la barra de direcciones
      con history.pushState y guarda la pagina en su cache de historial, para
      que el boton "atras" funcione.

   Este archivo se ocupa de lo que htmx no puede saber solo: volver a arrancar
   los componentes del contenido nuevo, porque `DOMContentLoaded` y
   `$(document).ready` NO se disparan cuando el documento no se recarga.

   Aplica unicamente al modulo `page`. El administrador sigue con navegacion
   tradicional a proposito: ahi viven CKEditor, fileinput, datepicker,
   colorpicker y toggle, que son mucho mas caros de re-inicializar y donde una
   recarga entre pantallas no le molesta a nadie.

   ========================================================================== */

(function () {
  "use strict";

  if (typeof window.htmx === "undefined") {
    // Sin htmx los enlaces son enlaces normales y el sitio funciona igual,
    // solo que recargando. Es la degradacion que se busca.
    return;
  }

  /* ------------------------------------------------------------------------
     Configuracion
     ---------------------------------------------------------------------- */

  // Sin copia del historial en localStorage. Con un tamaño mayor que 0, htmx
  // guarda el <body> de cada pagina al salir de ella y el boton "atras" pinta
  // esa copia SIN preguntarle al servidor: lo que se edito en el administrador
  // mientras tanto no aparece hasta recargar, y se reporta como "el cache a
  // veces no muestra el cambio". En 0 htmx borra la copia y, al volver atras,
  // pide la pagina con HX-History-Restore-Request, que
  // Controllers_Abstract::_esPeticionParcial() responde con el documento
  // completo. Se cambia un "atras" instantaneo por uno con datos al dia.
  window.htmx.config.historyCacheSize = 0;

  // Envuelve cada reemplazo del <main> en document.startViewTransition(), asi
  // la navegacion sin recarga usa la misma transicion que el resto del
  // framework (las reglas viven en /skins/transiciones.css, aca no hay ni un
  // estilo). Sin esto el contenido nuevo aparece de golpe en el mismo
  // fotograma en que desaparece el viejo.
  //
  // En un navegador sin View Transitions htmx ignora la opcion y reemplaza el
  // contenido como siempre: no hay nada que detectar ni que polirellenar.
  window.htmx.config.globalViewTransitions = true;

  // Sin esto htmx conserva la posicion del scroll al cambiar de pagina y el
  // visitante aterriza a media pagina de contenido nuevo. `hx-swap` en el
  // layout ya pide "show:window:top"; esto cubre tambien la restauracion del
  // historial.
  window.htmx.config.scrollBehavior = "auto";

  /* ------------------------------------------------------------------------
     Re-arranque de los componentes del contenido
     ------------------------------------------------------------------------
     `htmx:afterSettle` y no `htmx:afterSwap`: en afterSwap el HTML ya esta en
     el DOM pero todavia corren las clases de transicion, y Slick mide anchos
     para repartir los slides. Midiendo en ese momento salen mal.
     ---------------------------------------------------------------------- */

  function reiniciarComponentes(raiz) {
    if (window.PageMain && window.PageMain.iniciar) {
      window.PageMain.iniciar(raiz);
    }
    if (window.PageDisenios && window.PageDisenios.iniciar) {
      window.PageDisenios.iniciar(raiz);
    }
    if (window.PageRevelado && window.PageRevelado.iniciar) {
      window.PageRevelado.iniciar(raiz);
    }
  }

  document.addEventListener("htmx:afterSettle", function (evento) {
    // detail.target (el <main> que se acaba de rellenar) y NO detail.elt, que
    // es el <a> que origino la peticion: ese vive en el header y no contiene
    // absolutamente nada de lo que hay que inicializar.
    const detalle = evento.detail || {};
    reiniciarComponentes(detalle.target || evento.target || document);
  });

  /* ------------------------------------------------------------------------
     Cerrar el menu colapsado al navegar (movil)
     ------------------------------------------------------------------------
     El header no se reemplaza, asi que en el telefono el menu desplegado se
     quedaba abierto tapando la pagina recien cargada.
     ---------------------------------------------------------------------- */

  document.addEventListener("htmx:beforeRequest", function (evento) {
    if (typeof window.bootstrap === "undefined") {
      return;
    }
    const origen = evento.detail && evento.detail.elt;
    if (!origen || !origen.closest(".global-navbar")) {
      return;
    }
    const menu = document.querySelector(".navbar-collapse.show");
    if (menu) {
      window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
    }
  });

  /* ------------------------------------------------------------------------
     Barra de progreso
     ------------------------------------------------------------------------
     Una peticion de red no tiene el feedback que da el navegador al recargar
     (favicon girando, barra de carga). Sin ningun indicador, un clic en una
     conexion lenta parece que no hizo nada y el visitante vuelve a clicar.
     ---------------------------------------------------------------------- */

  let barra = null;

  function mostrarBarra() {
    if (!barra) {
      barra = document.createElement("div");
      barra.className = "nav-progreso";
      document.body.appendChild(barra);
    }
    // Quitar las dos clases + forzar un reflow reinicia la animacion desde
    // cero. Sin quitar tambien "activa", un segundo clic antes de que termine
    // el primero no reinicia nada: la clase ya estaba puesta y la barra sigue
    // congelada donde iba.
    barra.classList.remove("nav-progreso-fin", "nav-progreso-activa");
    void barra.offsetWidth;
    barra.classList.add("nav-progreso-activa");
  }

  function ocultarBarra() {
    if (!barra) {
      return;
    }
    barra.classList.remove("nav-progreso-activa");
    barra.classList.add("nav-progreso-fin");
  }

  document.addEventListener("htmx:beforeRequest", mostrarBarra);
  document.addEventListener("htmx:afterRequest", ocultarBarra);

  /* ------------------------------------------------------------------------
     Errores de red
     ------------------------------------------------------------------------
     Si la peticion falla (sin conexion, 500, 404) htmx por defecto no hace
     nada: no cambia el contenido y no avisa. Para el visitante el enlace
     simplemente no funciona. Se cae a una navegacion normal, que es la que
     sabe mostrar la pagina de error del servidor.
     ---------------------------------------------------------------------- */

  document.addEventListener("htmx:responseError", function (evento) {
    const destino = evento.detail && evento.detail.pathInfo;
    if (destino && destino.requestPath) {
      window.location.href = destino.requestPath;
    }
  });

  document.addEventListener("htmx:sendError", function (evento) {
    const destino = evento.detail && evento.detail.pathInfo;
    if (destino && destino.requestPath) {
      window.location.href = destino.requestPath;
    }
  });
})();
