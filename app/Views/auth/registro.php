<?php
/** @var string|null $error */
$pageTitle = 'Crear cuenta · HallApp';
$currentPage = 'registro';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <section class="panel auth-panel" data-aos="fade-up">
      <span class="hero-pill" style="margin-bottom:10px;"><span class="dot"></span> REGISTRO DE USUARIO</span>
      <h2 style="margin:0 0 6px;">Crear tu perfil en HallApp</h2>
      <p class="meta" style="margin:0 0 18px;">Regístrate para reportar objetos perdidos o encontrados y hacer seguimiento.</p>

      <?php if (!empty($error)): ?>
        <div class="alert alert-err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="?page=registro">
        <div class="form-group">
          <label for="reg-nombre">Nombre completo</label>
          <input id="reg-nombre" name="nombre" required minlength="3" maxlength="120" placeholder="Ej: Maik Cárdenas" />
        </div>
        <div class="form-group">
          <label for="reg-correo">Correo electrónico</label>
          <input id="reg-correo" name="correo" type="email" required maxlength="150" placeholder="maik@correo.com" />
        </div>
        <div class="form-group">
          <label for="reg-tel">Teléfono (opcional)</label>
          <input id="reg-tel" name="telefono" maxlength="30" placeholder="3001234567" />
        </div>
        <div class="form-group">
          <label for="reg-pass">Contraseña (mínimo 6 caracteres)</label>
          <input id="reg-pass" name="password" type="password" required minlength="6" placeholder="••••••••" />
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Crear cuenta y entrar</button>
      </form>

      <p class="meta" style="margin:16px 0 0;text-align:center;">
        ¿Ya tienes cuenta? <a href="?page=login" style="color:var(--teal);font-weight:700;">Inicia sesión</a>
      </p>
    </section>
  </main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
