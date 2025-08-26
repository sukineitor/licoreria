<?php
require_once 'config.php';
requireAdmin();

$message = '';
$error = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create' || $action === 'update') {
            $nombre = trim(cleanInput($_POST['nombre'] ?? ''));
            $contacto = trim(cleanInput($_POST['contacto'] ?? ''));
            $telefono = cleanInput($_POST['telefono'] ?? '');
            $email = cleanInput($_POST['email'] ?? '');
            $direccion = cleanInput($_POST['direccion'] ?? '');

            if ($nombre === '') {
                $error = 'El nombre es requerido';
            } elseif (preg_match('/\\d/', $nombre) || ($contacto !== '' && preg_match('/\\d/', $contacto))) {
                $error = 'Nombre y contacto no deben contener números';
            } else {
                try {
                    if ($action === 'create') {
                        // Duplicado por nombre
                        $stmt = $pdo->prepare('SELECT id FROM proveedores WHERE nombre = ? AND activo = 1 LIMIT 1');
                        $stmt->execute([$nombre]);
                        if ($stmt->fetch()) throw new Exception('Ya existe un proveedor con ese nombre');

                        $stmt = $pdo->prepare("INSERT INTO proveedores (nombre, contacto, telefono, email, direccion) VALUES (?, ?, ?, ?, ?)");
                        $stmt->execute([$nombre, $contacto, $telefono, $email, $direccion]);
                        $message = 'Proveedor creado exitosamente';
                    } else {
                        $id = (int)($_POST['id'] ?? 0);
                        $stmt = $pdo->prepare('SELECT id FROM proveedores WHERE nombre = ? AND id <> ? AND activo = 1 LIMIT 1');
                        $stmt->execute([$nombre, $id]);
                        if ($stmt->fetch()) throw new Exception('Otro proveedor con ese nombre ya existe');

                        $stmt = $pdo->prepare("UPDATE proveedores SET nombre = ?, contacto = ?, telefono = ?, email = ?, direccion = ? WHERE id = ?");
                        $stmt->execute([$nombre, $contacto, $telefono, $email, $direccion, $id]);
                        $message = 'Proveedor actualizado exitosamente';
                    }
                } catch (Exception $e) {
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE proveedores SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Proveedor eliminado exitosamente';
        }
    }
}

// Obtener proveedores
$stmt = $pdo->query("SELECT * FROM proveedores WHERE activo = 1 ORDER BY nombre");
$proveedores = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proveedores - Sistema Elixir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Proveedores</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#proveedorModal">
                Nuevo Proveedor
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Contacto</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Dirección</th>
                        <th>Fecha Creación</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($proveedores as $proveedor): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($proveedor['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($proveedor['contacto']); ?></td>
                        <td><?php echo htmlspecialchars($proveedor['telefono']); ?></td>
                        <td><?php echo htmlspecialchars($proveedor['email']); ?></td>
                        <td><?php echo htmlspecialchars($proveedor['direccion']); ?></td>
                        <td><?php echo date('d/m/Y', strtotime($proveedor['fecha_creacion'])); ?></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editarProveedor(<?php echo htmlspecialchars(json_encode($proveedor)); ?>)">
                                Editar
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarProveedor(<?php echo $proveedor['id']; ?>, '<?php echo htmlspecialchars($proveedor['nombre']); ?>')">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal para crear/editar proveedor -->
    <div class="modal fade" id="proveedorModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="proveedorForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="proveedorId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nuevo Proveedor</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" required pattern="[A-Za-zÀ-ÿ\s]+" title="Solo letras y espacios">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="contacto" class="form-label">Persona de Contacto</label>
                                    <input type="text" class="form-control" id="contacto" name="contacto" pattern="[A-Za-zÀ-ÿ\s]+" title="Solo letras y espacios">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control" id="telefono" name="telefono">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="direccion" class="form-label">Dirección</label>
                            <textarea class="form-control" id="direccion" name="direccion" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Form para eliminar -->
    <form method="POST" id="deleteForm" style="display: none;">
        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/proveedores.js"></script>
</body>
</html>
