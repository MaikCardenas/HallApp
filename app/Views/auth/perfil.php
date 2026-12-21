<?php
/** @var array $usuario */
/** @var array $misPublicaciones */
/** @var array $misReclamaciones */
$pageTitle = 'Mi Perfil · HallApp';
$currentPage = 'perfil';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <section class="panel" data-aos="fade-up" style="margin-bottom:24px;">
      <div class="section-head" style="margin:0;">
        <div>
          <span class="pill pill-reclamada"><?= htmlspecialchars($usuario['rol_nombre']) ?></span>
          <h2 style="margin:8px 0 4px;">Hola, <?= htmlspecialchars($usuario['nombre']) ?></h2>
          <span class="meta">
            <?= htmlspecialchars($usuario['correo']) ?>
            <?= !empty($usuario['telefono']) ? ' · Tel: ' . htmlspecialchars($usuario['telefono']) : '' ?>
          </span>
        </div>
        <div class="nav-actions">
          <a class="btn btn-primary" href="?page=publicar">+ Reportar objeto</a>
          <a class="btn" href="?page=inicio#catalogo">Ver en Explorar</a>
          <a class="btn" href="?page=logout">Cerrar sesión</a>
        </div>
      </div>
    </section>

    <section class="detail-grid" data-aos="fade-up">
      <div class="panel">
        <h3 style="margin:0 0 12px;">Mis objetos reportados (<?= count($misPublicaciones) ?>)</h3>
        <?php if (empty($misPublicaciones)): ?>
          <p class="meta">Todavía no has reportado ningún objeto desde tu cuenta.</p>
          <a class="btn btn-primary" href="?page=publicar">+ Reportar mi primer objeto</a>
        <?php else: ?>
          <div class="claims-list">
            <?php foreach ($misPublicaciones as $p): ?>
              <a class="card card-link" href="?page=detalle&id=<?= urlencode($p['id']) ?>" style="padding:14px;">
                <div class="badges-row" style="margin-bottom:6px;">
                  <span class="pill pill-<?= htmlspecialchars($p['tipo']) ?>"><?= htmlspecialchars($p['tipo']) ?></span>
                  <span class="pill pill-reclamada"><?= htmlspecialchars($p['estado']) ?></span>
                  <span class="meta"><?= htmlspecialchars($p['categoriaNombre']) ?></span>
                </div>
                <strong><?= htmlspecialchars($p['titulo']) ?></strong>
                <?php if (!empty($p['ubicacion'])): ?>
                  <span class="meta">📍 <?= htmlspecialchars($p['ubicacion']) ?></span>
                <?php endif; ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="panel">
        <h3 style="margin:0 0 12px;">Mis reclamaciones (<?= count($misReclamaciones) ?>)</h3>
        <?php if (empty($misReclamaciones)): ?>
          <p class="meta">No has enviado reclamaciones aún.</p>
        <?php else: ?>
          <div class="claims-list">
            <?php foreach ($misReclamaciones as $r): ?>
              <div style="border:1px solid var(--border);border-radius:14px;padding:12px;">
                <strong><?= htmlspecialchars($r['publicacionTitulo']) ?></strong>
                <div class="meta">Estado: <?= htmlspecialchars($r['estado']) ?></div>
                <p style="margin:6px 0 0;font-size:0.86rem;"><?= htmlspecialchars($r['mensaje']) ?></p>
                <?php if (!empty($r['observacionRevision'])): ?>
                  <div class="alert alert-ok" style="margin:8px 0 0;">
                    <strong>Respuesta de revisión:</strong> <?= htmlspecialchars($r['observacionRevision']) ?>
                  </div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
