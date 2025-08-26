// JS para gestión de Clientes
const bootstrap = window.bootstrap

function editarCliente(cliente) {
  document.getElementById('modalTitle').textContent = 'Editar Cliente'
  document.getElementById('formAction').value = 'update'
  document.getElementById('clienteId').value = cliente.id
  document.getElementById('nombre').value = cliente.nombre || ''
  document.getElementById('apellido').value = cliente.apellido || ''
  document.getElementById('documento').value = cliente.documento || ''
  document.getElementById('telefono').value = cliente.telefono || ''
  document.getElementById('email').value = cliente.email || ''
  document.getElementById('direccion').value = cliente.direccion || ''
  new bootstrap.Modal(document.getElementById('clienteModal')).show()
}

function eliminarCliente(id, nombreCompleto) {
  if (confirm(`¿Está seguro de eliminar el cliente "${nombreCompleto}"?`)) {
    document.getElementById('deleteId').value = id
    document.getElementById('deleteForm').submit()
  }
}

// Reset al cerrar modal
const modalCliente = document.getElementById('clienteModal')
if (modalCliente) {
  modalCliente.addEventListener('hidden.bs.modal', () => {
    document.getElementById('clienteForm').reset()
    document.getElementById('modalTitle').textContent = 'Nuevo Cliente'
    document.getElementById('formAction').value = 'create'
    document.getElementById('clienteId').value = ''
  })
}
