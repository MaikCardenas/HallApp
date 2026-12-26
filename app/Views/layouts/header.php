<?php
/** @var string $pageTitle */
/** @var string $currentPage */
$currentPage = $currentPage ?? 'inicio';
$authUser = \App\Config\Auth::user();
$notifPendientes = $authUser ? \App\Models\UsuarioModel::contarPendientesRecibidas($authUser['id']) : 0;
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= htmlspecialchars($pageTitle ?? 'HallApp · Objetos Perdidos y Encontrados') ?></title>
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='g' x1='0' y1='0' x2='1' y2='1'%3E%3Cstop offset='0%25' stop-color='%236366f1'/%3E%3Cstop offset='100%25' stop-color='%234338ca'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='16' fill='url(%23g)'/%3E%3Ccircle cx='29' cy='29' r='13' fill='none' stroke='%23fff' stroke-width='4.5'/%3E%3Cline x1='38.5' y1='38.5' x2='48' y2='48' stroke='%23fff' stroke-width='5' stroke-linecap='round'/%3E%3Cpath d='M29 21c-3.3 0-6 2.6-6 5.9 0 4.4 6 10.6 6 10.6s6-6.2 6-10.6c0-3.3-2.7-5.9-6-5.9z' fill='%23f59e0b'/%3E%3Ccircle cx='29' cy='26.8' r='2' fill='%23fff'/%3E%3C/svg%3E" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/aos@2.3.4/dist/aos.css" />
  <link rel="stylesheet" href="assets/styles.css" />
</head>
<body>
  <div id="particles-bg"></div>
  <div class="orb orb-teal"></div>
  <div class="orb orb-coral"></div>
  <div class="orb orb-sky"></div>

  <header class="navbar">
    <div class="container navbar-inner">
      <a class="brand" href="?page=inicio" aria-label="HallApp Inicio">
        <img class="brand-logo" src="assets/logo-hallapp.jpg" alt="HallApp" />
      </a>

      <nav class="nav-links">
        <a href="?page=inicio#catalogo" class="<?= $currentPage === 'inicio' ? 'active' : '' ?>">Explorar</a>
        <?php if ($authUser): ?>
          <a href="?page=perfil#bandeja" class="<?= $currentPage === 'perfil' ? 'active' : '' ?>">
            Bandeja<?= $notifPendientes > 0 ? " ({$notifPendientes})" : '' ?>
          </a>
        <?php endif; ?>
        <a href="?page=como-funciona" class="<?= $currentPage === 'como-funciona' ? 'active' : '' ?>">Cómo funciona</a>
      </nav>

      <div class="nav-actions">
        <?php if ($authUser): ?>
          <?php $inicialNav = strtoupper(substr(trim((string)$authUser['nombre']), 0, 1)); ?>
          <a class="btn btn-user-pill" href="?page=perfil" title="Ir a mi perfil y bandeja">
            <span class="nav-avatar"><?= htmlspecialchars($inicialNav) ?></span>
            <span><?= htmlspecialchars(explode(' ', $authUser['nombre'])[0]) ?></span>
            <?php if ($notifPendientes > 0): ?>
              <span class="notif-badge"><?= $notifPendientes ?></span>
            <?php endif; ?>
          </a>
          <a class="btn btn-primary btn-cta-glow" href="?page=publicar">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5v14"/><path d="M5 12h14"/></svg>
            <span>Reportar objeto</span>
          </a>
        <?php else: ?>
          <a class="btn" href="?page=login">Iniciar sesión</a>
          <a class="btn btn-primary btn-cta-glow" href="?page=registro">Registrarse</a>
        <?php endif; ?>
        <button type="button" class="btn mobile-menu-btn" aria-label="Abrir menú" onclick="document.getElementById('mobile-nav').classList.toggle('open')">☰</button>
      </div>
    </div>
    <nav id="mobile-nav" class="mobile-nav">
      <a href="?page=inicio#catalogo">Explorar</a>
      <?php if ($authUser): ?>
        <a href="?page=perfil#bandeja">Bandeja<?= $notifPendientes > 0 ? " ({$notifPendientes})" : '' ?></a>
      <?php endif; ?>
      <a href="?page=como-funciona">Cómo funciona</a>
    </nav>
  </header>
