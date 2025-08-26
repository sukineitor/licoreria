// JS para gestión de Proveedores
const bootstrap = window.bootstrap

function editarProveedor(proveedor) {
  document.getElementById('modalTitle').textContent = 'Editar Proveedor'
  document.getElementById('formAction').value = 'update'
  document.getElementById('proveedorId').value = proveedor.id
  document.getElementById('nombre').value = proveedor.nombre || ''
  document.getElementById('contacto').value = proveedor.contacto || ''
  document.getElementById('telefono').value = proveedor.telefono || ''
  document.getElementById('email').value = proveedor.email || ''
  document.getElementById('direccion').value = proveedor.direccion || ''
  new bootstrap.Modal(document.getElementById('proveedorModal')).show()
}

function eliminarProveedor(id, nombre) {
  if (confirm(`¿Está seguro de eliminar el proveedor "${nombre}"?`)) {
    document.getElementById('deleteId').value = id
    document.getElementById('deleteForm').submit()
  }
}

// Reset al cerrar modal
const modal = document.getElementById('proveedorModal')
if (modal) {
  modal.addEventListener('hidden.bs.modal', () => {
    document.getElementById('proveedorForm').reset()
    document.getElementById('modalTitle').textContent = 'Nuevo Proveedor'
    document.getElementById('formAction').value = 'create'
    document.getElementById('proveedorId').value = ''
  })
}
