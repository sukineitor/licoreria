// JavaScript para gestión de categorías

// Import Bootstrap
const bootstrap = window.bootstrap

function editarCategoria(categoria) {
  document.getElementById("modalTitle").textContent = "Editar Categoría"
  document.getElementById("formAction").value = "update"
  document.getElementById("categoriaId").value = categoria.id
  document.getElementById("nombre").value = categoria.nombre
  document.getElementById("descripcion").value = categoria.descripcion || ""

  new bootstrap.Modal(document.getElementById("categoriaModal")).show()
}

function eliminarCategoria(id, nombre) {
  if (confirm(`¿Está seguro de eliminar la categoría "${nombre}"?`)) {
    document.getElementById("deleteId").value = id
    document.getElementById("deleteForm").submit()
  }
}

// Limpiar formulario al cerrar modal
document.getElementById("categoriaModal").addEventListener("hidden.bs.modal", () => {
  document.getElementById("categoriaForm").reset()
  document.getElementById("modalTitle").textContent = "Nueva Categoría"
  document.getElementById("formAction").value = "create"
  document.getElementById("categoriaId").value = ""
})
