<?php
/** @var array $publicacion */
/** @var array $categorias */
$pageTitle = 'Editar publicación · HallApp';
$currentPage = 'perfil';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container page-wrap">
    <div class="breadcrumb">
      <a href="?page=detalle&id=<?= urlencode($publicacion['id']) ?>">← Volver al detalle</a>
    </div>

    <section class="panel form-panel" data-aos="fade-up">
      <div class="panel-head">
        <span class="hero-pill" style="margin-bottom:8px;"><span class="dot"></span> EDITAR PUBLICACIÓN</span>
        <h2 style="margin:0;">Actualizar datos del objeto</h2>
        <p class="meta" style="margin:6px 0 0;">Corrige el título, ubicación, descripción o reemplaza la foto actual.</p>
      </div>

      <div id="edit-alert"></div>

      <form id="form-editar" onsubmit="guardarEdicion(event)">
        <input type="hidden" name="id" value="<?= htmlspecialchars($publicacion['id']) ?>" />

        <div class="form-grid-2">
          <div class="form-group">
            <label for="edit-tipo">Tipo de reporte</label>
            <select name="tipo" id="edit-tipo">
              <option value="perdido" <?= ($publicacion['tipo'] ?? '') === 'perdido' ? 'selected' : '' ?>>Perdido</option>
              <option value="encontrado" <?= ($publicacion['tipo'] ?? '') === 'encontrado' ? 'selected' : '' ?>>Encontrado</option>
            </select>
          </div>
          <div class="form-group">
            <label for="edit-cat">Categoría</label>
            <select name="categoriaId" id="edit-cat">
              <?php foreach ($categorias as $cat): ?>
                <option value="<?= htmlspecialchars($cat['id']) ?>" <?= ($publicacion['categoriaId'] ?? '') === $cat['id'] ? 'selected' : '' ?>>
                  <?= htmlspecialchars($cat['nombre']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-group">
          <label for="edit-titulo">Título del objeto</label>
          <input name="titulo" id="edit-titulo" required minlength="3" maxlength="120" value="<?= htmlspecialchars($publicacion['titulo']) ?>" />
        </div>

        <div class="form-grid-2">
          <div class="form-group">
            <label for="edit-ciudad">Ciudad (Colombia)</label>
            <input name="ciudad" id="edit-ciudad" list="ciudades-colombia" required maxlength="80" value="<?= htmlspecialchars($publicacion['ciudad'] ?? '') ?>" />
            <datalist id="ciudades-colombia">
              <option value="Bogotá D.C."><option value="Medellín"><option value="Cali"><option value="Barranquilla">
              <option value="Cartagena"><option value="Bucaramanga"><option value="Cúcuta"><option value="Pereira">
              <option value="Manizales"><option value="Santa Marta"><option value="Ibagué"><option value="Villavicencio">
              <option value="Pasto"><option value="Montería"><option value="Neiva"><option value="Armenia">
              <option value="Popayán"><option value="Sincelejo"><option value="Valledupar"><option value="Tunja">
            </datalist>
          </div>
          <div class="form-group">
            <label for="edit-barrio">Barrio / Sector</label>
            <input name="barrio" id="edit-barrio" maxlength="100" value="<?= htmlspecialchars($publicacion['barrio'] ?? '') ?>" />
          </div>
        </div>

        <div class="form-group">
          <label for="edit-ubicacion">Lugar específico (opcional)</label>
          <input name="ubicacion" id="edit-ubicacion" maxlength="200" value="<?= htmlspecialchars($publicacion['ubicacion'] ?? '') ?>" />
        </div>

        <div class="form-group">
          <label for="edit-desc">Descripción</label>
          <textarea name="descripcion" id="edit-desc" required minlength="10" maxlength="1500" rows="4"><?= htmlspecialchars($publicacion['descripcion']) ?></textarea>
        </div>

        <div class="form-group">
          <label for="edit-imagen">Reemplazar imagen (opcional, máx. 10 MB)</label>
          <?php if (!empty($publicacion['imagenUrl'])): ?>
            <div style="margin-bottom:8px;">
              <img src="<?= htmlspecialchars($publicacion['imagenUrl']) ?>" class="img-preview" alt="Imagen actual" />
            </div>
          <?php endif; ?>
          <input type="file" name="imagen" id="edit-imagen" accept="image/jpeg,image/png,image/webp" />
        </div>

        <div class="nav-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary" id="btn-upd">Guardar cambios</button>
          <a class="btn" href="?page=detalle&id=<?= urlencode($publicacion['id']) ?>">Cancelar</a>
        </div>
      </form>
    </section>
  </main>

  <script>
    function comprimirSiNecesario(file, maxBytes = 1500 * 1024, maxDim = 1600) {
      return new Promise((resolve) => {
        if (!file || file.size <= maxBytes) { resolve(file); return; }
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
          URL.revokeObjectURL(url);
          let { width, height } = img;
          if (width > maxDim || height > maxDim) {
            const ratio = Math.min(maxDim / width, maxDim / height);
            width = Math.round(width * ratio);
            height = Math.round(height * ratio);
          }
          const canvas = document.createElement('canvas');
          canvas.width = width;
          canvas.height = height;
          canvas.getContext('2d').drawImage(img, 0, 0, width, height);
          canvas.toBlob((blob) => {
            if (!blob) { resolve(file); return; }
            resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.jpg', { type: 'image/jpeg' }));
          }, 'image/jpeg', 0.82);
        };
        img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        img.src = url;
      });
    }

    async function guardarEdicion(e) {
      e.preventDefault();
      const file = document.getElementById('edit-imagen').files?.[0] || null;
      if (file && file.size > 10 * 1024 * 1024) {
        document.getElementById('edit-alert').innerHTML = '<div class="alert alert-err">La imagen supera los 10 MB permitidos.</div>';
        return;
      }
      const btn = document.getElementById('btn-upd');
      btn.disabled = true;
      btn.textContent = 'Guardando...';
      try {
        const fd = new FormData(e.target);
        if (file) {
          const opt = await comprimirSiNecesario(file);
          fd.set('imagen', opt, opt.name);
        }
        const res = await fetch('/?action=editar_publicacion', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.ok) {
          document.getElementById('edit-alert').innerHTML = `<div class="alert alert-err">${data.error}</div>`;
          return;
        }
        await notifyOk('¡Actualizado!', 'Los cambios de tu publicación fueron guardados.');
        window.location.href = '?page=detalle&id=' + encodeURIComponent(data.id);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Guardar cambios';
      }
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
