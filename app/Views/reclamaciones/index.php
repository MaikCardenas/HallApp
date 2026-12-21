<?php
/** @var array $reclamaciones */
$pageTitle = 'Gestión de Reclamaciones · HallApp';
$currentPage = 'reclamaciones';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <div class="section-head">
      <div>
        <span class="hero-pill" style="margin-bottom:8px;"><span class="dot"></span> RESPONSABLE DE REVISIÓN (RF-08)</span>
        <h2 style="margin:0;">Gestión de reclamaciones</h2>
        <span class="meta">Revisa solicitudes recibidas, aprueba entregas o rechaza reclamos inválidos.</span>
      </div>
      <a class="btn" href="?page=inicio">← Volver al catálogo</a>
    </div>

    <?php if (empty($authUser)): ?>
      <div class="alert alert-err">
        Para aprobar, rechazar o cambiar el estado de una reclamación debes <a href="?page=login" style="color:inherit;font-weight:700;">iniciar sesión</a>.
      </div>
    <?php endif; ?>

    <div class="chips-row" style="margin-bottom:18px;">
      <button type="button" class="chip active" onclick="filtrarReclamaciones(this, '')">Todas</button>
      <button type="button" class="chip" onclick="filtrarReclamaciones(this, 'pendiente')">Pendientes</button>
      <button type="button" class="chip" onclick="filtrarReclamaciones(this, 'en_revision')">En revisión</button>
      <button type="button" class="chip" onclick="filtrarReclamaciones(this, 'aprobada')">Aprobadas</button>
      <button type="button" class="chip" onclick="filtrarReclamaciones(this, 'rechazada')">Rechazadas</button>
    </div>

    <div id="lista-reclamaciones" class="claims-list"></div>
  </main>

  <script>
    let todasReclamaciones = <?= json_encode($reclamaciones, JSON_UNESCAPED_UNICODE) ?>;
    let estadoFiltro = '';

    function filtrarReclamaciones(btn, estado) {
      document.querySelectorAll('.chip').forEach(c => c.classList.remove('active'));
      btn.classList.add('active');
      estadoFiltro = estado;
      renderReclamaciones();
    }

    function renderReclamaciones() {
      const cont = document.getElementById('lista-reclamaciones');
      const items = estadoFiltro
        ? todasReclamaciones.filter(r => r.estado === estadoFiltro)
        : todasReclamaciones;

      if (items.length === 0) {
        cont.innerHTML = '<div class="panel"><p class="meta">No hay reclamaciones en este estado.</p></div>';
        return;
      }

      cont.innerHTML = items.map(r => `
        <article class="panel claim-card">
          <div class="claim-head">
            <div>
              <strong>${r.publicacionTitulo}</strong>
              <div class="meta">Solicitante: ${r.solicitanteNombre} · Contacto: ${r.solicitanteContacto}</div>
              ${r.revisorNombre ? `<div class="meta">Revisor: ${r.revisorNombre}</div>` : ''}
            </div>
            <span class="pill pill-${r.estado === 'aprobada' ? 'encontrado' : (r.estado === 'rechazada' ? 'perdido' : 'reclamada')}">
              ${r.estado}
            </span>
          </div>
          <p style="margin:10px 0;line-height:1.5;">${r.mensaje}</p>
          ${r.observacionRevision ? `<div class="alert alert-ok" style="margin:8px 0;"><strong>Observación de revisión:</strong> ${r.observacionRevision}</div>` : ''}
          <div class="form-group" style="margin-top:10px;">
            <input type="text" id="obs-${r.id}" maxlength="500" placeholder="Observación opcional (ej: Verificado con cédula en portería)" value="${r.observacionRevision ? r.observacionRevision.replace(/"/g, '&quot;') : ''}" />
          </div>
          <div class="nav-actions">
            <a class="btn" href="?page=detalle&id=${encodeURIComponent(r.publicacionId)}">Ver objeto</a>
            <button class="btn" onclick="gestionar('${r.id}', 'en_revision')">Marcar en revisión</button>
            <button class="btn btn-primary" onclick="gestionar('${r.id}', 'aprobada')">Aprobar entrega</button>
            <button class="btn" onclick="gestionar('${r.id}', 'rechazada')">Rechazar</button>
          </div>
        </article>
      `).join('');
    }

    async function gestionar(id, estado) {
      const obsInput = document.getElementById('obs-' + id);
      const observacion = obsInput ? obsInput.value : '';
      const res = await fetch('?action=gestionar_reclamacion', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reclamacionId: id, estado, observacion })
      });
      const data = await res.json();
      if (!data.ok) {
        await notifyErr('Error', data.error || 'No se pudo actualizar.');
        return;
      }
      const recRes = await fetch('?action=reclamaciones');
      const recData = await recRes.json();
      todasReclamaciones = recData.reclamaciones || [];
      renderReclamaciones();
      await notifyOk('Estado actualizado', 'La reclamación pasó a estado: ' + estado);
    }

    renderReclamaciones();
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
