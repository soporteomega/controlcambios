<?php
// Destino del boton "Ir al inicio": si la URL pertenece al admin volvemos al admin.
$homeUrl = '/';
if (isset($_SERVER['REQUEST_URI']) && strpos($_SERVER['REQUEST_URI'], 'administracion') !== false) {
  $homeUrl = '/administracion';
}
?>
<!doctype html>
<html lang="es">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex">
  <title>Pagina no encontrada</title>
  <style>
    :root {
      --bg: #0b0b0c;
      --surface: #161617;
      --ink: #f4f4f5;
      --muted: #9c9ca3;
      --line: #2a2a2d;
      --accent: #d97706;
      --accent-soft: rgba(217, 119, 6, 0.14);
    }

    * {
      box-sizing: border-box;
    }

    html,
    body {
      height: 100%;
      margin: 0;
    }

    body {
      display: flex;
      flex-direction: column;
      gap: 28px;
      align-items: center;
      justify-content: center;
      background: var(--bg);
      color: var(--ink);
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      padding: 24px;
    }

    .card {
      width: 100%;
      max-width: 460px;
      background: var(--surface);
      border: 1px solid var(--line);
      border-radius: 16px;
      box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
      padding: 40px 36px;
      text-align: center;
    }

    .badge {
      width: 48px;
      height: 48px;
      margin: 0 auto 20px;
      border-radius: 50%;
      background: var(--accent-soft);
      color: var(--accent);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .eyebrow {
      margin: 0;
      font-size: 12px;
      font-weight: 600;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: var(--accent);
    }

    h1 {
      margin: 8px 0 0;
      font-size: 19px;
      font-weight: 600;
      line-height: 1.3;
    }

    p.lead {
      margin: 8px 0 0;
      font-size: 14px;
      line-height: 1.55;
      color: var(--muted);
    }

    a.btn {
      margin-top: 24px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 10px 22px;
      background: var(--ink);
      color: #18181b;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      border-radius: 8px;
      transition: background-color .15s ease, color .15s ease;
    }

    a.btn:hover {
      background: var(--accent);
      color: #18181b;
    }
  </style>
</head>

<body>
  <img src="/skins/page/images/logoopain.svg#svgView(viewBox(27.5,24.5,276,48.5))" width="171" height="30" alt="OPAIN S.A.">
  <div class="card">
    <div class="badge" aria-hidden="true">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round">
        <circle cx="10" cy="10" r="6"></circle>
        <line x1="20" y1="20" x2="14.5" y2="14.5"></line>
      </svg>
    </div>
    <p class="eyebrow">Error 404</p>
    <h1>Página no encontrada</h1>
    <p class="lead">La dirección no existe o fue movida.</p>
    <a class="btn" href="<?php echo htmlspecialchars($homeUrl); ?>">Volver al inicio</a>
  </div>
</body>

</html>
