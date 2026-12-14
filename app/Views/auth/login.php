<?php
/** @var string|null $error */
/** @var string|null $info */
$pageTitle = 'Iniciar sesión · HallApp';
$currentPage = 'login';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <section class="panel auth-panel" data-aos="fade-up">
      <span class="hero-pill" style="margin-bottom:10px;"><span class="dot"></span> ACCESO A TU CUENTA</span>
      <h2 style="margin:0 0 6px;">Iniciar sesión</h2>
      <p class="meta" style="margin:0 0 18px;">Ingresa con tu correo y contraseña para reportar objetos y ver tu historial.</p>

      <?php if (!empty($info)): ?>
        <div class="alert alert-ok"><?= htmlspecialchars($info) ?></div>
      <?php endif; ?>
      <?php if (!empty($error)): ?>
        <div class="alert alert-err"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="POST" action="?page=login">
        <div class="form-group">
          <label for="login-correo">Correo electrónico</label>
          <input id="login-correo" name="correo" type="email" required placeholder="tu@correo.com" />
        </div>
        <div class="form-group">
          <label for="login-pass">Contraseña</label>
          <input id="login-pass" name="password" type="password" required minlength="6" placeholder="••••••••" />
        </div>
        <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Entrar a mi cuenta</button>
      </form>

      <p class="meta" style="margin:16px 0 0;text-align:center;">
        ¿Aún no tienes cuenta? <a href="?page=registro" style="color:var(--teal);font-weight:700;">Regístrate aquí</a>
      </p>
    </section>
  </main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
