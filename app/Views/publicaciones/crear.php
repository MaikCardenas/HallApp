<?php
/** @var array $categorias */
$pageTitle = 'Publicar objeto · HallApp';
$currentPage = 'publicar';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <div class="breadcrumb">
      <a href="?page=inicio">← Volver al catálogo</a>
    </div>

    <section class="panel form-panel" data-aos="fade-up">
      <div class="panel-head">
        <div>
          <span class="hero-pill" style="margin-bottom:8px;"><span class="dot"></span> MÓDULO DE PUBLICACIONES</span>
          <h2 style="margin:0;">Publicar objeto perdido o encontrado</h2>
          <p class="meta" style="margin:6px 0 0;">Completa los datos básicos del objeto. Puedes usar la asistencia automática para redactar la descripción y sugerir categoría.</p>
        </div>
      </div>

      <div id="pub-alert"></div>

      <form id="form-publicar" onsubmit="enviarPublicacion(event)">
        <div class="form-grid-2">
          <div class="form-group">
            <label for="pub-tipo">Tipo de reporte</label>
            <select name="tipo" id="pub-tipo">
              <option value="perdido">Perdido</option>
              <option value="encontrado">Encontrado</option>
            </select>
          </div>
          <div class="form-group">
            <label for="pub-categoria">Categoría</label>
            <select name="categoriaId" id="pub-categoria">
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="pub-titulo">Título del objeto</label>
          <input name="titulo" id="pub-titulo" required minlength="3" maxlength="120" placeholder="Ej: Billetera negra de cuero con documentos" />
        </div>

        <div class="form-group">
          <label for="pub-ubicacion">Ubicación aproximada (opcional)</label>
          <input name="ubicacion" id="pub-ubicacion" maxlength="200" placeholder="Ej: Biblioteca, segundo piso" />
        </div>

        <div class="ai-box">
          <div>
            <strong>✦ Asistencia inteligente (RF-09 / RF-10)</strong>
            <div class="meta">Genera una descripción sugerida y selecciona la categoría automáticamente.</div>
          </div>
          <button type="button" class="btn" id="btn-ia" onclick="sugerirIA(this)">Sugerir con IA</button>
        </div>

        <div class="form-group">
          <label for="pub-descripcion">Descripción</label>
          <textarea name="descripcion" id="pub-descripcion" required minlength="10" maxlength="1500" rows="4" placeholder="Describe color, marca, señas particulares o detalles relevantes..."></textarea>
        </div>

        <div class="form-group">
          <label for="pub-imagen">Imagen del objeto (JPG, PNG o WEBP, máx. 5 MB)</label>
          <input type="file" name="imagen" id="pub-imagen" accept="image/jpeg,image/png,image/webp" onchange="previsualizarImagen(this)" />
          <img id="img-preview" class="img-preview" alt="Vista previa" style="display:none;" />
        </div>

        <div class="nav-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary" id="btn-guardar">Guardar publicación</button>
          <a class="btn" href="?page=inicio">Cancelar</a>
        </div>
      </form>
    </section>
  </main>

  <script>
    function previsualizarImagen(input) {
      const preview = document.getElementById('img-preview');
      const file = input.files && input.files[0];
      if (!file) {
        preview.style.display = 'none';
        return;
      }
      const reader = new FileReader();
      reader.onload = e => {
        preview.src = e.target.result;
        preview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    }

    async function sugerirIA(btn) {
      const titulo = document.getElementById('pub-titulo').value;
      const ubicacion = document.getElementById('pub-ubicacion').value;
      const tipo = document.getElementById('pub-tipo').value;
      const alertBox = document.getElementById('pub-alert');
      btn.disabled = true;
      btn.textContent = 'Pensando...';
      try {
        const res = await fetch('/?action=sugerir_ia', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ titulo, ubicacion, tipo })
        });
        const data = await res.json();
        if (!data.ok) {
          alertBox.innerHTML = `<div class="alert alert-err">${data.error}</div>`;
          return;
        }
        const origenLabel = data.origen === 'ia' ? 'Gemini IA' : 'asistente local';
        alertBox.innerHTML = `<div class="alert alert-ok">Sugerencia generada con ${origenLabel}. Puedes editarla antes de guardar.</div>`;
        document.getElementById('pub-categoria').value = data.categoriaIdSugerida;
        document.getElementById('pub-descripcion').value = data.descripcionSugerida;
      } catch (err) {
        alertBox.innerHTML = '<div class="alert alert-err">Error al conectar con el asistente IA.</div>';
      } finally {
        btn.disabled = false;
        btn.textContent = 'Sugerir con IA';
      }
    }

    async function enviarPublicacion(e) {
      e.preventDefault();
      const btn = document.getElementById('btn-guardar');
      btn.disabled = true;
      btn.textContent = 'Guardando...';
      try {
        const fd = new FormData(e.target);
        const res = await fetch('?action=crear_publicacion', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.ok) {
          document.getElementById('pub-alert').innerHTML = `<div class="alert alert-err">${data.error}</div>`;
          return;
        }
        await notifyOk('¡Publicación creada!', 'Tu reporte ya está registrado en PostgreSQL.');
        window.location.href = '?page=detalle&id=' + encodeURIComponent(data.publicacion.id);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Guardar publicación';
      }
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
