/* ==========================================================================
   COMPORTAMIENTO GENERAL DEL SITIO PUBLICO
   ==========================================================================

   Igual que disenios.js, todo el arranque esta detras de `iniciar(raiz)` y es
   idempotente: con la navegacion htmx (navegacion.js) el <main> se reemplaza
   sin recargar la pagina y esto se vuelve a llamar sobre el fragmento nuevo.
   Antes vivia todo dentro de un $(document).ready, que solo se dispara una vez
   por carga real del documento.

   ========================================================================== */

const videos = [];

(function () {
  "use strict";

  /**
   * Los nodos dentro de `raiz` que coinciden con el selector, incluyendo a
   * `raiz` misma cuando htmx reemplazo exactamente ese elemento.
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

  /* ------------------------------------------------------------------------
     Videos de fondo de YouTube
     ------------------------------------------------------------------------
     La API de YouTube se carga de forma asincrona: si todavia no llego, no hay
     nada que inicializar (antes esto reventaba con "YT is not defined" cuando
     la red iba lenta). El marcador data-yt-listo evita crear un segundo
     reproductor sobre un contenedor que ya tiene uno.
     ---------------------------------------------------------------------- */

  function onAutoPlay(event) {
    event.target.playVideo();
    event.target.mute();
  }

  function onFinish(event) {
    if (event.data === 0) {
      event.target.playVideo();
    }
  }

  function iniciarVideos(raiz) {
    if (typeof window.YT === "undefined" || !window.YT.Player) {
      return;
    }

    buscar(raiz, ".banner-video-youtube").forEach(function (nodo) {
      if (nodo.hasAttribute("data-yt-listo")) {
        return;
      }
      nodo.setAttribute("data-yt-listo", "1");

      const playerDefaults = {
        autoplay: 0,
        autohide: 1,
        modestbranding: 0,
        rel: 0,
        showinfo: 0,
        controls: 0,
        disablekb: 1,
        enablejsapi: 0,
        iv_load_policy: 3,
      };

      videos[videos.length] = new window.YT.Player(nodo.id, {
        videoId: nodo.getAttribute("data-video"),
        playerVars: playerDefaults,
        events: {
          onReady: onAutoPlay,
          onStateChange: onFinish,
        },
      });
    });
  }

  /* ------------------------------------------------------------------------
     Tooltips de Bootstrap
     ------------------------------------------------------------------------
     getOrCreateInstance y no `new`: sobre un elemento ya inicializado, `new`
     deja dos instancias peleandose por el mismo nodo y el tooltip empieza a
     quedarse pegado.
     ---------------------------------------------------------------------- */

  function iniciarTooltips(raiz) {
    if (typeof window.bootstrap === "undefined") {
      return;
    }
    buscar(raiz, '[data-bs-toggle="tooltip"]').forEach(function (nodo) {
      window.bootstrap.Tooltip.getOrCreateInstance(nodo);
    });
  }

  /* ------------------------------------------------------------------------
     Formulario de contacto (page/Views/contacto)
     ------------------------------------------------------------------------
     Se envia por fetch y no como POST normal: asi un rechazo del servidor
     (token vencido, correo invalido, limite de envios) se muestra sin recargar
     y sin que el visitante pierda lo que escribio.

     Vive aca y no en un <script> dentro de la vista porque con la navegacion
     htmx el <main> se reemplaza sin recargar el documento: `iniciar()` se
     vuelve a llamar sobre el fragmento nuevo y esto se engancha de nuevo. El
     marcador data-cnt-listo evita que un segundo pase duplique los listeners.
     ---------------------------------------------------------------------- */

  function iniciarContacto(raiz) {
    buscar(raiz, "#cntForm").forEach(function (form) {
      if (form.hasAttribute("data-cnt-listo")) {
        return;
      }
      form.setAttribute("data-cnt-listo", "1");

      // El formulario y el panel de exito son hermanos dentro de .cnt-right:
      // se busca desde ahi y no desde `document`, para no depender de que la
      // pagina anterior ya se haya sacado del DOM.
      const panel = form.closest(".cnt-right") || document;
      const wrap = panel.querySelector("#cntFormWrap");
      const success = panel.querySelector("#cntSuccess");
      const btn = panel.querySelector("#cntSubmitBtn");
      const errorMsg = panel.querySelector("#cntErrorMsg");
      const errorText = panel.querySelector("#cntErrorText");
      const telInput = panel.querySelector("#cntTelefono");

      // El bloque de politicas solo se pinta si el administrador cargo el texto
      // legal, asi que todo lo que sigue puede no existir.
      const checkInput = panel.querySelector("#cntPoliticas");
      const checkError = panel.querySelector("#cntCheckError");
      const overlay = panel.querySelector("#cntModalOverlay");
      const policyBtn = panel.querySelector("#cntPolicyBtn");

      /* --- Telefono: solo digitos --- */
      if (telInput) {
        // El filtro va en `input` y no solo en `keydown` porque pegar con el
        // raton o dictar por voz no pasa por el teclado.
        telInput.addEventListener("input", function () {
          const limpio = this.value.replace(/\D/g, "").slice(0, 10);
          if (this.value !== limpio) {
            this.value = limpio;
          }
        });
      }

      /* --- Modal de politicas --- */
      function cerrarModal() {
        if (!overlay) {
          return;
        }
        overlay.classList.remove("active");
        document.body.style.overflow = "";
      }

      if (overlay && policyBtn) {
        policyBtn.addEventListener("click", function () {
          overlay.classList.add("active");
          // Sin esto la pagina de atras sigue desplazandose bajo el modal.
          document.body.style.overflow = "hidden";
        });

        // Solo si el clic fue en el fondo: e.target === overlay significa que
        // no cayo dentro de la tarjeta blanca.
        overlay.addEventListener("click", function (evento) {
          if (evento.target === overlay) {
            cerrarModal();
          }
        });

        overlay.addEventListener("keydown", function (evento) {
          if (evento.key === "Escape") {
            cerrarModal();
          }
        });

        // El Escape se escucha tambien en el documento porque el foco puede
        // estar fuera del overlay. El listener se quita solo cuando el modal
        // deja el DOM (navegacion htmx), para no acumular uno por pagina.
        const alEscapar = function (evento) {
          if (!document.body.contains(overlay)) {
            document.removeEventListener("keydown", alEscapar);
            return;
          }
          if (evento.key === "Escape" && overlay.classList.contains("active")) {
            cerrarModal();
          }
        };
        document.addEventListener("keydown", alEscapar);

        const cerrarBtn = overlay.querySelector("#cntModalClose");
        if (cerrarBtn) {
          cerrarBtn.addEventListener("click", cerrarModal);
        }

        const aceptarBtn = overlay.querySelector("#cntModalAccept");
        if (aceptarBtn) {
          // Aceptar desde el modal marca el checkbox: leer las politicas y
          // tener que volver a tildar aparte es un paso de mas.
          aceptarBtn.addEventListener("click", function () {
            if (checkInput) {
              checkInput.checked = true;
            }
            if (checkError) {
              checkError.style.display = "none";
            }
            cerrarModal();
          });
        }
      }

      if (checkInput && checkError) {
        checkInput.addEventListener("change", function () {
          if (this.checked) {
            checkError.style.display = "none";
          }
        });
      }

      /* --- Envio --- */
      function mostrarError(texto) {
        if (!errorMsg || !errorText) {
          return;
        }
        // textContent y no innerHTML: el mensaje viene del servidor y no hay
        // ninguna razon para interpretarlo como marcado.
        errorText.textContent = texto;
        errorMsg.classList.add("visible");
      }

      function cargando(activo) {
        if (!btn) {
          return;
        }
        btn.disabled = activo;
        btn.classList.toggle("loading", activo);
      }

      form.addEventListener("submit", function (evento) {
        evento.preventDefault();

        if (checkInput && !checkInput.checked) {
          if (checkError) {
            checkError.style.display = "block";
          }
          checkInput.closest(".cnt-check-row").scrollIntoView({
            behavior: "smooth",
            block: "center",
          });
          return;
        }

        // Las validaciones del navegador son comodidad, no defensa: el
        // controlador vuelve a validar todo. Aca solo sirven para no gastar
        // una peticion cuando el error salta a la vista.
        if (!form.checkValidity()) {
          form.reportValidity();
          return;
        }

        if (errorMsg) {
          errorMsg.classList.remove("visible");
        }
        cargando(true);

        fetch(form.getAttribute("action"), {
          method: "POST",
          headers: { "Content-Type": "application/x-www-form-urlencoded" },
          body: new URLSearchParams(new FormData(form)).toString(),
        })
          .then(function (respuesta) {
            return respuesta.json();
          })
          .then(function (datos) {
            cargando(false);

            if (!datos.ok) {
              mostrarError(
                datos.msg || "Ocurrió un error. Por favor intenta de nuevo.",
              );
              return;
            }

            if (wrap) {
              wrap.style.display = "none";
            }
            if (success) {
              success.style.display = "flex";
              // El display y la transicion no pueden aplicarse en el mismo
              // cuadro: sin este salto el panel aparece de golpe.
              requestAnimationFrame(function () {
                success.classList.add("visible");
              });
            }
          })
          .catch(function () {
            cargando(false);
            mostrarError("Error de conexión. Por favor intenta de nuevo.");
          });
      });
    });
  }

  /* ---------------------------------------------------------------------- */

  /**
   * @param {Element|Document} [raiz] fragmento a inicializar. Por defecto todo
   *        el documento; navegacion.js pasa lo que htmx acaba de insertar.
   */
  function iniciar(raiz) {
    raiz = raiz || document;
    iniciarVideos(raiz);
    iniciarTooltips(raiz);
    iniciarContacto(raiz);

    // Se conserva tal cual estaba, solo acotado a `raiz` y sin repetirse: el
    // desplazamiento real de .carouselsection lo maneja disenios.js.
    if (typeof window.jQuery !== "undefined" && window.jQuery.fn.carousel) {
      buscar(raiz, ".carouselsection").forEach(function (nodo) {
        if (nodo.hasAttribute("data-bs-carousel-listo")) {
          return;
        }
        nodo.setAttribute("data-bs-carousel-listo", "1");
        window.jQuery(nodo).carousel({
          quantity: 4,
          sizes: { 900: 3, 500: 1 },
        });
      });
    }
  }

  window.PageMain = { iniciar: iniciar };

  if (typeof window.jQuery !== "undefined") {
    window.jQuery(function ($) {
      // El header no entra ni sale con la navegacion htmx, asi que sus
      // dropdowns se enganchan una sola vez y no hacen falta en `iniciar`.
      $(".dropdown-toggle").dropdown();
    });
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", function () {
      iniciar(document);
    });
  } else {
    iniciar(document);
  }
})();
