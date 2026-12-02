const API_URL = 'api.php';
const API_PEDIDOS_URL = 'api_pedidos.php';
let carrito = [];
let productosGlobal = [];
let currentCalMonth = new Date().getMonth() + 1;
let currentCalYear = new Date().getFullYear();

function validarFormularioCliente(nombre, apellido, dni, email, validarCompleto = true) {
  const regexSoloLetras = /^[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]{2,50}$/;
  const regexDni = /^\d{7,8}$/;

  if (!regexSoloLetras.test(nombre.trim())) {
    alert('Error: El nombre no puede contener números ni símbolos.');
    return false;
  }
  if (!regexSoloLetras.test(apellido.trim())) {
    alert('Error: El apellido no puede contener números ni símbolos.');
    return false;
  }
  if (validarCompleto) {
    if (!regexDni.test(dni.trim())) {
      alert('Error: El DNI debe tener entre 7 y 8 dígitos numéricos.');
      return false;
    }
    if (!email.includes('@') || !email.includes('.com')) {
      alert('Error: El correo electrónico debe contener "@" y ".com".');
      return false;
    }
  }
  return true;
}

async function cargarViandas(busqueda = '') {
  try {
    const res = await fetch(`${API_URL}?action=get_viandas&search=${encodeURIComponent(busqueda)}`);
    if (!res.ok) throw new Error('Error al conectar con la API');
    const resultado = await res.json();
    if (resultado.status === 'success') {
      productosGlobal = resultado.data;
      return resultado.data;
    }
  } catch (error) {
    console.error(error);
  }
}

async function obtenerReportePedidos(fechaDesde, fechaHasta) {
  try {
    const res = await fetch(`${API_PEDIDOS_URL}?action=get_reporte_pedidos&fecha_desde=${fechaDesde}&fecha_hasta=${fechaHasta}`);
    const resultado = await res.json();
    if (resultado.status === 'success') return resultado;
  } catch (error) {
    console.error(error);
  }
}

async function guardarVianda(vianda) {
  try {
    const res = await fetch(`${API_URL}?action=save_vianda`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(vianda)
    });
    const resultado = await res.json();
    if (resultado.status === 'success') {
      alert('¡Producto guardado correctamente!');
    } else {
      alert(resultado.message);
    }
  } catch (error) {
    alert('Error al guardar el producto.');
  }
}

async function eliminarProducto(id) {
  try {
    const res = await fetch(`${API_URL}?action=delete_vianda`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id })
    });
    const data = await res.json();
    if (data.status !== 'success') alert(data.message || 'Error al eliminar');
  } catch (error) {
    alert('Error en la solicitud.');
  }
}

async function cambiarDisponibilidad(id, disponible) {
  try {
    const res = await fetch(`${API_URL}?action=toggle_availability`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ id: id, available: disponible })
    });
    const data = await res.json();
    if (data.status !== 'success') alert(data.message || 'Error al cambiar disponibilidad');
  } catch (error) {
    alert('Error en la solicitud.');
  }
}

function exportarInforme() {
  window.print();
}

function agregarAlCarritoPorId(idProducto) {
  const producto = productosGlobal.find(p => p.id === idProducto);
  if (!producto) return;

  if (producto.stock <= 0) {
    alert('Sin stock disponible.');
    return;
  }

  const enCarrito = carrito.find(item => item.id === producto.id);
  const cantidadActual = enCarrito ? enCarrito.cant : 0;

  if (cantidadActual + 1 > producto.stock) {
    alert(`Stock máximo alcanzado (${producto.stock} unidades).`);
    return;
  }

  if (enCarrito) {
    enCarrito.cant++;
  } else {
    carrito.push({ id: producto.id, name: producto.name, badge: producto.badge, price: producto.price, cant: 1 });
  }
  actualizarCajaCarrito();
}

function agregarComboSeleccionado(idPlato) {
  const selectPostre = document.getElementById(`select-postre-${idPlato}`);
  const selectBebida = document.getElementById(`select-bebida-${idPlato}`);

  const idPostre = selectPostre ? parseInt(selectPostre.value) : null;
  const idBebida = selectBebida ? parseInt(selectBebida.value) : null;

  if (!idPostre || !idBebida) {
    alert('Seleccione un postre y una bebida para armar su combo.');
    return;
  }

  agregarAlCarritoPorId(idPlato);
  agregarAlCarritoPorId(idPostre);
  agregarAlCarritoPorId(idBebida);
}

function actualizarCajaCarrito() {
  const container = document.getElementById('cart-items-container');
  const cartBox = document.getElementById('cart-box');
  if (!container || !cartBox) return;

  if (carrito.length === 0) {
    cartBox.style.display = 'none';
    return;
  }

  cartBox.style.display = 'block';

  let tienePlato = false, tienePostre = false, tieneBebida = false;
  let subtotal = 0;
  let html = '';

  carrito.forEach((item, index) => {
    if (item.badge === 'Plato Principal') tienePlato = true;
    if (item.badge === 'Postre') tienePostre = true;
    if (item.badge === 'Bebida') tieneBebida = true;

    const itemSubtotal = item.price * item.cant;
    subtotal += itemSubtotal;

    html += `
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px; font-size:0.85rem;">
        <div>
          <strong>${item.name}</strong> (${item.cant}x)
          <br><small>$${item.price.toLocaleString('es-AR')} c/u</small>
        </div>
        <div>
          <strong>$${itemSubtotal.toLocaleString('es-AR')}</strong>
          <button onclick="restarUnidadCarrito(${index})" title="Restar 1 unidad" style="background:#ff85a1; border:none; color:#fff; border-radius:4px; padding:2px 6px; cursor:pointer; margin-left:5px;">-</button>
        </div>
      </div>
    `;
  });

  const esCombo = tienePlato && tienePostre && tieneBebida;
  let descuento = esCombo ? (subtotal * 0.10) : 0;
  const totalEstimado = subtotal - descuento;

  html += `<hr style="margin:10px 0; border:none; border-top:1px dashed var(--jojo-border);">`;

  if (esCombo) {
    html += `
      <div style="color: var(--jojo-pink-dark); font-weight:bold; font-size:0.85rem; margin-bottom:5px;">
        <i class="fa-solid fa-tags"></i> ¡Combo detectado! 10% OFF (-$${descuento.toLocaleString('es-AR')})
      </div>
    `;
  }

  const userRaw = localStorage.getItem('currentUser');
  const user = userRaw ? JSON.parse(userRaw) : null;

  html += `
    <div class="form-group" style="margin-top:10px;">
      <label>Dirección de Entrega:</label>
      <input type="text" id="order-address" required placeholder="Ej. Alsina 123, Depto 2B" style="padding:0.5rem; font-size:0.85rem;">
    </div>

    <div class="form-group">
      <label>Teléfono de Contacto:</label>
      <input type="text" id="order-phone" required value="${user ? user.telefono || '' : ''}" placeholder="Ej. 2914753494" style="padding:0.5rem; font-size:0.85rem;">
    </div>

    <div class="form-group">
      <label>Método de Pago:</label>
      <select id="order-pay-method" style="padding:0.5rem; font-size:0.85rem;">
        <option value="Efectivo en Entrega">Efectivo al Entregar</option>
        <option value="Mercado Pago (Online)">Mercado Pago (Online)</option>
      </select>
    </div>

    <div style="display:flex; justify-content:space-between; font-size:1.1rem; font-weight:bold; margin-top:5px;">
      <span>Total a Pagar:</span>
      <span style="color:var(--jojo-pink-dark);">$${totalEstimado.toLocaleString('es-AR')}</span>
    </div>
    <button class="btn-order" onclick="confirmarPedidoBD()" style="margin-top:10px;">Confirmar y Comprar</button>
  `;

  container.innerHTML = html;
}

function restarUnidadCarrito(index) {
  if (carrito[index].cant > 1) {
    carrito[index].cant--;
  } else {
    carrito.splice(index, 1);
  }
  actualizarCajaCarrito();
}

async function confirmarPedidoBD() {
  if (carrito.length === 0) return;

  const direccion = document.getElementById('order-address').value;
  const telefono = document.getElementById('order-phone').value;
  const formaPago = document.getElementById('order-pay-method').value;

  if (!direccion.trim() || !telefono.trim()) {
    alert('Ingrese su dirección y teléfono de contacto para el envío.');
    return;
  }

  const itemsPayload = carrito.map(item => ({ id: item.id, cant: item.cant }));

  if (formaPago.includes('Mercado Pago')) {
    const resMP = await fetch(`${API_URL}?action=crear_preferencia_mp`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ items: itemsPayload })
    });

    const dataMP = await resMP.json();

    if (dataMP.status === 'success') {
      window.location.href = dataMP.init_point;
      return;
    } else {
      alert(dataMP.message);
      return;
    }
  }

  const payload = { direccion, telefono, forma_pago: formaPago, items: itemsPayload };

  const res = await fetch(`${API_PEDIDOS_URL}?action=crear_pedido`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload)
  });

  const data = await res.json();
  if (data.status === 'success') {
    alert('¡Pedido realizado exitosamente!');
    carrito = [];
    actualizarCajaCarrito();
    if (typeof renderCliente === 'function') renderCliente();
    if (typeof checkActiveUser === 'function') checkActiveUser();
  } else {
    alert('Error al realizar el pedido: ' + data.message);
  }
}

async function cambiarEstadoPedidoAdmin(id_pedido, nuevoEstado) {
  const res = await fetch(`${API_PEDIDOS_URL}?action=update_estado_pedido`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id_pedido, estado: nuevoEstado })
  });

  const data = await res.json();
  if (data.status === 'success') {
    if (typeof consultarPedidosPeriodo === 'function') consultarPedidosPeriodo();
  } else {
    alert(data.message);
  }
}

async function solicitarDatosPorGmail() {
  const res = await fetch(`${API_URL}?action=solicitar_mis_datos`);
  const data = await res.json();
  if (data.status === 'success') {
    alert(data.message);
  } else {
    alert('Error: ' + data.message);
  }
}

function cambiarMesCalendario(offset) {
  currentCalMonth += offset;
  if (currentCalMonth > 12) {
    currentCalMonth = 1;
    currentCalYear++;
  } else if (currentCalMonth < 1) {
    currentCalMonth = 12;
    currentCalYear--;
  }
  renderFullMonthCalendar();
}

async function renderFullMonthCalendar() {
  const container = document.getElementById('calendar-grid-container');
  const label = document.getElementById('calendar-month-label');
  if (!container) return;

  const nombresMeses = ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
  if (label) label.textContent = `${nombresMeses[currentCalMonth - 1]} ${currentCalYear}`;

  container.innerHTML = '<p style="grid-column: 1 / -1; padding:1rem; text-align:center;">Cargando calendario...</p>';

  const firstDay = new Date(currentCalYear, currentCalMonth - 1, 1).getDay();
  const daysInMonth = new Date(currentCalYear, currentCalMonth, 0).getDate();

  const daysOfWeek = ['Dom', 'Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb'];
  let html = daysOfWeek.map(d => `<div class="calendar-day-head">${d}</div>`).join('');

  for (let i = 0; i < firstDay; i++) {
    html += `<div class="calendar-day-cell" style="opacity:0.3;"></div>`;
  }

  for (let day = 1; day <= daysInMonth; day++) {
    html += `
      <div class="calendar-day-cell" id="cell-day-${day}">
        <span class="num">${day}</span>
        <div class="empty-msg">Cargando...</div>
      </div>
    `;
  }

  container.innerHTML = html;

  try {
    const res = await fetch(`${API_URL}?action=get_calendario&month=${currentCalMonth}&year=${currentCalYear}`);
    const data = await res.json();

    for (let day = 1; day <= daysInMonth; day++) {
      const cell = document.getElementById(`cell-day-${day}`);
      if (!cell) continue;

      const fechaStr = `${currentCalYear}-${String(currentCalMonth).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
      const item = data.data ? data.data.find(d => d.fecha === fechaStr) : null;

      if (item) {
        cell.innerHTML = `<span class="num">${day}</span><div class="menu-title">${item.nombre}</div>`;
      } else {
        cell.innerHTML = `<span class="num">${day}</span><div class="empty-msg">Aún no está decidido el menú de este día, ¡pero pronto estará disponible!</div>`;
      }
    }
  } catch (e) {
    console.error(e);
  }
}