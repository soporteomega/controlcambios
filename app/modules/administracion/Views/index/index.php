<div class="auth-form-container">
  <div class="auth-form-header">
    <h1 class="auth-title">Bienvenido de vuelta</h1>
    <p class="auth-subtitle">Inicia sesión en tu cuenta para continuar</p>
  </div>

  <form class="auth-form" autocomplete="off" action="/administracion/loginuser" method="post" novalidate>
    <?php if ($this->error_login) { ?>
      <div class="auth-alert auth-alert-error" role="alert">
        <i class="fas fa-exclamation-circle"></i>
        <span><?= $this->e($this->error_login) ?></span>
      </div>
    <?php } ?>

    <div class="auth-form-group">
      <label for="user" class="auth-label">Usuario o Correo</label>
      <input type="text" class="auth-input" id="user" name="user" placeholder="Ingresa tu usuario o correo"
        value="<?= $this->e($this->recordar_user) ?>" autocomplete="username" required aria-label="Usuario o Correo">
    </div>

    <div class="auth-form-group">
      <label for="password" class="auth-label">Contraseña</label>
      <div class="auth-input-password">
        <input type="password" class="auth-input" id="password" name="password" placeholder="Ingresa tu contraseña"
          autocomplete="current-password" required aria-label="Contraseña">
        <button type="button" class="auth-password-toggle" data-target="password" aria-label="Mostrar contraseña"
          aria-pressed="false" title="Mostrar contraseña">
          <i class="fas fa-eye" aria-hidden="true"></i>
        </button>
      </div>
    </div>

    <div class="auth-form-footer">
      <?php if ($this->recordar_habilitado) { ?>
        <label class="auth-remember" for="recordar">
          <input type="checkbox" id="recordar" name="recordar" value="1" <?= $this->recordar_user !== '' ? 'checked' : '' ?>>
          <span>Recordar cuenta</span>
        </label>
      <?php } ?>
      <a href="/administracion/index/olvido" class="auth-link-secondary">¿Olvidaste tu contraseña?</a>
    </div>

    <input type="hidden" id="csrf" name="csrf" value="<?php echo $this->csrf; ?>" />

    <button type="submit" class="auth-button-primary">
      <span>Iniciar sesión</span>
    </button>
  </form>
</div>

<script>
  document.querySelectorAll('.auth-password-toggle').forEach(function (boton) {
    boton.addEventListener('click', function () {
      const input = document.getElementById(boton.dataset.target);
      if (!input) { return; }

      const mostrar = input.type === 'password';
      input.type = mostrar ? 'text' : 'password';

      const texto = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
      boton.setAttribute('aria-pressed', mostrar ? 'true' : 'false');
      boton.setAttribute('aria-label', texto);
      boton.setAttribute('title', texto);

      const icono = boton.querySelector('i');
      if (icono) {
        icono.classList.toggle('fa-eye', !mostrar);
        icono.classList.toggle('fa-eye-slash', mostrar);
      }

      input.focus();
    });
  });
</script>