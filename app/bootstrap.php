<?php

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

// Duracion de la cookie de consentimiento: se acepta una sola vez y no se
// vuelve a preguntar. Diez años es, en la practica, "para siempre" (es el
// tope que respetan los navegadores).
define('COOKIE_CONSENT_LIFETIME', 10 * 365 * 24 * 60 * 60);

/**
 * La sesion se inicia SIEMPRE, sin importar el consentimiento de cookies.
 *
 * Antes solo se llamaba a session_start() si el visitante habia aceptado las
 * cookies, y eso rompia el administrador entero: sin $_SESSION no hay token
 * CSRF que generar ni comparar, asi que el login fallaba en silencio con el
 * mensaje generico de "ocurrio un error". La cookie de sesion es estrictamente
 * necesaria para que el sitio funcione, que es justamente la categoria que no
 * requiere consentimiento previo; el banner sigue existiendo para el resto.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
  session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax'
  ]);
  session_start();
}

if (isset($_GET['cookie_consent']) && $_GET['cookie_consent'] === 'accept') {
  setcookie('cookie_consent', 'accepted', [
    'expires' => time() + COOKIE_CONSENT_LIFETIME,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax'
  ]);

  $_COOKIE['cookie_consent'] = 'accepted';

  $requestUri = $_SERVER['REQUEST_URI'] ?? '/';
  $currentPath = strtok($requestUri, '?');
  $queryParams = $_GET;
  unset($queryParams['cookie_consent']);
  $queryString = http_build_query($queryParams);

  header('Location: ' . $currentPath . (!empty($queryString) ? '?' . $queryString : ''));
  exit;
}

$cookieConsentAccepted = isset($_COOKIE['cookie_consent']) && $_COOKIE['cookie_consent'] === 'accepted';

define('DS', DIRECTORY_SEPARATOR);
define('ROOT', realpath(dirname(__FILE__)) . DS);
define('FRAMEWORK_PATH', ROOT . '../framework' . DS);
define('APP_PATH', ROOT . '../app' . DS);
define('VIEWS_PATH', APP_PATH . 'View' . DS);
define('LAYOUTS_PATH', APP_PATH . 'layout' . DS);
define('IMAGE_PATH', APP_PATH . "../public/images/");
define('FILE_PATH', APP_PATH . "../public/files/");
define('PUBLIC_PATH', APP_PATH . "../public/");
define('CACHE_PATH', APP_PATH . "../cache/");
define('LOGS_PATH', APP_PATH . "../logs_app/");
// Adjuntos y documentos generados: fuera de public, nunca accesibles por URL.
define('STORAGE_PATH', APP_PATH . "../storage/");
// SECRET_KEY y SECRET_IV se definen en app/config/config.php, una vez que
// $config incorpora los valores reales de config.local.php (no trackeado).
date_default_timezone_set('America/Bogota');

require_once FRAMEWORK_PATH . 'Config/Config.php';
set_include_path(
  implode(
    PATH_SEPARATOR,
    array(
      get_include_path(),
      FRAMEWORK_PATH
    )
  )
);

function framework_autoload($classname)
{
  $ruta = explode('_', $classname);
  if (substr(end($ruta), -10) == 'Controller') {
    $file = strtolower($ruta[0]) . '/Controllers/' . $ruta[1] . '.php';
    if (file_exists(APP_PATH . 'modules/' . $file)) {
      require_once(APP_PATH . 'modules/' . $file);
    }
  } else if (isset($ruta[1]) && $ruta[1] == 'Model') {
    $file = strtolower($ruta[0]) . "/Models/";
    unset($ruta[0]);
    unset($ruta[1]);
    $file = $file . implode("/", $ruta) . '.php';
    if (file_exists(APP_PATH . 'modules/' . $file)) {
      require_once(APP_PATH . 'modules/' . $file);
    }
  } else {
    $file = implode("/", $ruta) . '.php';
    if (file_exists(APP_PATH . '../framework/' . $file)) {
      require_once($file);
    }
  }
}
spl_autoload_register('framework_autoload');

include(APP_PATH . '/../vendor/autoload.php');

/**
 * Entorno de este servidor: 'development', 'staging' o 'production'.
 *
 * Se elige en UN solo lugar: $config['entorno'] en app/config/config.local.php.
 * No se deduce del dominio, porque el encabezado Host lo escribe quien hace la
 * peticion y 'development' habilita el generator, que escribe archivos PHP.
 *
 * Si falta o esta mal escrito la aplicacion se detiene: asumir 'production' en
 * silencio haria que un servidor de pruebas escribiera a personas reales.
 */
function framework_entorno()
{
  $validos = array('development', 'staging', 'production');

  $config = array();
  $archivo = APP_PATH . 'config/config.local.php';
  if (file_exists($archivo)) {
    require $archivo;
  }
  $entorno = isset($config['entorno']) ? $config['entorno'] : '';
  if (in_array($entorno, $validos, true)) {
    return $entorno;
  }

  $aviso = "Falta declarar el entorno de este servidor, o no es válido. En app/config/config.local.php debe ir la línea: "
    . "\$config['entorno'] = '...'; con uno de estos valores: " . implode(', ', $validos) . '.';
  if (PHP_SAPI === 'cli') {
    fwrite(STDERR, $aviso . PHP_EOL);
    exit(1);
  }
  error_log($aviso);
  http_response_code(500);
  header('Content-Type: text/plain; charset=utf-8');
  echo $aviso;
  exit(1);
}
define('APPLICATION_ENV', framework_entorno());

// "Recordar cuenta" en el login del administrador. Guarda unicamente el nombre
// de usuario (nunca la contraseña ni un token de sesion) para precargar el
// formulario.
//
// Queda apagado en desarrollo a proposito: en la maquina local conviven varios
// proyectos con este mismo framework bajo el mismo dominio (localhost), asi que
// la cookie de uno terminaria precargando el usuario equivocado en el otro.
/*
  De que se arma el menu del header.

  Es una decision de como esta construido el sitio, no de contenido, y por eso
  vive aca y no en el administrador: cambiarla reordena la navegacion entera.

    'paginas'  las filas de `paginas` marcadas para el menu, cada una con su
               URL propia (/page/about). Es el comportamiento historico y el
               default de cualquier valor desconocido.
    'anclas'   las secciones marcadas en el administrador de contenidos, como
               ancla al lugar donde ya se pintan (/#nosotros). Un sitio de una
               sola pagina.
    'mixto'    las dos, cada pagina seguida de sus propias secciones. Para un
               sitio que es one-page pero conserva algunas internas.

  Cualquier otro valor se lee como 'paginas' (ver Page_Model_Menu::modo()).
*/
define('MENU_MODO', 'mixto');

define('RECORDAR_CUENTA_ENABLED', APPLICATION_ENV !== 'development');
define('RECORDAR_CUENTA_COOKIE', 'admin_recordar_user');
define('RECORDAR_CUENTA_LIFETIME', 30 * 24 * 60 * 60);

/**
 * Navegacion sin recarga de pestaña en el sitio publico (modulo `page`).
 *
 *   1 → los enlaces internos se piden por fetch con htmx y solo se reemplaza
 *       el <main>. El header, el footer y el <head> no se vuelven a pedir.
 *   0 → navegacion tradicional: cada clic recarga el documento completo.
 *
 * Es un interruptor de proyecto, no de entorno: hay sitios donde esto no
 * aporta o directamente estorba. Casos tipicos para dejarlo en 0:
 *
 * - Paginas que dependen de scripts de terceros que se enganchan a
 *   DOMContentLoaded o al `load` de la ventana (algunos widgets de reservas,
 *   chats, mapas embebidos): sin recarga ese evento no vuelve a dispararse y
 *   el widget queda muerto en la segunda pagina.
 * - Analytics o pixels configurados para contar una vista por carga de
 *   documento. Con navegacion htmx solo veran la primera.
 * - Sitios de una sola pagina real, donde no hay entre que navegar.
 *
 * Apagarlo no requiere tocar ninguna vista: los atributos hx-* que quedan en
 * el HTML son inertes si htmx no se carga.
 */
define('NAVEGACION_SIN_RECARGA', 1);

if (!headers_sent()) {
  $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
  $csp = [
    "default-src 'self'",
    // s.ytimg.com: API de YouTube, la usa main.js para los videos de los
    // diseños de contenido. google/gstatic: reCAPTCHA.
    "script-src 'self' 'unsafe-inline' https://s.ytimg.com https://www.google.com https://www.gstatic.com",
    "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
    "img-src 'self' data:",
    "font-src 'self' data: https://fonts.gstatic.com",
    "connect-src 'self' https://www.google.com",
    "frame-src 'self' https://www.youtube.com https://www.google.com",
    "object-src 'none'",
    "base-uri 'self'",
    "form-action 'self'",
    "frame-ancestors 'self'"
  ];

  if ($isHttps) {
    $csp[] = 'upgrade-insecure-requests';
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
  }

  header('Content-Security-Policy: ' . implode('; ', $csp));
  header('X-Frame-Options: SAMEORIGIN');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: strict-origin-when-cross-origin');
  header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

error_reporting(0);
ini_set('display_errors', 0);

if (APPLICATION_ENV === 'development' && isset($_GET['debug']) && $_GET['debug'] == "1") {
  error_reporting(E_ALL);
  ini_set('display_errors', 1);
}
if (!file_exists(IMAGE_PATH)) {
  mkdir(IMAGE_PATH, 0777, true);
}

if (!file_exists(FILE_PATH)) {
  mkdir(FILE_PATH, 0777, true);
}

// Mostrar una pantalla amigable cuando ocurre un error fatal
register_shutdown_function(function () {
  $error = error_get_last();
  if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
    Log::getInstance()->error($error['message'], [
      'file' => $error['file'],
      'line' => $error['line'],
    ]);

    if (ob_get_length()) {
      @ob_end_clean();
    }
    http_response_code(500);
    $bg = '#ffecec';
    $title = 'Error fatal';

    // El detalle solo se muestra en desarrollo; en los demas queda en el log.
    $showDetails = APPLICATION_ENV === 'development';

    if ($showDetails) {
      $message = $error['message'];
      $file = htmlspecialchars($error['file']);
      $line = (int) $error['line'];
      $details = "<p style='font-family:monospace'>En $file en la línea $line</p>";
    } else {
      $message = 'Ha ocurrido un error interno. Intente nuevamente más tarde.';
      $details = '';
    }


    // Incluir plantilla de error (más moderna) si existe
    $errorTemplate = APP_PATH . 'errors' . DIRECTORY_SEPARATOR . 'fatal.php';
    if (file_exists($errorTemplate)) {
      include $errorTemplate;
    } else {
      // Fallback simple
      $safeMessage = htmlspecialchars($message);
      echo "<!doctype html><html><head><meta charset='utf-8'><title>$title</title></head><body style='background:$bg;color:#000;padding:30px;font-family:Arial,Helvetica,sans-serif;'><h1 style='margin-top:0;'>$title</h1><p>$safeMessage</p>$details</body></html>";
    }
    exit(1);
  }
});
