<?php
$cookieConsentAccepted = isset($_COOKIE['cookie_consent']) && $_COOKIE['cookie_consent'] === 'accepted';

if (!$cookieConsentAccepted):
  $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
  $currentPath = strtok($requestUri, '?');
  $currentQuery = [];

  if (!empty($_SERVER['QUERY_STRING'])) {
    parse_str($_SERVER['QUERY_STRING'], $currentQuery);
  }

  $currentQuery['cookie_consent'] = 'accept';
  $acceptUrl = $currentPath . '?' . http_build_query($currentQuery);
  ?>
  <div id="aviso-navegacion-overlay" role="dialog" aria-modal="true" aria-labelledby="aviso-navegacion-titulo">
    <div class="aviso-navegacion-card">
      <h2 id="aviso-navegacion-titulo">Uso de cookies</h2>
      <p>
        Este sitio utiliza cookies necesarias para operar correctamente y mejorar la experiencia de navegacion.
        Debes aceptar el uso de cookies para continuar.
      </p>
      <!--
        hx-boost="false" a proposito. Aceptar cookies necesita una carga de
        pagina de verdad: el servidor responde con un Location y la navegacion
        htmx solo cambiaria el <main>, dejando este overlay (que vive fuera de
        el) tapando el sitio para siempre.

        El id/clase del bloque evita a proposito las palabras "cookie-consent"
        o "cookie-banner": son justo el patron que buscan los filtros
        cosmeticos genericos que traen activados por defecto varios
        navegadores/extensiones (Brave Shields, listas tipo "Fanboy's
        Cookiemonster"), y esconden el bloque con un "display:none!important"
        de su propia hoja de estilos antes de que el visitante llegue a leerlo
        o aceptar. El contenido sigue diciendo "cookies" para el visitante;
        lo que cambia es el nombre interno del selector.
      -->
      <a class="aviso-navegacion-boton" hx-boost="false"
        href="<?= htmlspecialchars($acceptUrl, ENT_QUOTES, 'UTF-8') ?>">Aceptar cookies</a>
    </div>
  </div>

  <style>
    #aviso-navegacion-overlay {
      position: fixed;
      inset: 0;
      z-index: 2147483647;
      background: rgba(15, 23, 42, 0.78);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 20px;
    }

    #aviso-navegacion-overlay .aviso-navegacion-card {
      width: min(100%, 560px);
      background: #ffffff;
      border-radius: 14px;
      padding: 28px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.3);
      font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
      color: #1f2937;
    }

    #aviso-navegacion-overlay h2 {
      color: inherit;
      margin: 0 0 12px;
      font-size: 1.5rem;
      line-height: 1.2;
    }

    #aviso-navegacion-overlay p {
      margin: 0;
      line-height: 1.55;
      font-size: 1rem;
    }

    #aviso-navegacion-overlay .aviso-navegacion-boton {
      display: inline-block;
      margin-top: 20px;
      background: #111827;
      color: #ffffff;
      text-decoration: none;
      border-radius: 10px;
      padding: 12px 20px;
      font-weight: 600;
    }

    #aviso-navegacion-overlay .aviso-navegacion-boton:hover {
      background: #000000;
    }
  </style>
<?php endif; ?>