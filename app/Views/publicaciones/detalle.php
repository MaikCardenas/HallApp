<?php
/** @var array|null $publicacion */
/** @var string $categoriaNombre */
$pageTitle = ($publicacion ? $publicacion['titulo'] : 'Objeto no encontrado') . ' · HallApp';
$currentPage = 'inicio';
require __DIR__ . '/../layouts/header.php';
$prefillNombre = $authUser['nombre'] ?? '';
$prefillContacto = $authUser['correo'] ?? ($authUser['telefono'] ?? '');
?>

  <main class="container page-wrap">
    <div class="breadcrumb">
      <a href="?page=inicio#catalogo">← Volver al catálogo</a>
    </div>

    <?php if (!$publicacion): ?>
      <section class="panel">
        <h2>Publicación no encontrada</h2>
        <p class="meta">El objeto solicitado no existe o fue retirado.</p>
        <a class="btn btn-primary" href="?page=inicio">Ir al inicio</a>
      </section>
    <?php else: ?>
      <section class="detail-grid" data-aos="fade-up">
        <article class="panel">
          <div class="badges-row" style="margin-bottom:12px;">
            <span class="pill pill-<?= htmlspecialchars($publicacion['tipo']) ?>">
              <?= htmlspecialchars($publicacion['tipo']) ?>
            </span>
            <?php if (($publicacion['estado'] ?? '') === 'reclamada'): ?>
              <span class="pill pill-reclamada">Reclamada</span>
            <?php else: ?>
              <span class="pill pill-encontrado">Activa</span>
            <?php endif; ?>
            <span class="meta"><?= htmlspecialchars($categoriaNombre) ?></span>
          </div>

          <h2 style="margin:0 0 12px;"><?= htmlspecialchars($publicacion['titulo']) ?></h2>

          <?php if (!empty($publicacion['imagenUrl'])): ?>
            <img class="detail-img" src="<?= htmlspecialchars($publicacion['imagenUrl']) ?>" alt="<?= htmlspecialchars($publicacion['titulo']) ?>" />
          <?php else: ?>
            <div class="card-placeholder" style="border-radius:14px;margin-bottom:16px;">Sin imagen adjunta</div>
          <?php endif; ?>

          <p style="line-height:1.65;margin:14px 0;"><?= nl2br(htmlspecialchars($publicacion['descripcion'])) ?></p>

          <div class="detail-meta-box">
            <?php if (!empty($publicacion['ubicacion'])): ?>
              <div><strong>Ubicación:</strong> <?= htmlspecialchars($publicacion['ubicacion']) ?></div>
            <?php endif; ?>
            <div><strong>Fecha de reporte:</strong> <?= htmlspecialchars(substr((string)($publicacion['fechaCreacion'] ?? ''), 0, 10)) ?></div>
          </div>
        </article>

        <aside class="panel">
          <h3 style="margin:0 0 6px;">Presentar reclamación</h3>
          <p class="meta" style="margin:0 0 16px;">Si este objeto es tuyo o tienes información para entregarlo, registra tu solicitud.</p>

          <?php if (($publicacion['estado'] ?? '') === 'reclamada'): ?>
            <div class="alert alert-ok">Este objeto ya fue marcado como reclamado y entregado.</div>
          <?php else: ?>
            <div id="rec-alert"></div>
            <form onsubmit="enviarReclamacion(event)">
              <input type="hidden" id="rec-pub-id" value="<?= htmlspecialchars($publicacion['id']) ?>" />
              <div class="form-group">
                <label for="rec-nombre">Tu nombre completo</label>
                <input id="rec-nombre" required minlength="2" maxlength="100" value="<?= htmlspecialchars($prefillNombre) ?>" placeholder="Ej: María Fernanda Gómez" />
              </div>
              <div class="form-group">
                <label for="rec-contacto">Correo o teléfono de contacto</label>
                <input id="rec-contacto" required minlength="5" maxlength="120" value="<?= htmlspecialchars($prefillContacto) ?>" placeholder="Ej: maria@correo.com o 3001234567" />
              </div>
              <div class="form-group">
                <label for="rec-mensaje">Detalles que confirmen pertenencia</label>
                <textarea id="rec-mensaje" required minlength="10" maxlength="1000" rows="4" placeholder="Describe contenido, marca, número de serie o seña particular..."></textarea>
              </div>
              <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;">Enviar reclamación</button>
            </form>
          <?php endif; ?>
        </aside>
      </section>
    <?php endif; ?>
  </main>

  <script>
    async function enviarReclamacion(e) {
      e.preventDefault();
      const payload = {
        publicacionId: document.getElementById('rec-pub-id').value,
        solicitanteNombre: document.getElementById('rec-nombre').value,
        solicitanteContacto: document.getElementById('rec-contacto').value,
        mensaje: document.getElementById('rec-mensaje').value,
      };
      const res = await fetch('?action=crear_reclamacion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!data.ok) {
        document.getElementById('rec-alert').innerHTML = `<div class="alert alert-err">${data.error}</div>`;
        return;
      }
      e.target.reset();
      document.getElementById('rec-alert').innerHTML = '<div class="alert alert-ok">Reclamación enviada. Quedó en estado pendiente de revisión.</div>';
      await notifyOk('¡Reclamación enviada!', 'El responsable de revisión evaluará tu solicitud.');
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
