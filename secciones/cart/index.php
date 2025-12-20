<?php
include __DIR__ . '/../../bd.php';
session_start();
// Página pública del carrito (interfaz básica)
?>
<?php include(__DIR__ . '/../../templates/header.php'); ?>

<div class="py-3">
  <h2>Carrito de compras</h2>
</div>

<div class="card">
  <div class="card-body">
    <div id="cartContent">
      <p class="text-muted">Cargando carrito...</p>
    </div>
    <hr>
    <div id="checkoutArea" class="d-none">
      <h5>Checkout</h5>
      <form id="checkoutForm">
        <div class="mb-3">
          <label class="form-label">Nombre</label>
          <input class="form-control" name="customer_name" id="customer_name">
        </div>
        <div class="mb-3">
          <label class="form-label">Email</label>
          <input class="form-control" name="customer_email" id="customer_email" type="email">
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label">Método de pago</label>
            <select class="form-select" name="payment_method" id="payment_method">
              <option value="">Seleccione</option>
              <option value="cash">Efectivo</option>
              <option value="card">Tarjeta (simulado)</option>
              <option value="qr">Carteras electrónicas (QR)</option>
              <option value="debit">Débito automático</option>
              <option value="invoice">Pago contra factura (envío automático por correo)</option>
            </select>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label">Envío</label>
            <select class="form-select" name="shipping_method" id="shipping_method">
              <option value="standard">Envío estándar</option>
              <option value="free">Envío gratuito</option>
              <option value="pickup">Recoger en tienda</option>
            </select>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">Pagar y Generar Factura</button>
      </form>
    </div>
  </div>
</div>

<?php include(__DIR__ . '/../../templates/footer.php'); ?>

<script>
function renderCart() {
  fetch('view.php', { credentials: 'same-origin' }).then(r=>r.json()).then(json=>{
    if (!json.ok) { document.getElementById('cartContent').innerHTML = '<div class="alert alert-warning">No se pudo cargar el carrito</div>'; return; }
    const items = json.items || [];
    if (items.length === 0) {
      document.getElementById('cartContent').innerHTML = '<p>El carrito está vacío.</p>';
      document.getElementById('checkoutArea').classList.add('d-none');
      return;
    }
    let html = '<table class="table"><thead><tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th><th></th></tr></thead><tbody>';
    items.forEach(it=>{
      const subtotal = (parseFloat(it.price) * parseInt(it.quantity)).toFixed(2);
      html += '<tr>'+
        '<td>'+ (it.product_name || '') +'</td>'+
        '<td><input type="number" min="0" value="'+it.quantity+'" data-item="'+it.cart_item_id+'" class="form-control qty-input" style="width:80px"></td>'+
        '<td>$'+parseFloat(it.price).toFixed(2)+'</td>'+
        '<td>$'+subtotal+'</td>'+
        '<td><button class="btn btn-sm btn-danger btn-remove" data-item="'+it.cart_item_id+'">Eliminar</button></td>'+
      '</tr>';
    });
    html += '</tbody></table>';
    html += '<div class="text-end"><strong>Total: $'+json.total+'</strong></div>';
    document.getElementById('cartContent').innerHTML = html;
    document.getElementById('checkoutArea').classList.remove('d-none');

    document.querySelectorAll('.btn-remove').forEach(btn=>{
      btn.addEventListener('click', function(){
        const id = this.getAttribute('data-item');
        fetch('remove.php', {method:'POST', credentials: 'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'cart_item_id='+encodeURIComponent(id)})
          .then(r=>r.json()).then(j=>{ renderCart(); });
      });
    });

    document.querySelectorAll('.qty-input').forEach(inp=>{
      inp.addEventListener('change', function(){
        const id = this.getAttribute('data-item');
        const q = this.value;
        fetch('update.php', {method:'POST', credentials: 'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:'cart_item_id='+encodeURIComponent(id)+'&quantity='+encodeURIComponent(q)})
          .then(r=>r.json()).then(j=>{ renderCart(); });
      });
    });
  }).catch(err=>{ document.getElementById('cartContent').innerHTML = '<div class="alert alert-danger">Error cargando carrito</div>'; });
}

document.addEventListener('DOMContentLoaded', function(){
  renderCart();
    document.getElementById('checkoutForm').addEventListener('submit', function(e){
    e.preventDefault();
    const form = e.target;
    const formData = new URLSearchParams();
    formData.append('customer_name', document.getElementById('customer_name').value);
    formData.append('customer_email', document.getElementById('customer_email').value);
    formData.append('payment_method', document.getElementById('payment_method').value);
    const shippingMethodEl = document.getElementById('shipping_method');
    if (shippingMethodEl) formData.append('shipping_method', shippingMethodEl.value);
    fetch('checkout.php', {method:'POST', credentials: 'same-origin', body: formData}).then(r=>{
      // intentar parsear JSON, si falla mostrar texto de respuesta
      return r.text().then(text => {
        try { return JSON.parse(text); } catch (e) { throw new Error('Respuesta inválida del servidor: ' + text); }
      });
    }).then(j=>{
      if (j && j.ok) {
        showToast('Pedido creado. ID: ' + j.order_id, 'success');
        renderCart();
      } else {
        showToast('Error: ' + (j && j.msg ? j.msg : 'No se pudo crear el pedido'), 'danger');
      }
    }).catch(err=>{ showToast('Error de conexión: ' + err.message, 'danger'); });
  });
});

// Helper para mostrar toasts usando el contenedor `appToastPlaceholder` (mismo estilo que footer)
function showToast(text, type) {
  type = type || 'info';
  const placeholder = document.getElementById('appToastPlaceholder');
  if (!placeholder) { alert(text); return; }
  const id = 'toast-' + Date.now();
  const iconMap = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-triangle-fill', info: 'bi-info-circle-fill' };
  const titleMap = { success: 'Éxito', danger: 'Error', info: 'Info' };
  const icon = iconMap[type] || iconMap.info;
  const title = titleMap[type] || titleMap.info;
  const html = `
    <div id="${id}" class="toast toast-slide-in align-items-start text-bg-${type} border-0 shadow-lg mb-3" role="alert" aria-live="assertive" aria-atomic="true">
      <div class="d-flex">
        <div class="toast-body">
          <div class="d-flex align-items-center gap-2">
            <i class="bi ${icon} fs-4"></i>
            <div>
              <strong class="d-block">${title}</strong>
              <div class="small">${text}</div>
            </div>
          </div>
          <div class="toast-progress mt-2 bg-white bg-opacity-25 rounded" style="height:4px;"></div>
        </div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
      </div>
    </div>`;
  placeholder.insertAdjacentHTML('beforeend', html);
  const el = document.getElementById(id);
  const t = new bootstrap.Toast(el, { delay: 5000 });
  t.show();
  const progress = el.querySelector('.toast-progress');
  if (progress) progress.style.animation = 'toast-progress 5s linear forwards';
}
</script>
