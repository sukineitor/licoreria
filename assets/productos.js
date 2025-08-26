// JavaScript para gestión de productos

// Import Bootstrap
const bootstrap = window.bootstrap

function editarProducto(producto) {
  document.getElementById("modalTitle").textContent = "Editar Producto"
  document.getElementById("formAction").value = "update"
  document.getElementById("productoId").value = producto.id
  document.getElementById("codigo").value = producto.codigo
  document.getElementById("nombre").value = producto.nombre
  document.getElementById("descripcion").value = producto.descripcion || ""
  document.getElementById("categoria_id").value = producto.categoria_id || ""
  document.getElementById("proveedor_id").value = producto.proveedor_id || ""
  document.getElementById("precio_compra").value = producto.precio_compra
  document.getElementById("precio_venta").value = producto.precio_venta
  document.getElementById("stock").value = producto.stock
  document.getElementById("stock_minimo").value = producto.stock_minimo

  new bootstrap.Modal(document.getElementById("productoModal")).show()
}

function eliminarProducto(id, nombre) {
  if (confirm(`¿Está seguro de eliminar el producto "${nombre}"?`)) {
    document.getElementById("deleteId").value = id
    document.getElementById("deleteForm").submit()
  }
}

// Limpiar formulario al cerrar modal
document.getElementById("productoModal").addEventListener("hidden.bs.modal", () => {
  document.getElementById("productoForm").reset()
  document.getElementById("modalTitle").textContent = "Nuevo Producto"
  document.getElementById("formAction").value = "create"
  document.getElementById("productoId").value = ""
})

// Calcular margen de ganancia
document.getElementById("precio_compra").addEventListener("input", calcularMargen)
document.getElementById("precio_venta").addEventListener("input", calcularMargen)

function calcularMargen() {
  const precioCompra = Number.parseFloat(document.getElementById("precio_compra").value) || 0
  const precioVenta = Number.parseFloat(document.getElementById("precio_venta").value) || 0

  if (precioCompra > 0 && precioVenta > 0) {
    const margen = (((precioVenta - precioCompra) / precioCompra) * 100).toFixed(2)
    // Mostrar margen si hay un elemento para ello
    const margenElement = document.getElementById("margen-info")
    if (margenElement) {
      margenElement.textContent = `Margen: ${margen}%`
    }
  }
}
