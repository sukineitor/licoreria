// JS para módulo de Compras
const bootstrap = window.bootstrap

let productosCompra = []

function formato(n) {
  return new Intl.NumberFormat('es-CO', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(n)
}

function renderTablaCompra() {
  const tbody = document.getElementById('productosCompra')
  tbody.innerHTML = ''
  if (productosCompra.length === 0) {
    tbody.innerHTML = '<tr id="noProductos"><td colspan="5" class="text-center text-muted">No hay productos agregados</td></tr>'
    actualizarResumenCompra()
    document.getElementById('btnProcesarCompra').disabled = true
    document.getElementById('productosJson').value = '[]'
    return
  }
  productosCompra.forEach((p, idx) => {
    const tr = document.createElement('tr')
    tr.innerHTML = `
      <td>${p.nombre}</td>
      <td style="max-width:120px"><input type="number" step="0.01" min="0" value="${p.costo}" class="form-control form-control-sm" onchange="cambiarCosto(${idx}, this.value)"></td>
      <td style="max-width:120px"><input type="number" min="1" value="${p.cantidad}" class="form-control form-control-sm" onchange="cambiarCantidadCompra(${idx}, this.value)"></td>
      <td>$${formato(p.cantidad * p.costo)}</td>
      <td><button class="btn btn-sm btn-outline-danger" onclick="quitarProductoCompra(${idx})">Quitar</button></td>
    `
    tbody.appendChild(tr)
  })
  document.getElementById('btnProcesarCompra').disabled = false
  document.getElementById('productosJson').value = JSON.stringify(productosCompra.map(p => ({ id: p.id, cantidad: p.cantidad, costo: p.costo })))
  actualizarResumenCompra()
}

function actualizarResumenCompra() {
  const subtotal = productosCompra.reduce((acc, p) => acc + p.cantidad * p.costo, 0)
  const iva = subtotal * 0.19
  const total = subtotal + iva
  document.getElementById('subtotalDisplay').textContent = `$${formato(subtotal)}`
  document.getElementById('ivaDisplay').textContent = `$${formato(iva)}`
  document.getElementById('totalDisplay').textContent = `$${formato(total)}`
}

function agregarProducto(producto) {
  const idx = productosCompra.findIndex(x => x.id === producto.id)
  if (idx >= 0) {
    productosCompra[idx].cantidad++
  } else {
    productosCompra.push({
      id: producto.id,
      nombre: producto.nombre,
      costo: Number(producto.precio_compra),
      cantidad: 1
    })
  }
  renderTablaCompra()
}

function quitarProductoCompra(index) {
  productosCompra.splice(index, 1)
  renderTablaCompra()
}

function cambiarCantidadCompra(index, value) {
  const v = Math.max(1, Number(value || 1))
  productosCompra[index].cantidad = v
  renderTablaCompra()
}

function cambiarCosto(index, value) {
  const v = Math.max(0, Number(value || 0))
  productosCompra[index].costo = v
  renderTablaCompra()
}

// Filtro por texto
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
