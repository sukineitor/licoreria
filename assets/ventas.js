// JS para módulo de Ventas
const bootstrap = window.bootstrap

let productosVenta = []

function formato(n) {
  return new Intl.NumberFormat('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n)
}

function renderTablaVenta() {
  const tbody = document.getElementById('productosVenta')
  tbody.innerHTML = ''
  if (productosVenta.length === 0) {
    tbody.innerHTML = '<tr id="noProductos"><td colspan="5" class="text-center text-muted">No hay productos agregados</td></tr>'
    actualizarResumen()
    document.getElementById('btnProcesarVenta').disabled = true
    document.getElementById('productosJson').value = '[]'
    return
  }
  let invalido = false
  productosVenta.forEach((p, idx) => {
    const tr = document.createElement('tr')
    const excede = p.cantidad > p.stock
    if (excede) invalido = true
    tr.className = excede ? 'table-danger' : ''
    const warning = excede ? `<div class="text-danger small">Stock insuficiente. Disponible: ${p.stock}</div>` : ''
    tr.innerHTML = `
      <td>${p.nombre}</td>
      <td>$${formato(p.precio)}</td>
      <td style="max-width:160px">
        <input type="number" min="1" max="${p.stock}" value="${p.cantidad}" class="form-control form-control-sm" onchange="cambiarCantidad(${idx}, this.value)" oninput="cambiarCantidad(${idx}, this.value)">
        ${warning}
      </td>
      <td>$${formato(p.cantidad * p.precio)}</td>
      <td><button class="btn btn-sm btn-outline-danger" onclick="quitarProducto(${idx})">Quitar</button></td>
    `
    tbody.appendChild(tr)
  })
  document.getElementById('btnProcesarVenta').disabled = invalido === true ? true : false
  document.getElementById('productosJson').value = JSON.stringify(productosVenta.map(p => ({ id: p.id, cantidad: p.cantidad, precio: p.precio_venta ?? p.precio })))
  actualizarResumen()
}

function actualizarResumen() {
  const descuento = parseFloat(document.getElementById('descuento')?.value || '0')
  const subtotal = productosVenta.reduce((acc, p) => acc + p.cantidad * (p.precio_venta ?? p.precio), 0)
  const iva = subtotal * 0.19
  const total = subtotal + iva - descuento
  document.getElementById('subtotalDisplay').textContent = `$${formato(subtotal)}`
  document.getElementById('ivaDisplay').textContent = `$${formato(iva)}`
  document.getElementById('descuentoDisplay').textContent = `$${formato(descuento)}`
  document.getElementById('totalDisplay').textContent = `$${formato(total)}`
}

function agregarProducto(producto) {
  const idx = productosVenta.findIndex(x => x.id === producto.id)
  if (idx >= 0) {
    if (productosVenta[idx].cantidad < producto.stock) productosVenta[idx].cantidad++
  } else {
    productosVenta.push({
      id: producto.id,
      nombre: producto.nombre,
      precio: Number(producto.precio_venta),
      precio_venta: Number(producto.precio_venta),
      stock: Number(producto.stock),
      cantidad: 1
    })
  }
  renderTablaVenta()
}

function quitarProducto(index) {
  productosVenta.splice(index, 1)
  renderTablaVenta()
}

function cambiarCantidad(index, value) {
  const v = Math.max(1, Math.min(Number(value || 1), productosVenta[index].stock))
  productosVenta[index].cantidad = v
  renderTablaVenta()
}

// Filtro sencillo por texto
const buscarProducto = document.getElementById('buscarProducto')
if (buscarProducto) {
  buscarProducto.addEventListener('input', (e) => {
    const term = e.target.value.toLowerCase()
    document.querySelectorAll('.producto-item').forEach(card => {
      const data = JSON.parse(card.getAttribute('data-producto'))
      const match = (data.nombre + ' ' + data.codigo).toLowerCase().includes(term)
      card.style.display = match ? '' : 'none'
    })
  })
}

document.getElementById('descuento')?.addEventListener('input', actualizarResumen)

// Evitar enviar si alguna cantidad supera stock, con mensaje claro
const ventaForm = document.getElementById('ventaForm')
if (ventaForm) {
  ventaForm.addEventListener('submit', (e) => {
    for (const p of productosVenta) {
      if (p.cantidad > p.stock) {
        e.preventDefault()
        alert(`Stock insuficiente para "${p.nombre}". Disponible: ${p.stock}. Ajuste la cantidad.`)
        return
      }
    }
  })
}
