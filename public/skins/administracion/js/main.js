document.addEventListener("DOMContentLoaded", function () {
  const forms = document.querySelectorAll("form");

  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener(
      "submit",
      function (event) {
        // Con novalidate el servidor explica los errores
        if (form.noValidate) {
          return;
        }
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();
        }
        form.classList.add("was-validated");
      },
      false,
    );
  });
});


/* Paleta del editor: los colores de marca (los mismos defaults de :root en
   public/skins/page/css/global.css y de Page_Model_Paleta_Registry) van
   primero, seguidos de grises y basicos para textos y fondos.

   Van como hexadecimales y no como var(--color-acento) a proposito: CKEditor
   necesita un color resoluble para pintar la muestra del desplegable, y el
   valor termina escrito en el HTML que se guarda. Si el editor cambia la
   paleta en /administracion/paleta, estos siguen siendo los de fabrica. */
const COLORES_EDITOR = [
  { color: "#4f46e5", label: "Acento" },
  { color: "#4338ca", label: "Acento oscuro" },
  { color: "#0d6efd", label: "Enlace" },
  { color: "#1f2a37", label: "Texto" },
  { color: "#555555", label: "Texto suave" },
  { color: "#888888", label: "Texto tenue" },
  { color: "#e9ecef", label: "Borde", hasBorder: true },
  { color: "#f8f9fa", label: "Fondo", hasBorder: true },
  { color: "#ffffff", label: "Blanco", hasBorder: true },
  { color: "#000000", label: "Negro" },
];

/* Tamanios de fuente del editor: 1px a 100px, con "default" (tamanio heredado)
   intercalado despues de 16 para dejarlo a mano entre los valores comunes. */
const TAMANIOS_FUENTE_EDITOR = Array.from({ length: 100 }, (_, i) => i + 1);
TAMANIOS_FUENTE_EDITOR.splice(16, 0, "default");

function initRichTextEditors() {
  /* El super-build expone window.CKEDITOR.ClassicEditor; el build clásico expone window.ClassicEditor */
  const EditorClass = (window.CKEDITOR && window.CKEDITOR.ClassicEditor)
    ? window.CKEDITOR.ClassicEditor
    : (window.ClassicEditor || null);
  if (!EditorClass) {
    return;
  }

  const editors = document.querySelectorAll("textarea.tinyeditor");
  if (!editors.length) {
    return;
  }

  function UploadAdapter(loader, form) {
    this.loader = loader;
    this.form = form;
    this.xhr = null;
  }

  UploadAdapter.prototype.upload = function () {
    const _this = this;
    return this.loader.file.then(function (file) {
      return new Promise(function (resolve, reject) {
        _this._initRequest();
        _this._initListeners(resolve, reject, file);
        _this._sendRequest(file);
      });
    });
  };

  UploadAdapter.prototype.abort = function () {
    if (this.xhr) {
      this.xhr.abort();
    }
  };

  UploadAdapter.prototype._initRequest = function () {
    const xhr = (this.xhr = new XMLHttpRequest());
    xhr.open("POST", "/administracion/main/uploadeditorimage", true);
    xhr.responseType = "json";
  };

  UploadAdapter.prototype._initListeners = function (resolve, reject, file) {
    const xhr = this.xhr;
    const genericError = "No se pudo cargar la imagen: " + file.name;

    xhr.addEventListener("error", function () {
      reject(genericError);
    });

    xhr.addEventListener("abort", function () {
      reject();
    });

    xhr.addEventListener("load", function () {
      const response = xhr.response;
      if (!response || response.error) {
        reject(
          response && response.error && response.error.message
            ? response.error.message
            : genericError,
        );
        return;
      }

      resolve({
        default: response.url,
      });
    });
  };

  UploadAdapter.prototype._sendRequest = function (file) {
    const data = new FormData();
    const csrf = this.form ? this.form.querySelector('input[name="csrf"]') : null;
    const csrfSection = this.form
      ? this.form.querySelector('input[name="csrf_section"]')
      : null;

    data.append("upload", file);
    data.append("csrf", csrf ? csrf.value : "");
    data.append("csrf_section", csrfSection ? csrfSection.value : "");

    this.xhr.send(data);
  };

  function UploadAdapterPlugin(form) {
    return function (editor) {
      editor.plugins.get("FileRepository").createUploadAdapter = function (
        loader,
      ) {
        return new UploadAdapter(loader, form);
      };
    };
  }

  /* Claves de localStorage donde se recuerda si el editor quedo con fondo
     oscuro. La version va en el prefijo: las claves v1 se guardaban solo por
     proyecto y campo, sin el registro, y por eso poner un contenido en oscuro
     abria en oscuro todos los demas. _limpiarVistasOscurasViejas() las barre. */
  const PREFIJO_VISTA_OSCURA = "editor-oscuro:";
  const VERSION_VISTA_OSCURA = PREFIJO_VISTA_OSCURA + "v2:";

  /* Una clave por campo Y por registro: proyecto (varios proyectos comparten el
     localhost, o sea el origen y el localStorage), registro (la misma pantalla
     sirve a muchos ids) y campo. Los dos primeros los emite el layout del panel.

     Si falta cualquiera de los tres devuelve null y no se guarda nada: una clave
     a la que le falta el registro es exactamente la que aplicaria el fondo
     oscuro donde no se pidio. El boton sigue andando, solo que sin recordar. */
  function _claveVistaOscura(textarea) {
    const campo = textarea.id || textarea.name;
    const proyecto = window.PROYECTO_EDITOR;
    const registro = window.REGISTRO_EDITOR;
    if (!campo || !proyecto || !registro) {
      return null;
    }
    return VERSION_VISTA_OSCURA + proyecto + ":" + registro + ":" + campo;
  }

  /* Los dos accesos van en try/catch: en modo privado o con las cookies de
     sitio bloqueadas, el solo hecho de tocar localStorage lanza excepcion, y
     sin capturarla se cortaria la creacion del editor. */
  function _leerVistaOscura(textarea) {
    const clave = _claveVistaOscura(textarea);
    if (!clave) {
      return false;
    }
    try {
      return localStorage.getItem(clave) === "1";
    } catch (e) {
      return false;
    }
  }

  /* Al volver a claro se borra la clave en vez de guardar "0": el default es
     claro, asi que lo unico que hace falta anotar es la excepcion. */
  function _guardarVistaOscura(textarea, oscuro) {
    const clave = _claveVistaOscura(textarea);
    if (!clave) {
      return;
    }
    try {
      if (oscuro) {
        localStorage.setItem(clave, "1");
      } else {
        localStorage.removeItem(clave);
      }
    } catch (e) {
      /* modo privado: no se recuerda, pero el boton sigue andando */
    }
  }

  /* Barre las claves de versiones anteriores: las que empiezan con el prefijo
     pero no con la version actual.

     Las claves se juntan primero y se borran despues de recorrer: quitar una
     mientras se itera corre el indice de las que siguen y se saltearia la
     mitad. */
  function _limpiarVistasOscurasViejas() {
    try {
      const viejas = [];
      for (let i = 0; i < localStorage.length; i++) {
        const clave = localStorage.key(i);
        if (
          clave &&
          clave.indexOf(PREFIJO_VISTA_OSCURA) === 0 &&
          clave.indexOf(VERSION_VISTA_OSCURA) !== 0
        ) {
          viejas.push(clave);
        }
      }
      viejas.forEach(function (clave) {
        localStorage.removeItem(clave);
      });
    } catch (e) {
      /* modo privado: no hay nada que limpiar */
    }
  }

  /* Boton de previsualizacion con fondo oscuro: solo alterna una clase CSS
     sobre el area de edicion para poder ver textos claros/blancos. No altera
     el HTML que se guarda ni depende del modo oscuro del panel. */
  function addDarkPreviewToggle(editor, textarea) {
    const wrapper = editor.ui.view.element;
    const toolbar = editor.ui.view.toolbar.element;
    if (!wrapper || !toolbar) {
      return;
    }
    const items = toolbar.querySelector(".ck-toolbar__items") || toolbar;

    const button = document.createElement("button");
    button.type = "button";
    button.className = "ck ck-button ck-off btn-preview-oscuro";
    button.title = "Ver con fondo oscuro";
    /* SVG en linea en vez de Font-Awesome: dentro de la toolbar de CKEditor la
       fuente de iconos no siempre resuelve y se ve como un cuadrado. */
    button.innerHTML =
      '<svg class="ck ck-icon ck-button__icon" viewBox="0 0 24 24" ' +
      'fill="currentColor" aria-hidden="true">' +
      '<path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>' +
      "</svg>";

    function aplicar(isDark) {
      wrapper.classList.toggle("preview-oscuro", isDark);
      button.classList.toggle("ck-on", isDark);
      button.classList.toggle("ck-off", !isDark);
      button.title = isDark ? "Ver con fondo claro" : "Ver con fondo oscuro";
    }

    button.addEventListener("click", function () {
      const isDark = !wrapper.classList.contains("preview-oscuro");
      aplicar(isDark);
      _guardarVistaOscura(textarea, isDark);
    });

    items.appendChild(button);

    /* Se aplica antes de que el editor se vea: asi el que quedo en oscuro
       aparece ya oscuro, sin el parpadeo de pasar por claro primero. */
    if (_leerVistaOscura(textarea)) {
      aplicar(true);
    }
  }

  /* Una sola vez por pantalla, no por editor. Va aca y no mas arriba porque los
     const de las claves son de zona muerta temporal: llamarla antes de que se
     declaren tira ReferenceError. */
  _limpiarVistasOscurasViejas();

  editors.forEach(function (textarea) {
    const form = textarea.closest("form");
    EditorClass.create(textarea, {
      extraPlugins: [UploadAdapterPlugin(form)],
      removePlugins: [
        /* Base64UploadAdapter pisa el UploadAdapter propio y mete las imágenes
           como base64 en el HTML; se quita para forzar la subida a /upload */
        "Base64UploadAdapter",
        "CKBox", "CKFinder", "EasyImage",
        "RealTimeCollaborativeComments", "RealTimeCollaborativeTrackChanges",
        "RealTimeCollaborativeRevisionHistory", "RealTimeCollaborativeEditing",
        "PresenceList", "Comments", "TrackChanges", "TrackChangesData",
        "RevisionHistory", "Pagination", "WProofreader", "MathType",
        "SlashCommand", "Template", "DocumentOutline", "FormatPainter",
        "TableOfContents", "AIAssistant",
        "MultiLevelList", "PasteFromOfficeEnhanced", "CaseChange",
        "ExportPdf", "ExportWord", "ImportWord",
      ],
      toolbar: {
        items: [
          "heading",
          "style",
          "|",
          "bold",
          "italic",
          "link",
          "|",
          "alignment",
          "|",
          "fontSize",
          "fontColor",
          "fontBackgroundColor",
          "|",
          "bulletedList",
          "numberedList",
          "|",
          "insertTable",
          "blockQuote",
          "horizontalLine",
          "mediaEmbed",
          "imageUpload",
          "|",
          "undo",
          "redo",
          "|",
          "sourceEditing",
        ],
      },
      alignment: {
        options: ["left", "center", "right", "justify"],
      },
      /* Por defecto CKEditor mapea heading1 -> h2, heading2 -> h3, etc., asi
         que el h1 no existe en el modelo y un estilo cuyo element sea h1 queda
         siempre deshabilitado. Con este mapeo 1:1, "Titulo 1" genera un h1
         real. */
      heading: {
        options: [
          {
            model: "paragraph",
            title: "Parrafo",
            class: "ck-heading_paragraph",
          },
          {
            model: "heading1",
            view: "h1",
            title: "Titulo 1",
            class: "ck-heading_heading1",
          },
          {
            model: "heading2",
            view: "h2",
            title: "Titulo 2",
            class: "ck-heading_heading2",
          },
          {
            model: "heading3",
            view: "h3",
            title: "Titulo 3",
            class: "ck-heading_heading3",
          },
          {
            model: "heading4",
            view: "h4",
            title: "Titulo 4",
            class: "ck-heading_heading4",
          },
        ],
      },
      fontSize: {
        /* Valores numericos: CKEditor los aplica como style="font-size:Npx"
           en vez de clases (.text-big), asi el tamanio tambien se respeta en
           el sitio publico, que no carga el CSS de contenido de CKEditor.
           El atributo style pasa la lista blanca de Escaper::richText. */
        options: TAMANIOS_FUENTE_EDITOR,
        supportAllValues: true,
      },
      fontColor: {
        colors: COLORES_EDITOR,
        columns: 5,
        documentColors: 6,
      },
      fontBackgroundColor: {
        colors: COLORES_EDITOR,
        columns: 5,
        documentColors: 6,
      },
      style: {
        /* Pesos de fuente: CKEditor 5 no trae un plugin FontWeight, asi que se
           resuelven como clases .peso-N, definidas tanto en el skin del panel
           (para la vista previa dentro del editor) como en el del sitio. */
        definitions: [
          { name: "Peso 300 - Light", element: "span", classes: ["peso-300"] },
          { name: "Peso 400 - Normal", element: "span", classes: ["peso-400"] },
          { name: "Peso 500 - Medium", element: "span", classes: ["peso-500"] },
          { name: "Peso 600 - Semibold", element: "span", classes: ["peso-600"] },
          { name: "Peso 700 - Bold", element: "span", classes: ["peso-700"] },
          { name: "Peso 800 - Extrabold", element: "span", classes: ["peso-800"] },
          { name: "Peso 900 - Black", element: "span", classes: ["peso-900"] },
        ],
      },
      image: {
        toolbar: [
          "imageTextAlternative",
          "imageStyle:inline",
          "imageStyle:block",
          "imageStyle:side",
        ],
      },
      language: "es",
      htmlSupport: {
        allow: [
          { name: "p",          classes: true, attributes: true, styles: true },
          { name: "h1",         classes: true, attributes: true, styles: true },
          { name: "h2",         classes: true, attributes: true, styles: true },
          { name: "h3",         classes: true, attributes: true, styles: true },
          { name: "h4",         classes: true, attributes: true, styles: true },
          { name: "h5",         classes: true, attributes: true, styles: true },
          { name: "h6",         classes: true, attributes: true, styles: true },
          { name: "div",        classes: true, attributes: true, styles: true },
          { name: "span",       classes: true, attributes: true, styles: true },
          { name: "a",          classes: true, attributes: true, styles: true },
          { name: "ul",         classes: true, attributes: true, styles: true },
          { name: "ol",         classes: true, attributes: true, styles: true },
          { name: "li",         classes: true, attributes: true, styles: true },
          { name: "table",      classes: true, attributes: true, styles: true },
          { name: "thead",      classes: true, attributes: true, styles: true },
          { name: "tbody",      classes: true, attributes: true, styles: true },
          { name: "tr",         classes: true, attributes: true, styles: true },
          { name: "td",         classes: true, attributes: true, styles: true },
          { name: "th",         classes: true, attributes: true, styles: true },
          { name: "figure",     classes: true, attributes: true, styles: true },
          { name: "figcaption", classes: true, attributes: true, styles: true },
          { name: "img",        classes: true, attributes: true, styles: true },
          { name: "blockquote", classes: true, attributes: true, styles: true },
          { name: "pre",        classes: true, attributes: true, styles: true },
          { name: "code",       classes: true, attributes: true, styles: true },
          { name: "strong",     classes: true, attributes: true, styles: true },
          { name: "em",         classes: true, attributes: true, styles: true },
          { name: "section",    classes: true, attributes: true, styles: true },
          { name: "article",    classes: true, attributes: true, styles: true },
          { name: "aside",      classes: true, attributes: true, styles: true },
          { name: "header",     classes: true, attributes: true, styles: true },
          { name: "footer",     classes: true, attributes: true, styles: true },
        ],
      },
    }).then(function (editor) {
      addDarkPreviewToggle(editor, textarea);
      editor.model.document.on("change:data", function () {
        textarea.value = editor.getData();
      });
    }).catch(function (error) {
      console.error(error);
    });
  });
}


$(document).ready(function () {
  function closeSidebar() {
    $("#panel-botones").removeClass("open");
    $(".sidebar-backdrop").removeClass("show");
    $("body").removeClass("sidebar-open");
  }

  $(".menu-toggler").on("click", function () {
    const isOpen = $("#panel-botones").toggleClass("open").hasClass("open");
    $(".sidebar-backdrop").toggleClass("show", isOpen);
    $("body").toggleClass("sidebar-open", isOpen);
    $(".nav-brand").toggle(300);
  });

  $(".sidebar-backdrop").on("click", closeSidebar);

  $("#panel-botones").on("click", "a", function () {
    if (window.matchMedia("(max-width: 991.98px)").matches) {
      closeSidebar();
    }
  });
});

/* Tablas del administrador: barra de scroll horizontal duplicada arriba
   de la tabla, para no tener que bajar hasta el final para poder
   desplazarla lateralmente. */
$(document).ready(function () {
  $(".content-table").each(function () {
    const $table = $(this);
    const $topScroll = $('<div class="content-table-scroll-top"><div></div></div>');
    const $topInner = $topScroll.find("div");
    $table.before($topScroll);

    function sync() {
      $topInner.width($table[0].scrollWidth);
      $topScroll.toggle($table[0].scrollWidth > $table[0].clientWidth + 1);
    }

    let syncing = false;

    $topScroll.on("scroll", function () {
      if (syncing) return;
      syncing = true;
      $table.scrollLeft($topScroll.scrollLeft());
      syncing = false;
    });

    $table.on("scroll", function () {
      if (syncing) return;
      syncing = true;
      $topScroll.scrollLeft($table.scrollLeft());
      syncing = false;
    });

    sync();
    $(window).on("resize", sync);
  });
});

$(document).ready(function () {
  $(".deletePolDoc").on("click", function () {
    const id = $(this).attr("data-id");
    $.ajax({
      url: "/administracion/politicas/deletedocument",
      method: "POST",
      data: {
        id: id,
      },
      dataType: "json",
      success: function (data) {
        if (data == "ok") {
          $("#doc_" + id).remove();
        }
      },
    });
  });
  $(function () {
    $("#fecha_tipo_bloqueo").on("change", function () {
      const _val = $(this).val();

      if (_val == "1") {
        $("#fecha_ciudad").show(300);
        $("#fecha_empleado").val("");
        $("#fecha_empleado").hide(300);
      } else if (_val == "2") {
        $("#fecha_empleado").show(300);
        $("#fecha_ciudad").val("");
        $("#fecha_ciudad").hide(300);
      } else if (_val == "3") {
        $("#fecha_empleado").val("");
        $("#fecha_empleado").hide(300);
        $("#fecha_ciudad").val("");
        $("#fecha_ciudad").hide(300);
      }
    });
  });

  /*
    Los plugins de formulario ya no se cargan en todas las pantallas del
    panel: los pide la vista que los usa (ver contenido/manage.php). Por eso
    hay que comprobar que esten antes de llamarlos: en un listado no estan, y
    la llamada tiraria un TypeError que cortaria todo lo que viene despues en
    este archivo.
  */
  if ($.fn.fileinput) {
    $(".file-image").fileinput({
      maxFileSize: 10000,
      previewFileType: "image",
      allowedFileExtensions: ["jpg", "jpeg", "gif", "png", "ico"],
      browseClass: "btn  btn-verde",
      showUpload: false,
      showRemove: false,
      browseIcon: '<i class="fas fa-image"></i> ',
      browseLabel: "Imagen",
      language: "es",
      dropZoneEnabled: false,
    });

    $(".file-document").fileinput({
      maxFileSize: 2048,
      previewFileType: "image",
      browseLabel: "Archivo",
      browseClass: "btn  btn-cafe",
      allowedFileExtensions: ["pdf", "xlsx", "xls", "doc", "docx", "ico"],
      showUpload: false,
      showRemove: false,
      browseIcon: '<i class="fas fa-folder-open"></i> ',
      language: "es",
      dropZoneEnabled: false,
    });

    $(".file-robot").fileinput({
      maxFileSize: 2048,
      previewFileType: "image",
      allowedFileExtensions: ["txt", ".txt"],
      browseClass: "btn btn-success btn-file-robot",
      showUpload: false,
      showRemove: false,
      browseLabel: "Robot",
      browseIcon: '<i class="fas fa-robot"></i> ',
      language: "es",
      dropZoneEnabled: false,
      showPreview: false,
    });

    $(".file-sitemap").fileinput({
      maxFileSize: 2048,
      previewFileType: "image",
      allowedFileExtensions: ["xml", ".xml"],
      browseClass: "btn btn-success btn-file-sitemap",
      showUpload: false,
      showRemove: false,
      browseLabel: "SiteMap",
      browseIcon: '<i class="fas fa-sitemap"></i> ',
      language: "es",
      dropZoneEnabled: false,
      showPreview: false,
    });
  }

  $('[ data-bs-toggle="tooltip"]').tooltip();
  $(".up_table,.down_table").click(function () {
    const row = $(this).parents("tr:first");
    const value = row.find("input").val();
    const content1 = row.find("input").attr("id");
    let content2 = 0;
    if ($(this).is(".up_table")) {
      if (row.prev().find("input").val() > 0) {
        row.find("input").val(row.prev().find("input").val());
        row.prev().find("input").val(value);
        content2 = row.prev().find("input").attr("id");
        row.insertBefore(row.prev());
      }
    } else {
      if (row.next().find("input").val() > 0) {
        row.find("input").val(row.next().find("input").val());
        row.next().find("input").val(value);
        content2 = row.next().find("input").attr("id");
        row.insertAfter(row.next());
      }
    }
    const route = $("#order-route").val();
    const csrf = $("#csrf").val();
    if (route != "") {
      $.post(route, {
        csrf: csrf,
        id1: content1,
        id2: content2,
      });
    }
  });

  $(".selectpagination").change(function () {
    const route = $("#page-route").val();
    const pages = $(this).val();
    $.post(
      route,
      {
        pages: pages,
      },
      function () {
        location.reload();
      },
    );
  });

  // Igual que fileinput: solo lo cargan contenido/manage y pagina/manage,
  // que son las dos vistas con interruptores (.switch-form).
  if ($.fn.bootstrapToggle) {
    $(".switch-form").bootstrapToggle({
      onlabel: "Si",
      offlabel: "No",
      onstyle: "success",
      offstyle: "danger",
    });
  }

  /* --------------------------------------------------------------------
     Opcion del menu del header.

     El bloque solo aplica a los contenedores de nivel raiz (tipos 2 y 3):
     son los unicos que se pintan dentro de un <section id="...">, que es el
     destino del ancla. Fuera de ahi se esconde, y el controlador ademas lo
     guarda apagado, asi que esconderlo no deja nada encendido por detras.

     El texto corto se deshabilita —no se esconde— cuando el check esta
     apagado: sigue a la vista lo que se habia escrito, y quien vuelve a
     encender el check lo recupera.
     -------------------------------------------------------------------- */
  function applyMenuTitulo() {
    const check = document.getElementById("contenido_menu");
    const titulo = document.getElementById("contenido_menu_titulo");
    if (!check || !titulo) {
      return;
    }
    titulo.disabled = !check.checked;
  }

  $("#contenido_menu").on("change", applyMenuTitulo);

  /* --------------------------------------------------------------------
     Ancla de la seccion.

     Es el id del <section> y el destino del enlace, asi que solo admite lo
     que sobrevive intacto a una URL. La misma normalizacion corre en PHP al
     guardar (_slugAncla): esto es comodidad para quien escribe, no la
     defensa — si cambia una, cambiar la otra.

     Se normaliza al salir del campo y no en cada tecla: hacerlo mientras se
     escribe borra el guion que el editor acaba de poner para separar dos
     palabras, antes de que llegue a escribir la segunda.
     -------------------------------------------------------------------- */
  function slugAncla(texto) {
    const acentos = {
      á: "a", à: "a", ä: "a", â: "a", ã: "a", å: "a",
      é: "e", è: "e", ë: "e", ê: "e",
      í: "i", ì: "i", ï: "i", î: "i",
      ó: "o", ò: "o", ö: "o", ô: "o", õ: "o",
      ú: "u", ù: "u", ü: "u", û: "u",
      ñ: "n", ç: "c",
    };
    return String(texto || "")
      .trim()
      .replace(/^#+/, "")
      .toLowerCase()
      .replace(/[áàäâãåéèëêíìïîóòöôõúùüûñç]/g, function (letra) {
        return acentos[letra];
      })
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-+|-+$/g, "")
      .slice(0, 60);
  }

  const ancla = document.getElementById("contenido_ancla");
  if (ancla) {
    // Mientras el editor no la haya tocado, la propone a partir del texto del
    // menu: escribir "Nosotros" arriba y "nosotros" abajo es trabajo que no
    // tiene por que hacer. Apenas la edita, deja de proponerse — sobreescribir
    // lo que alguien escribio a mano es peor que no ayudar.
    let anclaEditada = ancla.value !== "";

    ancla.addEventListener("input", function () {
      anclaEditada = true;
    });
    ancla.addEventListener("blur", function () {
      ancla.value = slugAncla(ancla.value);
    });

    $("#contenido_menu_titulo").on("input", function () {
      if (!anclaEditada) {
        ancla.value = slugAncla(this.value);
      }
    });
  }

  function applyContenidoTipoVisibility(tipoValue) {
    const tipo = parseInt(tipoValue, 10);

    if (!isNaN(tipo) && tipo > 0) {
      $(".no-start").show();
    }

    $(".bloque-menu").toggle(tipo === 2 || tipo === 3);
    applyMenuTitulo();

    if (tipo === 1) {
      // Banner
      $(".no-seccion").hide();
      $(".no-banner").hide();
      $(".no-contenido").hide();
      $(".si-banner").show();
    } else if (tipo === 2 || tipo === 4) {
      // Contenedor / Banner interno
      $(".no-seccion").hide();
      $(".no-banner").hide();
      $(".no-contenido").hide();
      $(".si-seccion").show();
    } else if (tipo === 3) {
      // Contenido simple
      $(".no-seccion").hide();
      $(".no-banner").hide();
      $(".no-contenido").hide();
      $(".si-contenido").show();
    } else if (tipo === 5) {
      // Contenido de contenedor
      $(".no-acordion").hide();
      $(".no-carrousel").hide();
      $(".no-contenido2").hide();
      $(".si-contenido2").show();
    } else if (tipo === 6) {
      // Carrusel de contenedor
      $(".no-contenido2").hide();
      $(".no-acordion").show();
      $(".no-carrousel").hide();
      $(".si-carrousel").show();
    } else if (tipo === 7) {
      // Acordeon
      $(".no-acordion").hide();
      $(".no-contenido2").hide();
      $(".no-carrousel").hide();
      $(".si-acordion").show();
    } else if (tipo === 8) {
      // Slider. Sin esta rama, al elegir Slider quedaban a la vista los
      // bloques del tipo elegido antes (diseño de contenido, borde, imagen)
      // que no aplican a un slider y ademas guardan en los mismos campos.
      $(".no-acordion").hide();
      $(".no-carrousel").hide();
      $(".no-contenido2").hide();
      $(".si-slider").show();
    }
  }

  $("#contenido_tipo").on("change", function () {
    const value = $(this).val();
    applyContenidoTipoVisibility(value);
    aparecercolumna();
    aparecerdisenioslider();
  });

  applyContenidoTipoVisibility($("#contenido_tipo").val());
  aparecercolumna();
  aparecerdisenioslider();
  // Igual que fileinput: solo esta en publicidad/manage y paleta/index.
  if ($.fn.colorpicker) {
    $(".colorpicker")
      .colorpicker({
        onChange: function (e) {
          console.log("entro");
        },
      })
      .on("colorpickerChange colorpickerCreate", function (e) {
        console.log("entro");
        // console.log( e.colorpicker.picker.parents('.input-group'));
        //e.colorpicker.picker.parents('.input-group').find('input').css('background-color', e.value);
      })
      .on("create", function (e) {
        const val = $(this).val();
        $(this).css({
          backgroundColor: $(this).val(),
        });
      })
      .on("change", function (e) {
        const val = $(this).val();
        $(this).css({
          backgroundColor: $(this).val(),
        });
      });
  }

  initRichTextEditors();
});

function aparecercolumna() {
  const id_columna = document.getElementById("contenido_tipo")?.value;
  // 5 = Contenido, 6 = Carrousel, 8 = Slider: los tres ocupan una columna
  // dentro del contenedor, asi que pueden elegir su ancho.
  if (id_columna == "5" || id_columna == "6" || id_columna == "8") {
    $(".no-colum").attr("style", "display:block!important");
  } else {
    $(".no-colum").attr("style", "display:none!important");
  }
}
aparecercolumna();

/**
 * Bloques propios del Slider (tipo 8) y de sus imagenes (tipo 10).
 *
 * El selector de diseño del slider es una lista aparte de la de diseños de
 * contenido: se guardan en la misma columna pero un slider nunca usa un diseño
 * de contenido ni al reves. Los dos grupos de radios tienen names distintos
 * (contenido_disenio y contenido_disenio_slider) y el controlador lee uno u
 * otro segun el tipo; con un name compartido, el navegador solo admite un
 * marcado por grupo y el ultimo checked del documento pisaria al anterior.
 *
 * manage.php imprime el bloque siempre que el padre sea un contenedor —que es
 * donde puede existir un slider— asi que hay que ocultarlo para los demas
 * tipos. Y al reves: los .no-slider son los diseños de contenido.
 */
function aparecerdisenioslider() {
  const tipo = document.getElementById("contenido_tipo")?.value;
  const esSlider = tipo == "8";
  // 10 = cada imagen del slider. No elige diseño (lo define el Slider), pero
  // en el diseño de panel si elige su propio color.
  const esImagenSlider = tipo == "10";

  if (esSlider) {
    $(".si-slider").attr("style", "display:block!important");
    $(".no-slider").attr("style", "display:none!important");
    // Un slider nuevo llega sin diseño elegido: se deja marcado el de
    // columnas, que es como se venian pintando todos.
    if ($("input[name='contenido_disenio_slider']:checked").length === 0) {
      $("input[name='contenido_disenio_slider'][value='1']").prop(
        "checked",
        true,
      );
    }
  } else {
    $(".si-slider").attr("style", "display:none!important");
  }

  // El color va aparte del bloque de diseños: lo usan tanto el Slider (color
  // por defecto del panel, o fondo de la marquesina) como cada imagen (color
  // propio, que le gana al del Slider). Esta funcion corre despues de
  // applyContenidoTipoVisibility, que para el tipo 8 deja el campo oculto por
  // su clase .no-acordion.
  if (esSlider || esImagenSlider) {
    $(".si-slider-color").attr("style", "display:block!important");
  }

  actualizarAyudaDisenio();
}
aparecerdisenioslider();

/**
 * Ayuda contextual del formulario de contenido.
 *
 * Al elegir un diseño se muestra el panel que explica que significa cada campo
 * en ese diseño. Los paneles los genera manage.php desde el registro
 * correspondiente, asi que aca no hay ninguna lista que mantener
 * sincronizada: solo se hace coincidir el value del radio con el data-disenio
 * del panel.
 *
 * Son dos grupos independientes —los diseños de contenido y los de slider— y
 * cada uno tiene su contenedor de paneles, asi que se resuelven por separado:
 * de lo contrario el grupo que no esta en pantalla apagaria los paneles del
 * que si lo esta.
 */
function actualizarAyudaDisenio() {
  const grupos = [
    { campo: "contenido_disenio", contenedor: ".disenio-ayuda" },
    { campo: "contenido_disenio_slider", contenedor: ".disenio-slider-ayuda" },
  ];

  grupos.forEach(function (grupo) {
    const elegido = document.querySelector(
      'input[name="' + grupo.campo + '"]:checked',
    );
    const paneles = document.querySelectorAll(
      grupo.contenedor + " .disenio-ayuda-panel",
    );

    paneles.forEach(function (panel) {
      panel.hidden = !elegido || panel.dataset.disenio !== elegido.value;
    });
  });
}

document.addEventListener("change", function (evento) {
  if (
    evento.target &&
    (evento.target.name === "contenido_disenio" ||
      evento.target.name === "contenido_disenio_slider")
  ) {
    actualizarAyudaDisenio();
  }
});

actualizarAyudaDisenio();

function eliminarImagen(campo, ruta) {
  const csrf = $("#csrf").val();
  const csrf_section = $("#csrf_section").val();
  const id = $("#id").val();
  if (confirm("¿Esta seguro de borrar esta imagen?") == true) {
    $.post(
      ruta,
      {
        id: id,
        csrf: csrf,
        csrf_section: csrf_section,
        campo: campo,
      },
      function (data) {
        if (parseInt(data.elimino) == 1) {
          $("#imagen_" + campo).hide();
        }
      },
    );
  }
  return false;
}

function eliminararchivo(campo, ruta) {
  const csrf = $("#csrf").val();
  const csrf_section = $("#csrf_section").val();
  const id = $("#id").val();
  if (confirm("¿Esta seguro de borrar este Archivo?") == true) {
    $.post(
      ruta,
      {
        id: id,
        csrf: csrf,
        csrf_section: csrf_section,
        campo: campo,
      },
      function (data) {
        if (parseInt(data.elimino) == 1) {
          $("#archivo_" + campo).hide();
        }
      },
    );
  }
  return false;
}
