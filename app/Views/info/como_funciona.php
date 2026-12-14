<?php
/** @var array $roles */
$pageTitle = 'Cómo funciona y Roles · HallApp';
$currentPage = 'como-funciona';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <div class="section-head">
      <div>
        <span class="hero-pill" style="margin-bottom:8px;"><span class="dot"></span> GUÍA DEL SISTEMA</span>
        <h2 style="margin:0;">Cómo funciona HallApp y Roles del Sistema</h2>
        <span class="meta">Flujo definido en el SRS v1.0 y roles almacenados en PostgreSQL</span>
      </div>
      <a class="btn btn-primary" href="?page=publicar">+ Reportar objeto</a>
    </div>

    <section class="steps-grid" data-aos="fade-up">
      <div class="panel">
        <span class="step-num">01</span>
        <h3>Publica el objeto</h3>
        <p class="meta">Registra si el objeto fue perdido o encontrado, adjunta una fotografía y apóyate en la sugerencia automática de descripción y categoría.</p>
      </div>
      <div class="panel">
        <span class="step-num">02</span>
        <h3>Busca y filtra</h3>
        <p class="meta">Cualquier persona puede buscar por palabras clave, filtrar por categoría o ver el detalle completo del objeto.</p>
      </div>
      <div class="panel">
        <span class="step-num">03</span>
        <h3>Reclama y verifica</h3>
        <p class="meta">El solicitante envía datos de verificación y el responsable de revisión aprueba o rechaza la entrega.</p>
      </div>
    </section>

    <div class="section-head" style="margin-top:32px;">
      <div>
        <h2>Roles del sistema (SRS Sección 2.3)</h2>
        <span class="meta">Cargados en tiempo real desde la tabla <code>roles</code> de PostgreSQL</span>
      </div>
    </div>

    <section class="roles-grid" data-aos="fade-up">
      <?php foreach ($roles as $rol): ?>
        <article class="panel">
          <span class="pill pill-reclamada"><?= htmlspecialchars($rol['codigo']) ?></span>
          <h3 style="margin:10px 0 6px;"><?= htmlspecialchars($rol['nombre']) ?></h3>
          <p class="meta" style="margin:0;line-height:1.5;"><?= htmlspecialchars($rol['descripcion']) ?></p>
        </article>
      <?php endforeach; ?>
    </section>
  </main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
