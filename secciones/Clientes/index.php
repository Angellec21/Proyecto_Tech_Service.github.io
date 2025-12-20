<?php
include("../../bd.php");
require_once(__DIR__ . '/../../auth.php');

// Paginación clientes
$perPage = 10;
$page = isset($_GET['page']) ? max(1,(int)$_GET['page']) : 1;
$offset = ($page - 1) * $perPage;

$cnt = $conexion->prepare('SELECT COUNT(*) FROM customers');
$cnt->execute();
$totalRows = (int)$cnt->fetchColumn();
$totalPages = max(1, ceil($totalRows / $perPage));

$sent = $conexion->prepare('SELECT * FROM customers ORDER BY customer_id DESC LIMIT :limit OFFSET :offset');
$sent->bindValue(':limit', (int)$perPage, PDO::PARAM_INT);
$sent->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
$sent->execute();
$lista_clientes = $sent->fetchAll(PDO::FETCH_ASSOC);

// Mapa de prefijos a bandera + iniciales
$countryMap = [
  '+51' => ['flag' => '🇵🇪', 'iso' => 'PE'],
  '+591' => ['flag' => '🇧🇴', 'iso' => 'BO'],
  '+1'  => ['flag' => '🇺🇸', 'iso' => 'US'],
  '+44' => ['flag' => '🇬🇧', 'iso' => 'GB'],
  '+34' => ['flag' => '🇪🇸', 'iso' => 'ES'],
  '+52' => ['flag' => '🇲🇽', 'iso' => 'MX'],
  '+54' => ['flag' => '🇦🇷', 'iso' => 'AR'],
  '+57' => ['flag' => '🇨🇴', 'iso' => 'CO'],
  '+58' => ['flag' => '🇻🇪', 'iso' => 'VE'],
  '+7'  => ['flag' => '🇷🇺', 'iso' => 'RU'],
  '+61' => ['flag' => '🇦🇺', 'iso' => 'AU'],
  '+49' => ['flag' => '🇩🇪', 'iso' => 'DE'],
  '+39' => ['flag' => '🇮🇹', 'iso' => 'IT'],
];

include("../../templates/header.php");
?>

<div class="container py-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="text-primary"><i class="bi bi-people-fill me-2"></i>Clientes</h2>
        <button class="btn btn-primary d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalCrearCliente">
            <i class="bi bi-plus-circle"></i> Nuevo Cliente
        </button>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-sm align-middle">
                    <thead class="table-primary">
                        <tr>
                          <th>ID</th>
                          <th>Nombre</th>
                          <th>Foto</th>
                          <th>Email</th>
                          <th>Teléfono</th>
                          <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($lista_clientes)): ?>
                            <?php foreach ($lista_clientes as $c): ?>
                                <tr>
                                  <td><?php echo $c['customer_id']; ?></td>
                                  <td class="text-start" style="max-width:200px;"><div class="text-truncate" title="<?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?>"><?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?></div></td>
                                  <td>
                                    <?php if (!empty($c['imagen'])): ?>
                                      <img src="img/<?php echo htmlspecialchars($c['imagen']); ?>" class="img-fluid rounded" style="max-width:60px;" alt="Foto cliente" />
                                    <?php endif; ?>
                                  </td>
                                  <td class="text-start" style="max-width:220px;"><div class="text-truncate" title="<?php echo htmlspecialchars($c['email']); ?>"><?php echo htmlspecialchars($c['email']); ?></div></td>
                                  <td>
                                    <?php
                                    $phoneRaw = trim($c['phone'] ?? '');
                                    $badge = '';
                                    $displayPhone = htmlspecialchars($phoneRaw);
                                    if ($phoneRaw !== '') {
                                      // intentar extraer código
                                        if (preg_match('/^(\+\d{1,3})\s?(.*)$/', $phoneRaw, $m)) {
                                        $pcode = $m[1];
                                        $pnum = $m[2];
                                        if (isset($countryMap[$pcode])) {
                                                    $iso = $countryMap[$pcode]['iso'];
                                                    $isoLower = strtolower($iso);
                                                                                                    $img = '<img src="flags/' . htmlspecialchars($isoLower) . '.svg" data-large="flags/' . htmlspecialchars($isoLower) . '_large.svg" class="flag-img" alt="' . htmlspecialchars($iso) . '" style="width:16px;height:auto;margin-right:6px;vertical-align:middle;" onerror="flagFallback(this,\'' . htmlspecialchars($iso) . '\')">';
                                                                                                    $badge = '<span class="align-middle me-1">' . $img . '</span>';
                                          $displayPhone = htmlspecialchars($pnum);
                                        }
                                      }
                                    }
                                    echo $badge . ' ' . $displayPhone;
                                    ?>
                                  </td>
                                  <td>
                                        <div class="d-flex gap-2">
                                            <button type="button" class="btn btn-outline-primary btn-sm btn-edit d-flex align-items-center gap-1"
                                                data-id="<?php echo $c['customer_id']; ?>"
                                                data-first_name="<?php echo htmlspecialchars($c['first_name']); ?>"
                                                data-last_name="<?php echo htmlspecialchars($c['last_name']); ?>"
                                                data-email="<?php echo htmlspecialchars($c['email']); ?>"
                                                data-phone="<?php echo htmlspecialchars($c['phone']); ?>"
                                                data-street="<?php echo htmlspecialchars($c['street']); ?>"
                                                data-city="<?php echo htmlspecialchars($c['city']); ?>"
                                                data-state="<?php echo htmlspecialchars($c['state']); ?>"
                                                data-imagen="<?php echo htmlspecialchars($c['imagen']); ?>"
                                                title="Editar">
                                                <i class="bi bi-pencil-square"></i>
                                                <span class="d-none d-md-inline"> Editar</span>
                                            </button>
                                            <a href="eliminar.php?txtID=<?php echo $c['customer_id']; ?>" class="btn btn-outline-danger btn-sm btn-delete d-flex align-items-center gap-1" data-confirm="¿Eliminar cliente?" data-name="<?php echo htmlspecialchars($c['first_name'].' '.$c['last_name']); ?>">
                                                <i class="bi bi-trash"></i>
                                                <span class="d-none d-md-inline"> Eliminar</span>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No hay clientes.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

            <?php include('../../templates/pagination.php'); ?>

            <?php include("../../templates/footer.php"); ?>

<!-- Modal Crear Cliente -->
<div class="modal fade" id="modalCrearCliente" tabindex="-1" aria-labelledby="modalCrearClienteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="modalCrearClienteLabel"><i class="bi bi-person-plus me-2"></i>Nuevo Cliente</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="crear.php" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Nombre</label>
              <input type="text" name="first_name" class="form-control" required>
              <div class="invalid-feedback">Nombre requerido</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Apellido</label>
              <input type="text" name="last_name" class="form-control" required>
              <div class="invalid-feedback">Apellido requerido</div>
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" name="email" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Teléfono</label>
              <div class="input-group">
                <div class="d-flex align-items-center">
                <select name="phone_code" class="form-select" style="max-width:120px" id="phone_code_select">
                  <option value="+591" selected>BO +591</option>
                  <option value="+51">PE +51</option>
                  <option value="+1">US +1</option>
                  <option value="+44">GB +44</option>
                  <option value="+34">ES +34</option>
                  <option value="+52">MX +52</option>
                  <option value="+54">AR +54</option>
                  <option value="+57">CO +57</option>
                  <option value="+58">VE +58</option>
                  <option value="+7">RU +7</option>
                  <option value="+61">AU +61</option>
                  <option value="+49">DE +49</option>
                  <option value="+39">IT +39</option>
                </select>
                <img id="phone_code_flag" src="flags/bo.svg" data-large="flags/bo_large.svg" alt="BO" style="width:16px;height:auto;margin-left:8px;" class="ms-2 flag-img" onerror="flagFallback(this,'BO')" />
                </div>
                <input type="text" name="phone_number" class="form-control" placeholder="Ej: 966 777 888">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Imagen (opcional)</label>
              <input type="file" name="imagen" class="form-control" accept="image/*" onchange="previewImageClient(event)">
              <div class="text-center mt-2">
                <img id="previewClient" class="img-fluid rounded d-none" style="max-height:160px; object-fit:cover;" alt="Vista previa cliente">
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Dirección</label>
              <input type="text" name="street" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">País</label>
              <select name="country" id="country_select" class="form-select">
                <option value="BO" selected>🇧🇴 Bolivia</option>
                <option value="PE">🇵🇪 Perú</option>
                <option value="US">🇺🇸 Estados Unidos</option>
                <option value="ES">🇪🇸 España</option>
                <option value="MX">🇲🇽 México</option>
                <option value="AR">🇦🇷 Argentina</option>
                <option value="CO">🇨🇴 Colombia</option>
                <option value="VE">🇻🇪 Venezuela</option>
                <option value="CL">🇨🇱 Chile</option>
                <option value="UY">🇺🇾 Uruguay</option>
                <option value="BR">🇧🇷 Brasil</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Ciudad</label>
              <select name="city" id="city_select" class="form-select">
                <option value="">Seleccione ciudad</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-success">Guardar</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Editar Cliente -->
<div class="modal fade" id="modalEditarCliente" tabindex="-1" aria-labelledby="modalEditarClienteLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header bg-warning text-dark">
        <h5 class="modal-title" id="modalEditarClienteLabel">Editar Cliente</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form action="editar.php" method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="txtID" id="edit_cliente_id">
        <div class="modal-body">
          <div class="row g-2">
            <div class="col-md-6">
              <label class="form-label">Nombre</label>
              <input type="text" name="first_name" id="edit_first_name" class="form-control" required>
              <div class="invalid-feedback">Nombre requerido</div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Apellido</label>
              <input type="text" name="last_name" id="edit_last_name" class="form-control" required>
              <div class="invalid-feedback">Apellido requerido</div>
            </div>
            <div class="col-12">
              <label class="form-label">Email</label>
              <input type="email" name="email" id="edit_email" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Teléfono</label>
              <div class="input-group">
                <div class="d-flex align-items-center">
                <select name="phone_code" id="edit_phone_code" class="form-select" style="max-width:120px">
                  <option value="+591" selected>BO +591</option>
                  <option value="+51">PE +51</option>
                  <option value="+1">US +1</option>
                  <option value="+44">GB +44</option>
                  <option value="+34">ES +34</option>
                  <option value="+52">MX +52</option>
                  <option value="+54">AR +54</option>
                  <option value="+57">CO +57</option>
                  <option value="+58">VE +58</option>
                  <option value="+7">RU +7</option>
                  <option value="+61">AU +61</option>
                  <option value="+49">DE +49</option>
                  <option value="+39">IT +39</option>
                </select>
                <img id="edit_phone_code_flag" src="flags/bo.svg" data-large="flags/bo_large.svg" alt="BO" style="width:16px;height:auto;margin-left:8px;" class="ms-2 flag-img" onerror="flagFallback(this,'BO')" />
                </div>
                <input type="text" name="phone_number" id="edit_phone_number" class="form-control" placeholder="Ej: 966 777 888">
              </div>
            </div>
            <div class="col-md-6">
              <label class="form-label">Imagen (opcional)</label>
              <input type="file" name="imagen" id="edit_imagen" class="form-control" accept="image/*" onchange="previewEditClient(event)">
              <div class="form-text">Si no sube imagen se mantendrá la actual.</div>
              <div class="text-center mt-2">
                <img id="previewEditClient" class="img-fluid rounded d-none" style="max-height:160px; object-fit:cover;" alt="Vista previa">
                <div id="currentImgWrapper"></div>
              </div>
            </div>
            <div class="col-12">
              <label class="form-label">Dirección</label>
              <input type="text" name="street" id="edit_street" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">País</label>
              <select name="country" id="edit_country" class="form-select">
                <option value="PE">🇵🇪 Perú</option>
                <option value="BO">🇧🇴 Bolivia</option>
                <option value="US">🇺🇸 Estados Unidos</option>
                <option value="ES">🇪🇸 España</option>
                <option value="MX">🇲🇽 México</option>
                <option value="AR">🇦🇷 Argentina</option>
                <option value="CO">🇨🇴 Colombia</option>
                <option value="VE">🇻🇪 Venezuela</option>
                <option value="CL">🇨🇱 Chile</option>
                <option value="UY">🇺🇾 Uruguay</option>
                <option value="BR">🇧🇷 Brasil</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Ciudad</label>
              <select name="city" id="edit_city" class="form-select">
                <option value="">Seleccione ciudad</option>
              </select>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn-warning">Guardar cambios</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
// Prefill editar cliente
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-edit').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const id = this.getAttribute('data-id');
            const first_name = this.getAttribute('data-first_name');
            const last_name = this.getAttribute('data-last_name');
            const email = this.getAttribute('data-email');
            const phone = (this.getAttribute('data-phone') || '').trim();
            // parse phone into code + number if possible (accepts with or without leading '+')
            let phone_code = '+591';
            let phone_number = phone;
            if (phone) {
              const m = phone.match(/^\+?(\d{1,3})\s?(.*)$/);
              if (m) {
                phone_code = '+' + m[1];
                phone_number = m[2] || '';
              }
            }
            const street = this.getAttribute('data-street');
            const city = this.getAttribute('data-city');
            const state = this.getAttribute('data-state');
            // state currently stores country code or previous state; try to use as country
            let country = '';
            if (state && state.length === 2) country = state.toUpperCase();
            // if no country found, try to infer from phone_code
            if (!country && phone_code) {
              const inferred = phoneCodeToISO[phone_code] || phoneCodeToISO[phone_code.replace(/^\+/, '')];
              if (inferred) country = inferred;
            }
            // if still no country, try to infer from stored city using countriesCities map
            if (!country && city) {
              for (const cc in countriesCities) {
                if (Array.isArray(countriesCities[cc]) && countriesCities[cc].includes(city)) {
                  country = cc;
                  break;
                }
              }
            }
            // final default
            if (!country) country = 'BO';
            const imagen = this.getAttribute('data-imagen');

            document.getElementById('edit_cliente_id').value = id;
            document.getElementById('edit_first_name').value = first_name;
            document.getElementById('edit_last_name').value = last_name;
            document.getElementById('edit_email').value = email;
            const epc = document.getElementById('edit_phone_code'); if (epc) { epc.value = phone_code; }
            // set country first so flag update aligns with country choice
            const ec = document.getElementById('edit_country');
            if (ec) ec.value = country;
            if (epc && typeof updatePhoneFlag === 'function') updatePhoneFlag(epc, 'edit_phone_code_flag');
            const epn = document.getElementById('edit_phone_number'); if (epn) epn.value = phone_number;
            document.getElementById('edit_street').value = street;
            // populate cities for the selected country
            populateCityOptions(ec ? ec.value : 'BO', document.getElementById('edit_city'));
            if (city) {
              // select matching city if exists
              const selCity = document.getElementById('edit_city');
              if (selCity) {
                const opt = Array.from(selCity.options).find(o => o.value === city);
                if (opt) selCity.value = city; else {
                  // add as option
                  const newOpt = document.createElement('option'); newOpt.value = city; newOpt.text = city; selCity.appendChild(newOpt); selCity.value = city;
                }
              }
            }

            const cur = document.getElementById('currentImgWrapper');
            if (imagen && imagen !== '') {
              cur.innerHTML = '<img src="img/' + imagen + '" class="img-fluid rounded" style="max-width:120px;" alt="Imagen actual">';
            } else {
                cur.innerHTML = '';
            }

            var modal = new bootstrap.Modal(document.getElementById('modalEditarCliente'));
            modal.show();
        });
    });
});

      // Cities mapping for some countries
      const countriesCities = {
        'PE': ['Lima','Arequipa','Trujillo','Cusco','Chiclayo','Iquitos'],
        'BO': ['La Paz','Santa Cruz de la Sierra','Cochabamba','Sucre','Oruro'],
        'US': ['New York','Los Angeles','Chicago','Houston','Miami'],
        'ES': ['Madrid','Barcelona','Valencia','Sevilla','Bilbao'],
        'MX': ['Ciudad de México','Guadalajara','Monterrey','Puebla'],
        'AR': ['Buenos Aires','Córdoba','Rosario','Mendoza'],
        'CO': ['Bogotá','Medellín','Cali','Barranquilla'],
        'VE': ['Caracas','Maracaibo','Valencia','Barquisimeto'],
        'CL': ['Santiago','Valparaíso','Concepción'],
        'UY': ['Montevideo','Salto','Paysandú'],
        'BR': ['São Paulo','Río de Janeiro','Brasilia']
      };

      function populateCityOptions(countryCode, selectEl) {
        if (!selectEl) return;
        selectEl.innerHTML = '';
        const list = countriesCities[countryCode];
        if (Array.isArray(list)) {
          selectEl.appendChild(new Option('Seleccione ciudad',''));
          list.forEach(c => selectEl.appendChild(new Option(c,c)));
        } else {
          // fallback: texto libre
          selectEl.appendChild(new Option('Otra ciudad',''));
        }
      }

      // on change country (crear)
      const countrySelect = document.getElementById('country_select');
      if (countrySelect) {
        countrySelect.addEventListener('change', function(){ populateCityOptions(this.value, document.getElementById('city_select')); });
        // populate initial
        populateCityOptions(countrySelect.value, document.getElementById('city_select'));
      }

      // on change country (editar)
      const editCountry = document.getElementById('edit_country');
      if (editCountry) {
        editCountry.addEventListener('change', function(){ populateCityOptions(this.value, document.getElementById('edit_city')); });
      }

      // Mapping phone code -> ISO (used for flag images)
      const phoneCodeToISO = {
        '+51': 'PE', '+591': 'BO', '+1': 'US', '+44': 'GB', '+34': 'ES', '+52': 'MX', '+54': 'AR', '+57': 'CO', '+58': 'VE', '+7': 'RU', '+61': 'AU', '+49': 'DE', '+39': 'IT'
      };

      // ISO -> emoji fallback map
      const isoToEmoji = { 'PE':'🇵🇪','BO':'🇧🇴','US':'🇺🇸','GB':'🇬🇧','ES':'🇪🇸','MX':'🇲🇽','AR':'🇦🇷','CO':'🇨🇴','VE':'🇻🇪','RU':'🇷🇺','AU':'🇦🇺','DE':'🇩🇪','IT':'🇮🇹' };

      function flagFallback(imgEl, iso) {
        try {
          imgEl.style.display = 'none';
          const span = document.createElement('span');
          span.className = 'flag-emoji-fallback';
          span.style.marginRight = '6px';
          span.textContent = isoToEmoji[iso] || iso;
          imgEl.insertAdjacentElement('afterend', span);
        } catch (e) {
          // noop
        }
      }

      function updatePhoneFlag(selectEl, imgId) {
        if (!selectEl) return;
        const code = selectEl.value;
        const iso = phoneCodeToISO[code] || 'US';
        const isoLower = iso.toLowerCase();
        const img = document.getElementById(imgId);
        if (img) {
          img.src = 'flags/' + isoLower + '.svg';
          img.setAttribute('data-large', 'flags/' + isoLower + '_large.svg');
          img.alt = iso;
        }
      }

      // attach change listeners
      const phoneCodeSelect = document.getElementById('phone_code_select');
      if (phoneCodeSelect) {
        phoneCodeSelect.addEventListener('change', function(){ updatePhoneFlag(this, 'phone_code_flag'); });
        updatePhoneFlag(phoneCodeSelect, 'phone_code_flag');
      }
      const editPhoneCodeSelect = document.getElementById('edit_phone_code');
      if (editPhoneCodeSelect) {
        editPhoneCodeSelect.addEventListener('change', function(){ updatePhoneFlag(this, 'edit_phone_code_flag'); });
        updatePhoneFlag(editPhoneCodeSelect, 'edit_phone_code_flag');
      }

      // Tooltip preview for flags
      (function(){
        const preview = document.createElement('div');
        preview.id = 'flagPreview';
        preview.style.position = 'fixed';
        preview.style.pointerEvents = 'none';
        preview.style.zIndex = 2000;
        preview.style.padding = '4px';
        preview.style.background = '#fff';
        preview.style.border = '1px solid rgba(0,0,0,0.08)';
        preview.style.boxShadow = '0 4px 12px rgba(0,0,0,0.12)';
        preview.style.borderRadius = '4px';
        preview.style.display = 'none';
        document.body.appendChild(preview);

        function showPreview(el, evt) {
          const large = el.getAttribute('data-large') || el.src;
          preview.innerHTML = '<img src="' + large + '" alt="flag" style="width:96px;height:auto;display:block;">';
          preview.style.display = 'block';
          const x = Math.min(window.innerWidth - 110, evt.clientX + 12);
          const y = Math.min(window.innerHeight - 42, evt.clientY + 12);
          preview.style.left = x + 'px';
          preview.style.top = y + 'px';
        }

        function hidePreview() {
          preview.style.display = 'none';
          preview.innerHTML = '';
        }

        document.addEventListener('mouseover', function(e){
          const el = e.target.closest('.flag-img');
          if (el) {
            showPreview(el, e);
          }
        });
        document.addEventListener('mousemove', function(e){
          const el = document.querySelector('.flag-img:hover');
          if (el) showPreview(el, e);
        });
        document.addEventListener('mouseout', function(e){
          const el = e.target.closest('.flag-img');
          if (el) hidePreview();
        });
      })();

      // Preview imagen crear cliente
      function previewImageClient(event) {
        const input = event.target;
        const preview = document.getElementById('previewClient');
        if (input.files && input.files[0]) {
          const reader = new FileReader();
          reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
          };
          reader.readAsDataURL(input.files[0]);
        } else {
          preview.classList.add('d-none');
        }
      }

      // Preview imagen editar cliente
      function previewEditClient(event) {
        const input = event.target;
        const preview = document.getElementById('previewEditClient');
        const cur = document.getElementById('currentImgWrapper');
        if (input.files && input.files[0]) {
          const reader = new FileReader();
          reader.onload = function(e) {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
            if (cur) cur.innerHTML = '';
          };
          reader.readAsDataURL(input.files[0]);
        } else {
          preview.classList.add('d-none');
        }
      }
</script>
