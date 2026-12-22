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
        <input type="hidden" name="sugerenciaId" id="pub-sugerencia-id" value="" />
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

        <div class="form-grid-2">
          <div class="form-group">
            <label for="pub-ciudad">Ciudad (Colombia)</label>
            <input name="ciudad" id="pub-ciudad" list="ciudades-colombia" required maxlength="80" placeholder="Ej: Bogotá D.C." />
            <datalist id="ciudades-colombia">
              <option value="Bogotá D.C.">
              <option value="Medellín">
              <option value="Cali">
              <option value="Barranquilla">
              <option value="Cartagena">
              <option value="Bucaramanga">
              <option value="Cúcuta">
              <option value="Pereira">
              <option value="Manizales">
              <option value="Santa Marta">
              <option value="Ibagué">
              <option value="Villavicencio">
              <option value="Pasto">
              <option value="Montería">
              <option value="Neiva">
              <option value="Armenia">
              <option value="Popayán">
              <option value="Sincelejo">
              <option value="Valledupar">
              <option value="Tunja">
            </datalist>
          </div>
          <div class="form-group">
            <label for="pub-barrio">Barrio / Sector</label>
            <input name="barrio" id="pub-barrio" maxlength="100" placeholder="Ej: Chapinero, El Poblado..." />
          </div>
        </div>

        <div class="form-group">
          <label for="pub-ubicacion">Lugar específico (opcional)</label>
          <input name="ubicacion" id="pub-ubicacion" maxlength="200" placeholder="Ej: Parque principal, estación o centro comercial" />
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
          <label for="pub-imagen">Imagen del objeto (JPG, PNG o WEBP, máx. 10 MB)</label>
          <input type="file" name="imagen" id="pub-imagen" accept="image/jpeg,image/png,image/webp" onchange="previsualizarImagen(this)" />
          <img id="img-preview" class="img-preview" alt="Vista previa" style="display:none;" />
        </div>

        <div class="nav-actions" style="margin-top:20px;">
          <button type="submit" class="btn btn-primary" id="btn-guardar">Guardar publicación</button>
          <button type="button" class="btn" onclick="limpiarBorrador()">Limpiar borrador</button>
          <a class="btn" href="?page=inicio">Cancelar</a>
        </div>
      </form>
    </section>
  </main>

  <script>
    const DRAFT_KEY = 'hallapp_borrador_publicacion_v1';
    const DRAFT_FIELDS = ['pub-tipo', 'pub-categoria', 'pub-titulo', 'pub-ciudad', 'pub-barrio', 'pub-ubicacion', 'pub-descripcion', 'pub-sugerencia-id'];

    function guardarBorrador() {
      const data = {};
      DRAFT_FIELDS.forEach(id => {
        const el = document.getElementById(id);
        if (el) data[id] = el.value;
      });
      localStorage.setItem(DRAFT_KEY, JSON.stringify(data));
    }

    function restaurarBorrador() {
      try {
        const raw = localStorage.getItem(DRAFT_KEY);
        if (!raw) return;
        const data = JSON.parse(raw);
        let restored = false;
        DRAFT_FIELDS.forEach(id => {
          const el = document.getElementById(id);
          if (el && data[id]) {
            el.value = data[id];
            restored = true;
          }
        });
        if (restored) {
          document.getElementById('pub-alert').innerHTML = '<div class="alert alert-ok">Se restauró tu borrador guardado automáticamente.</div>';
        }
      } catch {}
    }

    function limpiarBorrador() {
      localStorage.removeItem(DRAFT_KEY);
      document.getElementById('form-publicar').reset();
      document.getElementById('img-preview').style.display = 'none';
      document.getElementById('pub-alert').innerHTML = '';
    }

    DRAFT_FIELDS.forEach(id => {
      const el = document.getElementById(id);
      if (el) {
        el.addEventListener('input', guardarBorrador);
        el.addEventListener('change', guardarBorrador);
      }
    });
    restaurarBorrador();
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

    function fileToBase64(file) {
      return new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => {
          const res = String(reader.result || '');
          const idx = res.indexOf(',');
          resolve(idx >= 0 ? res.slice(idx + 1) : res);
        };
        reader.onerror = reject;
        reader.readAsDataURL(file);
      });
    }

    async function sugerirIA(btn) {
      const titulo = document.getElementById('pub-titulo').value;
      const ciudad = document.getElementById('pub-ciudad').value;
      const barrio = document.getElementById('pub-barrio').value;
      const lugar = document.getElementById('pub-ubicacion').value;
      const ubicacion = [ciudad, barrio, lugar].filter(Boolean).join(', ');
      const tipo = document.getElementById('pub-tipo').value;
      const imgInput = document.getElementById('pub-imagen');
      const file = imgInput && imgInput.files ? imgInput.files[0] : null;
      const alertBox = document.getElementById('pub-alert');
      btn.disabled = true;
      btn.textContent = 'Pensando...';
      try {
        let imagenBase64 = '';
        let imagenMime = '';
        if (file && file.size <= 4 * 1024 * 1024) {
          imagenBase64 = await fileToBase64(file);
          imagenMime = file.type;
        }
        const res = await fetch('/?action=sugerir_ia', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ titulo, ubicacion, tipo, imagenBase64, imagenMime })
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
        document.getElementById('pub-sugerencia-id').value = data.sugerenciaId || '';
        guardarBorrador();
      } catch (err) {
        alertBox.innerHTML = '<div class="alert alert-err">Error al conectar con el asistente IA.</div>';
      } finally {
        btn.disabled = false;
        btn.textContent = 'Sugerir con IA';
      }
    }

    function comprimirImagenSiNecesario(file, maxBytes = 1500 * 1024, maxDim = 1600) {
      return new Promise((resolve) => {
        if (!file || file.size <= maxBytes) {
          resolve(file);
          return;
        }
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
          const ctx = canvas.getContext('2d');
          ctx.drawImage(img, 0, 0, width, height);
          canvas.toBlob((blob) => {
            if (!blob) {
              resolve(file);
              return;
            }
            const nombreLimpio = file.name.replace(/\.[^.]+$/, '') + '.jpg';
            resolve(new File([blob], nombreLimpio, { type: 'image/jpeg' }));
          }, 'image/jpeg', 0.82);
        };
        img.onerror = () => {
          URL.revokeObjectURL(url);
          resolve(file);
        };
        img.src = url;
      });
    }

    async function enviarPublicacion(e) {
      e.preventDefault();
      const imgInput = document.getElementById('pub-imagen');
      const file = imgInput && imgInput.files ? imgInput.files[0] : null;
      if (file && file.size > 10 * 1024 * 1024) {
        document.getElementById('pub-alert').innerHTML = '<div class="alert alert-err">La imagen supera los 10 MB permitidos.</div>';
        return;
      }
      const btn = document.getElementById('btn-guardar');
      btn.disabled = true;
      btn.textContent = 'Guardando...';
      try {
        const fd = new FormData(e.target);
        if (file) {
          const optimizada = await comprimirImagenSiNecesario(file);
          fd.set('imagen', optimizada, optimizada.name);
        }
        const res = await fetch('?action=crear_publicacion', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.ok) {
          document.getElementById('pub-alert').innerHTML = `<div class="alert alert-err">${data.error}</div>`;
          return;
        }
        localStorage.removeItem(DRAFT_KEY);
        await notifyOk('¡Publicación creada!', 'Tu reporte ya está registrado en PostgreSQL.');
        window.location.href = '?page=detalle&id=' + encodeURIComponent(data.publicacion.id);
      } finally {
        btn.disabled = false;
        btn.textContent = 'Guardar publicación';
      }
    }
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
