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
            $apellido = trim(cleanInput($_POST['apellido'] ?? ''));
            $documento = trim(cleanInput($_POST['documento'] ?? ''));
            $telefono = cleanInput($_POST['telefono'] ?? '');
            $email = cleanInput($_POST['email'] ?? '');
            $direccion = cleanInput($_POST['direccion'] ?? '');

            // Validaciones básicas
            if ($nombre === '') {
                $error = 'El nombre es requerido';
            } elseif (preg_match('/\\d/', $nombre) || ($apellido !== '' && preg_match('/\\d/', $apellido))) {
                $error = 'El nombre y apellido no deben contener números';
            } else {
                try {
                    // Prevención de duplicados
                    if ($action === 'create') {
                        if ($documento !== '') {
                            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE documento = ? AND activo = 1 LIMIT 1');
                            $stmt->execute([$documento]);
                            if ($stmt->fetch()) throw new Exception('Ya existe un cliente con el mismo documento');
                        } else {
                            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE nombre = ? AND apellido = ? AND activo = 1 LIMIT 1');
                            $stmt->execute([$nombre, $apellido]);
                            if ($stmt->fetch()) throw new Exception('Ya existe un cliente con el mismo nombre y apellido');
                        }
                        $stmt = $pdo->prepare("INSERT INTO clientes (nombre, apellido, documento, telefono, email, direccion) VALUES (?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$nombre, $apellido, $documento, $telefono, $email, $direccion]);
                        $message = 'Cliente creado exitosamente';
                    } else {
                        $id = (int)($_POST['id'] ?? 0);
                        if ($documento !== '') {
                            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE documento = ? AND id <> ? AND activo = 1 LIMIT 1');
                            $stmt->execute([$documento, $id]);
                            if ($stmt->fetch()) throw new Exception('Otro cliente ya usa este documento');
                        } else {
                            $stmt = $pdo->prepare('SELECT id FROM clientes WHERE nombre = ? AND apellido = ? AND id <> ? AND activo = 1 LIMIT 1');
                            $stmt->execute([$nombre, $apellido, $id]);
                            if ($stmt->fetch()) throw new Exception('Otro cliente con el mismo nombre y apellido ya existe');
                        }
                        $stmt = $pdo->prepare("UPDATE clientes SET nombre = ?, apellido = ?, documento = ?, telefono = ?, email = ?, direccion = ? WHERE id = ?");
                        $stmt->execute([$nombre, $apellido, $documento, $telefono, $email, $direccion, $id]);
                        $message = 'Cliente actualizado exitosamente';
                    }
                } catch (Exception $e) {
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE clientes SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Cliente eliminado exitosamente';
        }
    }
}

// Obtener clientes
$stmt = $pdo->query("SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre, apellido");
$clientes = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clientes - Sistema Elixir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Clientes</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#clienteModal">
                Nuevo Cliente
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
                        <th>Documento</th>
                        <th>Teléfono</th>
                        <th>Email</th>
                        <th>Dirección</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($clientes as $cliente): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['documento']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['telefono']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['email']); ?></td>
                        <td><?php echo htmlspecialchars($cliente['direccion']); ?></td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editarCliente(<?php echo htmlspecialchars(json_encode($cliente)); ?>)">
                                Editar
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarCliente(<?php echo $cliente['id']; ?>, '<?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?>')">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal para crear/editar cliente -->
    <div class="modal fade" id="clienteModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="clienteForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="clienteId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nuevo Cliente</h5>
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
                                    <label for="apellido" class="form-label">Apellido</label>
                                    <input type="text" class="form-control" id="apellido" name="apellido" pattern="[A-Za-zÀ-ÿ\s]+" title="Solo letras y espacios">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="documento" class="form-label">Documento</label>
                                    <input type="text" class="form-control" id="documento" name="documento">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="telefono" class="form-label">Teléfono</label>
                                    <input type="text" class="form-control" id="telefono" name="telefono">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email</label>
                                    <input type="email" class="form-control" id="email" name="email">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="direccion" class="form-label">Dirección</label>
                                    <input type="text" class="form-control" id="direccion" name="direccion">
                                </div>
                            </div>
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
    <script src="assets/clientes.js"></script>
</body>
</html>
