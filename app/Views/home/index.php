<?php
/** @var array $categorias */
/** @var array $ciudades */
/** @var int $totalPubs */
/** @var int $totalEncontrados */
/** @var int $totalReclamaciones */
$pageTitle = 'HallApp · Objetos Perdidos y Encontrados';
$currentPage = 'inicio';
require __DIR__ . '/../layouts/header.php';
?>

  <main class="container" id="inicio">
    <section class="hero">
      <div data-aos="fade-up" data-aos-duration="700">
        <div class="hero-pill">
          <span class="dot"></span>
          SISTEMA INTELIGENTE DE OBJETOS PERDIDOS
        </div>
        <h1>
          Tus objetos perdidos merecen
          <span class="accent">búsqueda rápida y entrega segura</span>
        </h1>
        <p>
          En HallApp conectamos a quienes encuentran objetos con sus dueños. Publica con imagen,
          recibe sugerencias automáticas de categoría y gestiona reclamaciones de forma ordenada.
        </p>
        <div class="hero-ctas">
          <a class="btn btn-primary" href="?page=publicar">+ Reportar un objeto</a>
          <a class="btn" href="#catalogo">Explorar catálogo</a>
          <a class="btn" href="?page=como-funciona">¿Cómo funciona?</a>
        </div>
      </div>

      <div class="hero-card-wrap" data-aos="fade-left" data-aos-duration="800" data-aos-delay="120">
        <div class="float-badge float-top">
          <div class="float-icon">✦</div>
          <div>
            <strong>Asistencia IA</strong><br>
            <span class="meta">Descripción y categoría</span>
          </div>
        </div>

        <div class="hero-card">
          <div class="hero-card-head">
            <span>Estado del sistema</span>
            <span class="pill pill-encontrado">Activo</span>
          </div>
          <div class="hero-preview-box">
            <div>
              <span class="stat-num" id="stat-total"><?= $totalPubs ?></span>
              <span class="stat-lbl">Publicaciones</span>
            </div>
            <div>
              <span class="stat-num" id="stat-found"><?= $totalEncontrados ?></span>
              <span class="stat-lbl">Encontrados</span>
            </div>
            <div>
              <span class="stat-num" id="stat-claims"><?= $totalReclamaciones ?></span>
              <span class="stat-lbl">Reclamaciones</span>
            </div>
          </div>
        </div>

        <div class="float-badge float-bottom">
          <div class="float-icon coral">✓</div>
          <div>
            <strong>Entrega verificada</strong><br>
            <span class="meta">Control de reclamaciones</span>
          </div>
        </div>
      </div>
    </section>

    <section id="catalogo">
      <div class="section-head">
        <div>
          <h2>Catálogo de objetos</h2>
          <span class="meta">Busca por palabra clave, categoría o tipo de reporte</span>
        </div>
        <a class="btn btn-primary" href="?page=publicar">+ Nueva publicación</a>
      </div>

      <div class="chips-row">
        <button type="button" class="chip active" data-cat="" onclick="seleccionarChip(this, '')">Todas</button>
        <?php foreach ($categorias as $cat): ?>
          <button
            type="button"
            class="chip"
            data-cat="<?= htmlspecialchars($cat['id']) ?>"
            onclick="seleccionarChip(this, '<?= htmlspecialchars($cat['id']) ?>')"
          >
            <?= htmlspecialchars($cat['nombre']) ?>
          </button>
        <?php endforeach; ?>
      </div>

      <div class="filters-bar">
        <input id="f-texto" type="search" placeholder="Buscar objeto, ciudad, barrio o lugar..." oninput="cargarPublicaciones()" />
        <select id="f-ciudad" onchange="cargarPublicaciones()">
          <option value="">Todas las ciudades</option>
          <?php foreach (($ciudades ?? []) as $ciu): ?>
            <option value="<?= htmlspecialchars($ciu) ?>"><?= htmlspecialchars($ciu) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="f-categoria" onchange="sincronizarChip(this.value); cargarPublicaciones()">
          <option value="">Todas las categorías</option>
          <?php foreach ($categorias as $cat): ?>
            <option value="<?= htmlspecialchars($cat['id']) ?>"><?= htmlspecialchars($cat['nombre']) ?></option>
          <?php endforeach; ?>
        </select>
        <select id="f-tipo" onchange="cargarPublicaciones()">
          <option value="">Perdidos y encontrados</option>
          <option value="perdido">Solo perdidos</option>
          <option value="encontrado">Solo encontrados</option>
        </select>
      </div>

      <div id="cards-grid" class="cards-grid"></div>
    </section>
  </main>

  <script>
    const cacheCategorias = <?= json_encode($categorias, JSON_UNESCAPED_UNICODE) ?>;

    function nombreCategoria(id) {
      const found = cacheCategorias.find(c => c.id === id);
      return found ? found.nombre : id;
    }

    function seleccionarChip(btn, catId) {
      document.querySelectorAll('.chip').forEach(el => el.classList.remove('active'));
      btn.classList.add('active');
      document.getElementById('f-categoria').value = catId;
      cargarPublicaciones();
    }

    function sincronizarChip(catId) {
      document.querySelectorAll('.chip').forEach(el => {
        el.classList.toggle('active', el.dataset.cat === catId);
      });
    }

    function esc(str) {
      return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
    }

    function limpiarFiltros() {
      document.getElementById('f-texto').value = '';
      document.getElementById('f-ciudad').value = '';
      document.getElementById('f-categoria').value = '';
      document.getElementById('f-tipo').value = '';
      sincronizarChip('');
      cargarPublicaciones();
    }

    function tiempoRelativo(fechaIso) {
      if (!fechaIso) return '';
      const diffSeg = Math.max(0, Math.floor((Date.now() - new Date(fechaIso).getTime()) / 1000));
      if (diffSeg < 60) return 'Hace unos segundos';
      const mins = Math.floor(diffSeg / 60);
      if (mins < 60) return `Hace ${mins} min`;
      const horas = Math.floor(mins / 60);
      if (horas < 24) return `Hace ${horas} h`;
      const dias = Math.floor(horas / 24);
      if (dias === 1) return 'Ayer';
      if (dias < 7) return `Hace ${dias} días`;
      return String(fechaIso).slice(0, 10);
    }

    async function cargarPublicaciones() {
      const params = new URLSearchParams({
        action: 'listar',
        texto: document.getElementById('f-texto').value,
        ciudad: document.getElementById('f-ciudad').value,
        categoriaId: document.getElementById('f-categoria').value,
        tipo: document.getElementById('f-tipo').value,
      });
      const res = await fetch('?action=' + params.toString().replace(/^action=/, ''));
      const data = await res.json();
      const pubs = data.publicaciones || [];
      document.getElementById('stat-total').textContent = pubs.length;
      document.getElementById('stat-found').textContent = pubs.filter(p => p.tipo === 'encontrado').length;

      const grid = document.getElementById('cards-grid');
      if (pubs.length === 0) {
        grid.innerHTML = `
          <div class="panel" style="grid-column:1/-1;text-align:center;">
            <p class="meta" style="margin:0 0 12px;">No hay publicaciones activas que coincidan con tu búsqueda.</p>
            <button type="button" class="btn btn-primary" onclick="limpiarFiltros()">Limpiar filtros</button>
          </div>`;
        return;
      }

      grid.innerHTML = pubs.map(p => {
        const ubic = [p.ciudad, p.barrio, p.ubicacion].filter(Boolean).map(esc).join(' · ');
        const pubNom = esc(p.publicadorNombre || 'Usuario HallApp');
        const pubIni = esc((p.publicadorNombre || 'U').trim().charAt(0).toUpperCase());
        return `
        <a class="card card-link" href="?page=detalle&id=${encodeURIComponent(p.id)}">
          ${p.imagenUrl
            ? `<img class="card-img" src="${esc(p.imagenUrl)}" alt="${esc(p.titulo)}" />`
            : `<div class="card-placeholder">Sin imagen adjunta</div>`}
          <div class="card-body">
            <div class="badges-row">
              <span class="pill pill-${esc(p.tipo)}">${esc(p.tipo)}</span>
              ${p.estado === 'reclamada' ? '<span class="pill pill-reclamada">Reclamada</span>' : ''}
              <span class="meta" style="margin-left:auto;font-size:0.75rem;">${tiempoRelativo(p.fechaCreacion)}</span>
            </div>
            <strong>${esc(p.titulo)}</strong>
            <span class="meta">${esc(nombreCategoria(p.categoriaId))}</span>
            ${ubic ? `<span class="meta">📍 ${ubic}</span>` : ''}
            <div class="card-publisher">
              <span class="mini-avatar">${pubIni}</span>
              <span class="meta">Por ${pubNom}</span>
            </div>
            <span class="card-cta">Ver detalle y reclamar →</span>
          </div>
        </a>`;
      }).join('');
    }

    cargarPublicaciones();
  </script>

<?php require __DIR__ . '/../layouts/footer.php'; ?>
