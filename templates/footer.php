</main>

<footer class="bg-dark text-white py-4 mt-auto">
    <div class="container text-center">
        <h2 class="fw-bold mb-1">UPDS</h2>
        <h5 class="mb-2 fw-normal">Universidad Privada Domingo Savio</h5>
        <p class="small mb-0">&copy; <?php echo date("Y"); ?> UPDS. Todos los derechos reservados.</p>
    </div>
</footer>

<!-- Scripts de Bootstrap -->
<script
    src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"
    integrity="sha384-I7E8VVD/ismYTF4hNIPjVp/Zjvgyol6VFvRkX/vR+Vc4jQkC+hVqc2pM8ODewa9r"
    crossorigin="anonymous"
></script>

<script
    src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.min.js"
    integrity="sha384-BBtl+eGJRgqQAUMxJ7pMwbEyER4l1g+O15P+16Ep7Q9Q+zqX6gSbd85u4mG4QzX+"
    crossorigin="anonymous"
></script>

<!-- Toast container (flotante) -->
<div class="position-fixed top-0 end-0 p-3" style="z-index: 1080;">
    <div id="appToastPlaceholder"></div>
    <!-- additional toasts will be injected here -->
</div>

<style>
/* Animación y estilo para toasts más vistosos */
.toast-slide-in {
  transform: translateX(20px) translateY(-10px);
  opacity: 0;
  animation: toast-slide 0.35s ease-out forwards;
}
@keyframes toast-slide {
  to { transform: translateX(0) translateY(0); opacity: 1; }
}
@keyframes toast-progress {
  from { width: 100%; }
  to { width: 0%; }
}
.toast-progress { width: 100%; }

/* Ajuste de ancho para mejor legibilidad */
.position-fixed .toast { min-width: 300px; max-width: 420px; }
@media (max-width: 576px) {
  .position-fixed .toast { min-width: 260px; max-width: 90vw; }
}
</style>

<script>
// Mostrar toast desde query string: ?mensaje=... o ?error=...
(function () {
    function getQueryParam(name) {
        const params = new URLSearchParams(window.location.search);
        return params.get(name);
    }

    const mensaje = getQueryParam('mensaje');
    const error = getQueryParam('error');
    if (!mensaje && !error) return;

  const tipo = error ? 'danger' : 'success';
  const texto = error || mensaje;

    const placeholder = document.getElementById('appToastPlaceholder');
    if (!placeholder) return;

    const toastId = 'toast-' + Date.now();

    // More stylized toast (header + icon)
    const iconMap = {
        success: 'bi-check-circle-fill',
        danger: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill',
        warning: 'bi-exclamation-diamond-fill'
    };
    const titleMap = { success: 'Éxito', danger: 'Error', info: 'Información', warning: 'Atención' };
    const icon = iconMap[tipo] || iconMap.info;
    const title = titleMap[tipo] || titleMap.info;

    const toastHtml = `
      <div id="${toastId}" class="toast toast-slide-in align-items-start text-bg-${tipo} border-0 shadow-lg mb-3" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body">
            <div class="d-flex align-items-center gap-2">
              <i class="bi ${icon} fs-4"></i>
              <div>
                <strong class="d-block">${title}</strong>
                <div class="small">${texto}</div>
              </div>
            </div>
            <div class="toast-progress mt-2 bg-white bg-opacity-25 rounded" style="height:4px;"></div>
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>`;

    placeholder.insertAdjacentHTML('beforeend', toastHtml);
    const toastEl = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
    toast.show();

  // start progress animation (CSS)
  const progress = toastEl.querySelector('.toast-progress');
  if (progress) {
    progress.style.animation = 'toast-progress 5s linear forwards';
  }

    // Limpiar query string para evitar repetición
    try {
        const url = new URL(window.location.href);
        url.searchParams.delete('mensaje');
        url.searchParams.delete('error');
        window.history.replaceState({}, document.title, url.toString());
    } catch (e) {
        // ignore
    }
})();
</script>

<!-- Confirmación global de eliminación -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
        <div id="confirmModalHeader" class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="confirmModalLabel"><i class="bi bi-exclamation-triangle-fill me-2"></i>Confirmar eliminación</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
      <div class="modal-body">
        <p id="confirmModalMessage" class="mb-0">¿Seguro que deseas eliminar este elemento?</p>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
        <button type="button" id="confirmModalBtn" class="btn btn-danger">Eliminar</button>
      </div>
    </div>
  </div>
</div>

<script>
// Maneja clicks en enlaces con class .btn-delete o data-confirm
document.addEventListener('DOMContentLoaded', function () {
    const confirmModalEl = document.getElementById('confirmModal');
    if (!confirmModalEl) return;
    const confirmModal = new bootstrap.Modal(confirmModalEl);
    let targetHref = null;

    document.body.addEventListener('click', function (e) {
      const el = e.target.closest('.btn-delete, a[data-confirm]');
      if (!el) return;
      e.preventDefault();
      targetHref = el.getAttribute('href');

      // message
      const msg = el.getAttribute('data-confirm') || '¿Seguro que deseas eliminar este elemento?';
      const name = el.getAttribute('data-name');
      const messageEl = document.getElementById('confirmModalMessage');
      if (name) {
        messageEl.textContent = msg + ' "' + name + '" ?';
      } else {
        messageEl.textContent = msg;
      }

      // customizable title, ok text and classes
      const title = el.getAttribute('data-confirm-title') || 'Confirmar eliminación';
      const okText = el.getAttribute('data-confirm-ok') || 'Eliminar';
      const okClass = el.getAttribute('data-confirm-ok-class') || 'btn-danger';
      const headerClass = el.getAttribute('data-confirm-header-class') || 'bg-danger text-white';

      const titleEl = document.getElementById('confirmModalLabel');
      // keep the icon
      titleEl.innerHTML = '<i class="bi bi-exclamation-triangle-fill me-2"></i>' + title;

      // apply header class
      const headerEl = document.getElementById('confirmModalHeader');
      headerEl.className = 'modal-header ' + headerClass;

      // set ok button text and class
      const okBtn = document.getElementById('confirmModalBtn');
      okBtn.textContent = okText;
      // ensure btn base class remains
      okBtn.className = 'btn ' + okClass;

      confirmModal.show();
    });

    document.getElementById('confirmModalBtn').addEventListener('click', function () {
      if (targetHref) {
        window.location.href = targetHref;
      }
    });
});
</script>

<!-- (Fin de footer scripts) -->

</body>
</html>

