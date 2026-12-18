/**
 * Paleta de colores: sincroniza los dos campos de cada color, cambia entre el
 * modo claro y el oscuro, y repinta la vista previa en vivo.
 *
 * Sin jQuery a proposito: esta pantalla no necesita ninguna libreria, asi que
 * tampoco carga el colorpicker (usa el <input type="color"> del navegador).
 *
 * En el DOM hay un panel de campos por modo (.paleta-panel[data-modo]) y los
 * dos viajan en el POST siempre, este visible el que este: las pestañas solo
 * eligen cual se muestra y con cual se pinta la muestra.
 *
 * Los colores derivados (el acento translucido, la sombra del boton, el hover
 * del enlace, la linea tenue, el velo del panel) se calculan igual que en PHP,
 * en Page_Model_Paleta_Registry::_derivados, y como alla dependen del modo: en
 * oscuro el enlace se ACLARA al pasar el mouse en vez de oscurecerse, y los
 * velos llevan mas opacidad. Son las mismas formulas escritas dos veces: si
 * alguna cambia alla, cambiarla aca tambien o la muestra deja de decir la
 * verdad.
 */
(function () {
  "use strict";

  const HEX = /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/;

  // Mismos numeros que _derivados() en PHP, uno por modo.
  const DERIVADOS = {
    claro: {
      acentoLight: 0.1,
      acentoSombra: 0.28,
      acentoBorde: 0.35,
      lineaTenue: 0.08,
      sombra: 0.12,
      aclararEnlace: false,
      factorEnlace: 0.18,
    },
    oscuro: {
      acentoLight: 0.18,
      acentoSombra: 0.4,
      acentoBorde: 0.45,
      lineaTenue: 0.16,
      sombra: 0.55,
      aclararEnlace: true,
      factorEnlace: 0.22,
    },
  };

  function normalizar(valor) {
    valor = String(valor || "").trim();
    if (!HEX.test(valor)) {
      return "";
    }
    // #abc -> #aabbcc, para que el <input type="color"> lo acepte.
    if (valor.length === 4) {
      valor = "#" + valor[1] + valor[1] + valor[2] + valor[2] + valor[3] + valor[3];
    }
    return valor.toLowerCase();
  }

  function aRgb(hex) {
    hex = normalizar(hex) || "#000000";
    return [
      parseInt(hex.substr(1, 2), 16),
      parseInt(hex.substr(3, 2), 16),
      parseInt(hex.substr(5, 2), 16),
    ];
  }

  function rgba(hex, alpha) {
    const c = aRgb(hex);
    return "rgba(" + c[0] + ", " + c[1] + ", " + c[2] + ", " + alpha + ")";
  }

  function aHex(canales) {
    return (
      "#" +
      canales
        .map(function (v) {
          return ("0" + v.toString(16)).slice(-2);
        })
        .join("")
    );
  }

  function oscurecer(hex, factor) {
    return aHex(
      aRgb(hex).map(function (canal) {
        return Math.max(0, Math.round(canal * (1 - factor)));
      })
    );
  }

  function aclarar(hex, factor) {
    return aHex(
      aRgb(hex).map(function (canal) {
        return Math.min(255, Math.round(canal + (255 - canal) * factor));
      })
    );
  }

  document.addEventListener("DOMContentLoaded", function () {
    const form = document.getElementById("form-paleta");
    const preview = document.getElementById("paleta-preview");
    if (!form || !preview) {
      return;
    }

    const etiquetaModo = document.getElementById("paleta-preview-modo");
    const paneles = Array.prototype.slice.call(form.querySelectorAll(".paleta-panel"));
    const tabs = Array.prototype.slice.call(form.querySelectorAll(".paleta-modo-tab"));
    let modoActivo = "claro";

    /**
     * Pinta la muestra con los campos del panel del modo abierto.
     */
    function pintar() {
      const panel = form.querySelector('.paleta-panel[data-modo="' + modoActivo + '"]');
      if (!panel) {
        return;
      }

      const reglas = DERIVADOS[modoActivo] || DERIVADOS.claro;
      const elegido = {};

      Array.prototype.forEach.call(panel.querySelectorAll(".paleta-input"), function (input) {
        const valor = normalizar(input.value) || input.getAttribute("data-defecto");
        preview.style.setProperty(input.getAttribute("data-var"), valor);
        elegido[input.getAttribute("data-clave")] = valor;
      });

      preview.style.setProperty("--color-acento-light", rgba(elegido.acento, reglas.acentoLight));
      preview.style.setProperty("--color-acento-sombra", rgba(elegido.acento, reglas.acentoSombra));
      preview.style.setProperty("--color-acento-borde", rgba(elegido.acento, reglas.acentoBorde));
      preview.style.setProperty(
        "--color-enlace-hover",
        reglas.aclararEnlace
          ? aclarar(elegido.enlace, reglas.factorEnlace)
          : oscurecer(elegido.enlace, reglas.factorEnlace)
      );
      preview.style.setProperty("--color-linea-tenue", rgba(elegido.texto, reglas.lineaTenue));
      preview.style.setProperty("--color-panel-velo", rgba(elegido.fondo_alterno, 0.92));
      preview.style.setProperty("--color-sombra", "rgba(0, 0, 0, " + reglas.sombra + ")");

      // Para que los controles que dibuja el navegador dentro de la muestra
      // (nada hoy, pero la muestra crece) no queden claros sobre fondo oscuro.
      preview.style.setProperty("color-scheme", modoActivo === "oscuro" ? "dark" : "light");
    }

    function activarModo(modo) {
      modoActivo = modo;

      paneles.forEach(function (panel) {
        panel.hidden = panel.getAttribute("data-modo") !== modo;
      });

      tabs.forEach(function (tab) {
        const esActivo = tab.getAttribute("data-modo") === modo;
        tab.classList.toggle("activo", esActivo);
        tab.setAttribute("aria-selected", esActivo ? "true" : "false");
      });

      if (etiquetaModo) {
        const tab = form.querySelector('.paleta-modo-tab[data-modo="' + modo + '"]');
        etiquetaModo.textContent = tab ? tab.textContent.trim() : modo;
      }

      pintar();
    }

    tabs.forEach(function (tab) {
      tab.addEventListener("click", function () {
        activarModo(tab.getAttribute("data-modo"));
      });
    });

    Array.prototype.forEach.call(form.querySelectorAll(".paleta-input"), function (input) {
      const grupo = input.closest(".input-group");
      const swatch = grupo ? grupo.querySelector(".paleta-swatch") : null;
      const reset = grupo ? grupo.querySelector(".paleta-reset") : null;

      // Del selector del sistema al campo de texto.
      if (swatch) {
        swatch.addEventListener("input", function () {
          input.value = swatch.value;
          pintar();
        });
      }

      // Y del campo de texto al selector, pero solo cuando lo tipeado ya es un
      // hexadecimal completo: si no, escribir "#4f4" a medias moveria la rueda
      // a un color que el usuario no pidio.
      input.addEventListener("input", function () {
        const valor = normalizar(input.value);
        if (valor && swatch) {
          swatch.value = valor;
        }
        pintar();
      });

      // Al salir del campo se deja escrito lo que de verdad se va a guardar:
      // un valor invalido vuelve al color por defecto, que es lo que haria el
      // modelo al recibirlo.
      input.addEventListener("blur", function () {
        input.value = normalizar(input.value) || input.getAttribute("data-defecto");
        if (swatch) {
          swatch.value = input.value;
        }
        pintar();
      });

      if (reset) {
        reset.addEventListener("click", function () {
          input.value = input.getAttribute("data-defecto");
          if (swatch) {
            swatch.value = input.value;
          }
          pintar();
        });
      }
    });

    // "Restaurar" borra todo lo guardado, asi que se pregunta antes. Borra los
    // dos modos, no solo el que se esta viendo: por eso lo dice el texto.
    const restaurar = document.getElementById("paleta-restaurar");
    if (restaurar) {
      restaurar.addEventListener("click", function () {
        if (!window.confirm("Se van a descartar todos los colores cargados, en los dos modos, y el sitio vuelve a los originales. Continuar?")) {
          return;
        }
        document.getElementById("accion").value = "restaurar";
        form.submit();
      });
    }

    activarModo(modoActivo);
  });
})();
