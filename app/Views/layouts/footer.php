  <footer class="site-footer">
    <div class="container footer-inner">
      <div>
        <strong>HallApp</strong> · Sistema de Objetos Perdidos y Encontrados
        <div class="meta">SENA · Análisis y Desarrollo de Software (ADSO) · PHP MVC + PostgreSQL</div>
      </div>
      <div class="footer-links">
        <a href="?page=inicio">Inicio</a>
        <a href="?page=publicar">Publicar</a>
        <a href="?page=reclamaciones">Reclamaciones</a>
        <a href="?page=como-funciona">Roles y flujo</a>
      </div>
    </div>
  </footer>

  <script src="https://cdn.jsdelivr.net/npm/tsparticles@2/tsparticles.bundle.min.js"></script>
  <script src="https://unpkg.com/aos@2.3.4/dist/aos.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    if (window.AOS) {
      AOS.init({ once: true, easing: 'ease-out-cubic' });
    }
    if (window.tsParticles) {
      tsParticles.load('particles-bg', {
        fpsLimit: 60,
        interactivity: {
          events: { onHover: { enable: true, mode: 'grab' }, resize: true },
          modes: { grab: { distance: 140, links: { opacity: 0.35 } } }
        },
        particles: {
          color: { value: ['#6366f1', '#38bdf8', '#f59e0b'] },
          links: { color: '#6366f1', distance: 135, enable: true, opacity: 0.16, width: 1 },
          move: { enable: true, speed: 1.1, outModes: { default: 'bounce' } },
          number: { density: { enable: true, area: 900 }, value: 42 },
          opacity: { value: 0.38 },
          size: { value: { min: 1.5, max: 3.5 } }
        },
        detectRetina: true
      });
    }
    function notifyOk(title, text) {
      if (window.Swal) {
        return Swal.fire({ icon: 'success', title, text, confirmButtonColor: '#4338ca' });
      }
      return Promise.resolve();
    }
    function notifyErr(title, text) {
      if (window.Swal) {
        return Swal.fire({ icon: 'error', title, text, confirmButtonColor: '#4338ca' });
      }
      return Promise.resolve();
    }
  </script>
</body>
</html>
