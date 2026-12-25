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

          <?php
            $pubNombre = (string)($publicacion['publicadorNombre'] ?? 'Usuario HallApp');
            $pubInicial = strtoupper(substr(trim($pubNombre), 0, 1));
          ?>
          <div class="publisher-row" style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;">
            <div style="display:flex;align-items:center;gap:10px;">
              <span class="nav-avatar"><?= htmlspecialchars($pubInicial) ?></span>
              <div>
                <span class="meta" style="display:block;font-size:0.75rem;">Publicado por</span>
                <strong style="font-size:0.92rem;"><?= htmlspecialchars($pubNombre) ?></strong>
              </div>
            </div>
            <button type="button" class="btn" onclick="compartirPublicacion('<?= htmlspecialchars(addslashes($publicacion['titulo'])) ?>')">
              🔗 Compartir enlace
            </button>
          </div>

          <?php if (!empty($publicacion['imagenUrl'])): ?>
            <img class="detail-img" src="<?= htmlspecialchars($publicacion['imagenUrl']) ?>" alt="<?= htmlspecialchars($publicacion['titulo']) ?>" />
          <?php else: ?>
            <div class="card-placeholder" style="border-radius:14px;margin-bottom:16px;">Sin imagen adjunta</div>
          <?php endif; ?>

          <p style="line-height:1.65;margin:14px 0;"><?= nl2br(htmlspecialchars($publicacion['descripcion'])) ?></p>

          <div class="detail-meta-box">
            <?php if (!empty($publicacion['ciudad'])): ?>
              <div><strong>Ciudad:</strong> <?= htmlspecialchars($publicacion['ciudad']) ?></div>
            <?php endif; ?>
            <?php if (!empty($publicacion['barrio'])): ?>
              <div><strong>Barrio / Sector:</strong> <?= htmlspecialchars($publicacion['barrio']) ?></div>
            <?php endif; ?>
            <?php if (!empty($publicacion['ubicacion'])): ?>
              <div><strong>Lugar específico:</strong> <?= htmlspecialchars($publicacion['ubicacion']) ?></div>
            <?php endif; ?>
            <div><strong>Fecha de reporte:</strong> <?= htmlspecialchars(substr((string)($publicacion['fechaCreacion'] ?? ''), 0, 10)) ?></div>
          </div>
        </article>

        <aside class="panel">
          <?php
            $esDuenio = $authUser && !empty($publicacion['usuarioId']) && $authUser['id'] === $publicacion['usuarioId'];
          ?>
          <?php if (!$authUser): ?>
            <h3 style="margin:0 0 8px;">¿Es tuyo o lo encontraste?</h3>
            <p class="meta" style="margin:0 0 16px;">Para escribirle al publicador o presentar una reclamación, primero debes iniciar sesión con tu cuenta.</p>
            <div class="nav-actions" style="flex-direction:column;align-items:stretch;">
              <a class="btn btn-primary" href="?page=login&msg=auth" style="justify-content:center;">Iniciar sesión</a>
              <a class="btn" href="?page=registro" style="justify-content:center;">Crear cuenta</a>
            </div>
          <?php elseif ($esDuenio): ?>
            <h3 style="margin:0 0 8px;">Tu publicación</h3>
            <p class="meta" style="margin:0 0 16px;">Esta publicación fue registrada desde tu cuenta. Puedes editarla, cerrarla si ya se resolvió o revisar tus mensajes.</p>
            <div class="nav-actions" style="flex-direction:column;align-items:stretch;">
              <a class="btn btn-primary" href="?page=perfil#bandeja" style="justify-content:center;">Ir a mi Bandeja</a>
              <a class="btn" href="?page=editar&id=<?= urlencode($publicacion['id']) ?>" style="justify-content:center;">✏️ Editar publicación</a>
              <?php if (($publicacion['estado'] ?? '') === 'activa'): ?>
                <button type="button" class="btn" onclick="cerrarPublicacion('<?= htmlspecialchars($publicacion['id']) ?>')" style="justify-content:center;">✓ Marcar como resuelta / cerrar</button>
              <?php endif; ?>
              <button type="button" class="btn btn-danger-soft" onclick="eliminarPublicacion('<?= htmlspecialchars($publicacion['id']) ?>')" style="justify-content:center;">🗑️ Eliminar publicación</button>
            </div>
          <?php elseif (($publicacion['estado'] ?? '') === 'reclamada'): ?>
            <h3 style="margin:0 0 8px;">Objeto reclamado</h3>
            <div class="alert alert-ok">Este objeto ya fue marcado como reclamado y entregado.</div>
          <?php else: ?>
            <h3 style="margin:0 0 6px;">Presentar reclamación</h3>
            <p class="meta" style="margin:0 0 16px;">Si este objeto es tuyo o tienes información para entregarlo, registra tu solicitud.</p>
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
    const recPubId = document.getElementById('rec-pub-id')?.value || '';
    const recMsgEl = document.getElementById('rec-mensaje');
    const REC_DRAFT_KEY = 'hallapp_borrador_rec_' + recPubId;
    if (recMsgEl && recPubId) {
      const savedMsg = localStorage.getItem(REC_DRAFT_KEY);
      if (savedMsg) recMsgEl.value = savedMsg;
      recMsgEl.addEventListener('input', () => localStorage.setItem(REC_DRAFT_KEY, recMsgEl.value));
    }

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
      localStorage.removeItem(REC_DRAFT_KEY);
      e.target.reset();
      document.getElementById('rec-alert').innerHTML = '<div class="alert alert-ok">Reclamación enviada. Quedó en estado pendiente de revisión.</div>';
      await notifyOk('¡Reclamación enviada!', 'El responsable de revisión evaluará tu solicitud.');
    }

    async function cerrarPublicacion(id) {
      const ok = window.Swal
        ? (await Swal.fire({ title: '¿Marcar como resuelta?', text: 'Dejará de aparecer en Explorar.', icon: 'question', showCancelButton: true, confirmButtonText: 'Sí, cerrar', cancelButtonText: 'Cancelar', confirmButtonColor: '#4338ca' })).isConfirmed
        : confirm('¿Marcar esta publicación como resuelta?');
      if (!ok) return;
      const res = await fetch('/?action=cerrar_publicacion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, estado: 'cerrada' })
      });
      const data = await res.json();
      if (!data.ok) { await notifyErr('Error', data.error || 'No se pudo cerrar.'); return; }
      await notifyOk('Publicación cerrada', 'Ya salió del catálogo de Explorar.');
      window.location.reload();
    }

    async function eliminarPublicacion(id) {
      const ok = window.Swal
        ? (await Swal.fire({ title: '¿Eliminar publicación?', text: 'Esta acción no se puede deshacer.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#b91c1c' })).isConfirmed
        : confirm('¿Eliminar esta publicación permanentemente?');
      if (!ok) return;
      const res = await fetch('/?action=eliminar_publicacion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id })
      });
      const data = await res.json();
      if (!data.ok) { await notifyErr('Error', data.error || 'No se pudo eliminar.'); return; }
      await notifyOk('Eliminada', 'La publicación fue eliminada.');
      window.location.href = '?page=perfil';
    }

    async function compartirPublicacion(titulo) {
      const url = window.location.href;
      if (navigator.share) {
        try {
          await navigator.share({ title: 'HallApp: ' + titulo, url });
          return;
        } catch {}
      }
      if (navigator.clipboard) {
        await navigator.clipboard.writeText(url);
        await notifyOk('¡Enlace copiado!', 'Ya puedes pegarlo y compartirlo por WhatsApp o redes.');
      } else {
        prompt('Copia este enlace para compartir:', url);
      }
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
