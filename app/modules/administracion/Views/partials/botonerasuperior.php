<!-- <div class="infousuario">
	<span ><i class="fas fa-user-tie" aria-hidden="true"></i> Bienvenido(a): <?= $this->e($_SESSION['kt_login_name']) ?></span>
	<a href="/administracion/loginuser/logout" class="enlace-salir">Salir <i class="fas fa-sign-out-alt"></i></a></i>
</div> -->

<div class="header-bx">
  <div class="header-bx-left">
    <!-- <div class="nav-brand">
    </div> -->
    <div class="menu-toggler">
      <i class="fas fa-bars"></i>
    </div>
  </div>
  <div class="header-bx-center">
    <img src="/skins/administracion/images/logo-new.png" alt="">
  </div>
  <div class="header-bx-right">
    <?php
    /*
      Modo claro / oscuro del panel. Es el mismo boton que el del sitio publico
      (mismo data-boton-tema, mismo /skins/tema.js, misma clave de
      localStorage): la eleccion es una por navegador, asi que poner el panel en
      oscuro deja el sitio en oscuro tambien.

      Los colores del panel en modo oscuro no se administran — son los tokens de
      public/skins/administracion/css/global.css, no la paleta del sitio.
    */
    ?>
    <?php
    /*
      Vaciar el cache del sitio publico. Guardar en el panel ya lo vacia solo;
      esto es para cambios hechos fuera del panel (ver cacheController).
      POST con token: un GET lo podria disparar cualquier <img> de otro sitio.
    */
    ?>
    <?php if (Core_Model_Permisos::puede('sitio.administrar')) { ?><form method="post" action="/administracion/cache/vaciar" class="form-boton-cache">
      <input type="hidden" name="csrf" value="<?= $this->e($this->csrfCache) ?>">
      <input type="hidden" name="csrf_section" value="administracion_cache">
      <button type="submit" class="boton-tema boton-cache"
        aria-label="Vaciar cache del sitio" title="Vaciar cache del sitio">
        <i class="fas fa-rotate"></i>
      </button>
    </form><?php } $sinLeer = (new Core_Model_DbTable_Notificacion())->sinLeer(Core_Model_Sesion::usuario()->user_id); ?>
    <?php $zona = '/administracion'; $claseBoton = 'boton-tema'; $iconoBoton = '<i class="fas fa-bell"></i>'; include APP_PATH . 'layout/partials/campana.php'; ?>
    <button type="button" class="boton-tema" data-boton-tema aria-pressed="false"
      aria-label="Cambiar a modo oscuro" title="Cambiar a modo oscuro">
      <i class="fas fa-moon icono-tema icono-tema-oscuro"></i>
      <i class="fas fa-sun icono-tema icono-tema-claro"></i>
    </button>
    <div class="user-info-wrapper">
      <i class="fa-solid fa-user"></i>
      <strong>Bienvenido:</strong>
      <span><?= $this->e(Session::getInstance()->get('kt_login_name')) ?></span>
    </div>
    <div class="logout-wrapper">
      <a href="/administracion/loginuser/logout">
        <i class="fas fa-sign-out-alt"></i>
        <span>Salir</span>
      </a>
    </div>
  </div>
</div>