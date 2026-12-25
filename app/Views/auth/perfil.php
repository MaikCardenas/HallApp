<?php
/** @var array $usuario */
/** @var array $misPublicaciones */
/** @var array $misReclamaciones */
/** @var array $reclamacionesRecibidas */
/** @var string|null $perfilMsg */
/** @var string|null $perfilErr */
$pageTitle = 'Mi Perfil y Bandeja · HallApp';
$currentPage = 'perfil';
require __DIR__ . '/../layouts/header.php';

$partesNombre = preg_split('/\s+/', trim((string)($usuario['nombre'] ?? 'U'))) ?: ['U'];
$iniciales = strtoupper(substr($partesNombre[0], 0, 1) . (isset($partesNombre[1]) ? substr($partesNombre[1], 0, 1) : ''));

$totalPubs = count($misPublicaciones);
$totalActivas = count(array_filter($misPublicaciones, fn(array $p): bool => ($p['estado'] ?? '') === 'activa'));
$totalReclamadas = count(array_filter($misPublicaciones, fn(array $p): bool => ($p['estado'] ?? '') === 'reclamada'));
$totalRecibidas = count($reclamacionesRecibidas);
?>

  <main class="container page-wrap">
    <?php if (!empty($perfilMsg)): ?>
      <div class="alert alert-ok"><?= htmlspecialchars($perfilMsg) ?></div>
    <?php endif; ?>
    <?php if (!empty($perfilErr)): ?>
      <div class="alert alert-err"><?= htmlspecialchars($perfilErr) ?></div>
    <?php endif; ?>

    <!-- Banner principal del perfil -->
    <section class="profile-banner" data-aos="fade-up">
      <div class="profile-identity">
        <div class="profile-avatar"><?= htmlspecialchars($iniciales) ?></div>
        <div>
          <div class="badges-row" style="margin-bottom:6px;">
            <span class="pill pill-reclamada"><?= htmlspecialchars($usuario['rol_nombre']) ?></span>
            <span class="pill pill-encontrado">Cuenta activa</span>
          </div>
          <h2 style="margin:0 0 4px;font-size:1.65rem;">Hola, <?= htmlspecialchars($usuario['nombre']) ?></h2>
          <div class="meta">
            ✉️ <?= htmlspecialchars($usuario['correo']) ?>
            <?= !empty($usuario['telefono']) ? ' · 📱 ' . htmlspecialchars($usuario['telefono']) : ' · Sin teléfono registrado' ?>
          </div>
        </div>
      </div>

      <div class="nav-actions" style="flex-wrap:wrap;">
        <a class="btn btn-primary" href="?page=publicar">+ Reportar objeto</a>
        <a class="btn" href="?page=inicio#catalogo">Explorar catálogo</a>
        <button type="button" class="btn" onclick="togglePanel('panel-editar-perfil')">✏️ Editar perfil</button>
        <button type="button" class="btn" onclick="togglePanel('panel-cambiar-password')">🔒 Contraseña</button>
        <a class="btn" href="?page=logout">Cerrar sesión</a>
      </div>
    </section>

    <!-- Estadísticas del usuario -->
    <section class="profile-stats" data-aos="fade-up" data-aos-delay="80">
      <div class="profile-stat-card">
        <span class="profile-stat-num"><?= $totalPubs ?></span>
        <span class="meta">Objetos reportados</span>
      </div>
      <div class="profile-stat-card">
        <span class="profile-stat-num"><?= $totalActivas ?></span>
        <span class="meta">Publicaciones activas</span>
      </div>
      <div class="profile-stat-card">
        <span class="profile-stat-num"><?= $totalReclamadas ?></span>
        <span class="meta">Objetos recuperados</span>
      </div>
      <div class="profile-stat-card">
        <span class="profile-stat-num"><?= $totalRecibidas ?></span>
        <span class="meta">Mensajes recibidos</span>
      </div>
    </section>

    <!-- Panel desplegable para editar perfil -->
    <section id="panel-editar-perfil" class="panel" style="display:none;margin-bottom:24px;">
      <div class="modal-head">
        <h3>Actualizar mis datos</h3>
        <button type="button" class="btn" onclick="togglePanel('panel-editar-perfil')">✕</button>
      </div>
      <form method="POST" action="?page=perfil" class="form-grid-2">
        <input type="hidden" name="accion" value="actualizar_perfil" />
        <div class="form-group">
          <label for="edit-nombre">Nombre completo</label>
          <input id="edit-nombre" name="nombre" required minlength="3" maxlength="120" value="<?= htmlspecialchars($usuario['nombre']) ?>" />
        </div>
        <div class="form-group">
          <label for="edit-tel">Teléfono de contacto</label>
          <input id="edit-tel" name="telefono" maxlength="30" value="<?= htmlspecialchars($usuario['telefono'] ?? '') ?>" placeholder="3001234567" />
        </div>
        <div style="grid-column:1/-1;">
          <button type="submit" class="btn btn-primary">Guardar cambios</button>
        </div>
      </form>
    </section>

    <!-- Panel desplegable para cambiar contraseña -->
    <section id="panel-cambiar-password" class="panel" style="display:none;margin-bottom:24px;">
      <div class="modal-head">
        <h3>Cambiar mi contraseña</h3>
        <button type="button" class="btn" onclick="togglePanel('panel-cambiar-password')">✕</button>
      </div>
      <form method="POST" action="?page=perfil" class="form-grid-2">
        <input type="hidden" name="accion" value="cambiar_password" />
        <div class="form-group" style="grid-column:1/-1;">
          <label for="pass-actual">Contraseña actual</label>
          <input id="pass-actual" name="password_actual" type="password" required minlength="6" placeholder="••••••••" />
        </div>
        <div class="form-group">
          <label for="pass-nueva">Nueva contraseña (mín. 6 caracteres)</label>
          <input id="pass-nueva" name="password_nueva" type="password" required minlength="6" placeholder="••••••••" />
        </div>
        <div class="form-group">
          <label for="pass-conf">Confirmar nueva contraseña</label>
          <input id="pass-conf" name="password_confirmar" type="password" required minlength="6" placeholder="••••••••" />
        </div>
        <div style="grid-column:1/-1;">
          <button type="submit" class="btn btn-primary">Actualizar contraseña</button>
        </div>
      </form>
    </section>

    <!-- BANDEJA DE ENTRADA PRIVADA TIPO CHAT -->
    <section id="bandeja" class="panel" style="margin-bottom:24px;" data-aos="fade-up" data-aos-delay="100">
      <div class="section-head" style="margin:0 0 14px;">
        <div>
          <span class="hero-pill" style="margin-bottom:6px;"><span class="dot"></span> BANDEJA PRIVADA</span>
          <h3 style="margin:0;">Notificaciones y mensajes sobre tus publicaciones (<?= $totalRecibidas ?>)</h3>
          <span class="meta">Solo tú puedes ver los mensajes que te envían sobre tus objetos reportados</span>
        </div>
      </div>

      <?php if (empty($reclamacionesRecibidas)): ?>
        <div class="empty-box">
          <p class="meta" style="margin:0;">Aún no tienes mensajes en tu bandeja. Cuando alguien encuentre o reclame un objeto tuyo, te llegará aquí.</p>
        </div>
      <?php else: ?>
        <div class="claims-list">
          <?php foreach ($reclamacionesRecibidas as $rec): ?>
            <article class="chat-thread" id="thread-<?= htmlspecialchars($rec['id']) ?>">
              <div class="claim-head">
                <div>
                  <strong>📦 <?= htmlspecialchars($rec['publicacionTitulo']) ?></strong>
                  <span class="pill pill-<?= htmlspecialchars($rec['publicacionTipo']) ?>" style="margin-left:6px;">
                    <?= htmlspecialchars($rec['publicacionTipo']) ?>
                  </span>
                </div>
                <span class="pill pill-<?= $rec['estado'] === 'aprobada' ? 'encontrado' : ($rec['estado'] === 'rechazada' ? 'perdido' : 'reclamada') ?>">
                  <?= htmlspecialchars($rec['estado']) ?>
                </span>
              </div>

              <div class="chat-messages">
                <div class="chat-msg-in">
                  <div class="chat-sender">
                    <strong><?= htmlspecialchars($rec['solicitanteNombre']) ?></strong>
                    <span>· <?= htmlspecialchars($rec['solicitanteContacto']) ?> · <?= htmlspecialchars(substr((string)($rec['fechaCreacion'] ?? ''), 0, 16)) ?></span>
                  </div>
                  <p><?= nl2br(htmlspecialchars($rec['mensaje'])) ?></p>
                </div>

                <?php foreach (($rec['mensajes'] ?? []) as $m): ?>
                  <?php $esMio = ($m['emisorId'] ?? '') === $usuario['id']; ?>
                  <div class="<?= $esMio ? 'chat-msg-out' : 'chat-msg-in' ?>">
                    <div class="chat-sender">
                      <strong><?= $esMio ? 'Tú' : htmlspecialchars($m['emisorNombre']) ?></strong>
                      <span>· <?= htmlspecialchars(substr((string)($m['fechaEnvio'] ?? ''), 0, 16)) ?></span>
                    </div>
                    <p><?= nl2br(htmlspecialchars($m['mensaje'])) ?></p>
                  </div>
                <?php endforeach; ?>
              </div>

              <div class="chat-reply-row">
                <input
                  type="text"
                  id="obs-<?= htmlspecialchars($rec['id']) ?>"
                  maxlength="1000"
                  placeholder="Escribe un mensaje en este chat..."
                />
                <button type="button" class="btn" onclick="enviarMensajeChat('<?= htmlspecialchars($rec['id']) ?>', 'obs-<?= htmlspecialchars($rec['id']) ?>')">Enviar mensaje</button>
                <button type="button" class="btn btn-primary" onclick="gestionarInbox('<?= htmlspecialchars($rec['id']) ?>', 'aprobada')">✓ Aprobar entrega</button>
                <button type="button" class="btn" onclick="gestionarInbox('<?= htmlspecialchars($rec['id']) ?>', 'rechazada')">✕ Rechazar</button>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Mis objetos y mensajes enviados -->
    <section class="detail-grid" data-aos="fade-up" data-aos-delay="140">
      <div class="panel">
        <div class="section-head" style="margin:0 0 14px;">
          <div>
            <h3 style="margin:0;">Mis objetos reportados (<?= $totalPubs ?>)</h3>
            <span class="meta">Los activos aparecen en Explorar; los reclamados pasan a tu historial</span>
          </div>
          <a class="btn btn-primary" href="?page=publicar">+ Nuevo</a>
        </div>

        <?php if (empty($misPublicaciones)): ?>
          <div class="empty-box">
            <p class="meta" style="margin:0 0 12px;">Todavía no has reportado ningún objeto desde tu cuenta.</p>
            <a class="btn btn-primary" href="?page=publicar">+ Reportar mi primer objeto</a>
          </div>
        <?php else: ?>
          <div class="claims-list">
            <?php foreach ($misPublicaciones as $p): ?>
              <div class="profile-item-card">
                <?php if (!empty($p['imagenUrl'])): ?>
                  <img class="profile-thumb" src="<?= htmlspecialchars($p['imagenUrl']) ?>" alt="<?= htmlspecialchars($p['titulo']) ?>" />
                <?php else: ?>
                  <div class="profile-thumb profile-thumb-empty">📦</div>
                <?php endif; ?>
                <div style="flex:1;min-width:0;">
                  <div class="badges-row" style="margin-bottom:4px;">
                    <span class="pill pill-<?= htmlspecialchars($p['tipo']) ?>"><?= htmlspecialchars($p['tipo']) ?></span>
                    <span class="pill pill-reclamada"><?= htmlspecialchars($p['estado']) ?></span>
                    <span class="meta"><?= htmlspecialchars($p['categoriaNombre']) ?></span>
                  </div>
                  <strong style="display:block;margin-bottom:3px;"><?= htmlspecialchars($p['titulo']) ?></strong>
                  <span class="meta">
                    <?= !empty($p['ubicacion']) ? '📍 ' . htmlspecialchars($p['ubicacion']) . ' · ' : '' ?>
                    <?= htmlspecialchars(substr((string)($p['fechaCreacion'] ?? ''), 0, 10)) ?>
                  </span>
                </div>
                <div class="nav-actions" style="flex-shrink:0;">
                  <a class="btn" href="?page=editar&id=<?= urlencode($p['id']) ?>" title="Editar">✏️</a>
                  <a class="btn" href="?page=detalle&id=<?= urlencode($p['id']) ?>">Ver →</a>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="panel">
        <div class="section-head" style="margin:0 0 14px;">
          <div>
            <h3 style="margin:0;">Mensajes que envié (<?= count($misReclamaciones) ?>)</h3>
            <span class="meta">Reclamaciones o avisos que enviaste a otros usuarios</span>
          </div>
        </div>

        <?php if (empty($misReclamaciones)): ?>
          <div class="empty-box">
            <p class="meta" style="margin:0;">No has enviado mensajes a otras publicaciones aún.</p>
          </div>
        <?php else: ?>
          <div class="claims-list">
            <?php foreach ($misReclamaciones as $r): ?>
              <div class="profile-claim-item">
                <div class="claim-head">
                  <strong><?= htmlspecialchars($r['publicacionTitulo']) ?></strong>
                  <span class="pill pill-<?= $r['estado'] === 'aprobada' ? 'encontrado' : ($r['estado'] === 'rechazada' ? 'perdido' : 'reclamada') ?>">
                    <?= htmlspecialchars($r['estado']) ?>
                  </span>
                </div>
                <div class="chat-messages" style="margin-top:8px;">
                  <div class="chat-msg-out">
                    <div class="chat-sender"><strong>Tú</strong> · <?= htmlspecialchars(substr((string)($r['fechaCreacion'] ?? ''), 0, 16)) ?></div>
                    <p><?= nl2br(htmlspecialchars($r['mensaje'])) ?></p>
                  </div>
                  <?php if (empty($r['mensajes']) && !empty($r['observacionRevision'])): ?>
                    <div class="chat-msg-in">
                      <div class="chat-sender"><strong>Respuesta del dueño</strong></div>
                      <p><?= nl2br(htmlspecialchars($r['observacionRevision'])) ?></p>
                    </div>
                  <?php endif; ?>
                  <?php foreach (($r['mensajes'] ?? []) as $m): ?>
                    <?php $esMio = ($m['emisorId'] ?? '') === $usuario['id']; ?>
                    <div class="<?= $esMio ? 'chat-msg-out' : 'chat-msg-in' ?>">
                      <div class="chat-sender">
                        <strong><?= $esMio ? 'Tú' : htmlspecialchars($m['emisorNombre']) ?></strong>
                        <span>· <?= htmlspecialchars(substr((string)($m['fechaEnvio'] ?? ''), 0, 16)) ?></span>
                      </div>
                      <p><?= nl2br(htmlspecialchars($m['mensaje'])) ?></p>
                    </div>
                  <?php endforeach; ?>
                </div>
                <div class="chat-reply-row" style="margin-top:8px;">
                  <input type="text" id="sent-msg-<?= htmlspecialchars($r['id']) ?>" maxlength="1000" placeholder="Responder en el chat..." />
                  <button type="button" class="btn" onclick="enviarMensajeChat('<?= htmlspecialchars($r['id']) ?>', 'sent-msg-<?= htmlspecialchars($r['id']) ?>')">Enviar</button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <script>
    function togglePanel(id) {
      ['panel-editar-perfil', 'panel-cambiar-password'].forEach(pId => {
        const el = document.getElementById(pId);
        if (!el) return;
        el.style.display = (pId === id && el.style.display === 'none') ? 'block' : 'none';
      });
    }

    async function enviarMensajeChat(reclamacionId, inputId) {
      const input = document.getElementById(inputId);
      const mensaje = input ? input.value.trim() : '';
      if (!mensaje) {
        await notifyErr('Mensaje vacío', 'Escribe un mensaje antes de enviar.');
        return;
      }
      const res = await fetch('?action=enviar_mensaje_chat', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ reclamacionId, mensaje })
      });
      const data = await res.json();
      if (!data.ok) {
        await notifyErr('Error', data.error || 'No se pudo enviar el mensaje.');
        return;
      }
      window.location.reload();
    }

    async function gestionarInbox(id, estado) {
      const esAprobar = estado === 'aprobada';
      const titulo = esAprobar ? '¿Aprobar entrega del objeto?' : '¿Rechazar reclamación?';
      const texto = esAprobar ? 'El objeto pasará a estado reclamada y saldrá de Explorar.' : 'La reclamación quedará marcada como rechazada.';
      const ok = window.Swal
        ? (await Swal.fire({ title: titulo, text: texto, icon: 'question', showCancelButton: true, confirmButtonText: 'Sí, confirmar', cancelButtonText: 'Cancelar', confirmButtonColor: esAprobar ? '#4338ca' : '#b91c1c' })).isConfirmed
        : confirm(titulo);
      if (!ok) return;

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
      await notifyOk('Actualizado', 'Se guardó tu respuesta y el estado: ' + estado);
      window.location.reload();
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
