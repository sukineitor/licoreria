<?php
require_once 'config.php';
requireAuth();

$message = '';
$error = '';

// Procesar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create' || $action === 'update') {
            $codigo = cleanInput($_POST['codigo'] ?? '');
            $nombre = cleanInput($_POST['nombre'] ?? '');
            $descripcion = cleanInput($_POST['descripcion'] ?? '');
            $categoria_id = (int)($_POST['categoria_id'] ?? 0);
            $proveedor_id = (int)($_POST['proveedor_id'] ?? 0);
            $precio_compra = (float)($_POST['precio_compra'] ?? 0);
            $precio_venta = (float)($_POST['precio_venta'] ?? 0);
            $stock = (int)($_POST['stock'] ?? 0);
            $stock_minimo = (int)($_POST['stock_minimo'] ?? 5);
            
            if (empty($codigo) || empty($nombre) || $precio_compra <= 0 || $precio_venta <= 0) {
                $error = 'Todos los campos obligatorios deben ser completados';
            } else {
                try {
                    if ($action === 'create') {
                        $stmt = $pdo->prepare("INSERT INTO productos (codigo, nombre, descripcion, categoria_id, proveedor_id, precio_compra, precio_venta, stock, stock_minimo) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([$codigo, $nombre, $descripcion, $categoria_id ?: null, $proveedor_id ?: null, $precio_compra, $precio_venta, $stock, $stock_minimo]);
                        $message = 'Producto creado exitosamente';
                    } else {
                        $id = (int)($_POST['id'] ?? 0);
                        $stmt = $pdo->prepare("UPDATE productos SET codigo = ?, nombre = ?, descripcion = ?, categoria_id = ?, proveedor_id = ?, precio_compra = ?, precio_venta = ?, stock = ?, stock_minimo = ? WHERE id = ?");
                        $stmt->execute([$codigo, $nombre, $descripcion, $categoria_id ?: null, $proveedor_id ?: null, $precio_compra, $precio_venta, $stock, $stock_minimo, $id]);
                        $message = 'Producto actualizado exitosamente';
                    }
                } catch (PDOException $e) {
                    $error = 'Error: ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = $pdo->prepare("UPDATE productos SET activo = 0 WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Producto eliminado exitosamente';
        }
    }
}

// Obtener productos
$search = cleanInput($_GET['search'] ?? '');
$where = "WHERE p.activo = 1";
$params = [];

if ($search) {
    $where .= " AND (p.codigo LIKE ? OR p.nombre LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$stmt = $pdo->prepare("
    SELECT p.*, c.nombre as categoria_nombre, pr.nombre as proveedor_nombre 
    FROM productos p 
    LEFT JOIN categorias c ON p.categoria_id = c.id 
    LEFT JOIN proveedores pr ON p.proveedor_id = pr.id 
    $where 
    ORDER BY p.nombre
");
$stmt->execute($params);
$productos = $stmt->fetchAll();

// Obtener categorías y proveedores para el formulario
$categorias = $pdo->query("SELECT * FROM categorias WHERE activo = 1 ORDER BY nombre")->fetchAll();
$proveedores = $pdo->query("SELECT * FROM proveedores WHERE activo = 1 ORDER BY nombre")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Sistema Licorería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Gestión de Productos</h2>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productoModal">
                Nuevo Producto
            </button>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <!-- Búsqueda -->
        <div class="row mb-3">
            <div class="col-md-6">
                <form method="GET" class="d-flex">
                    <input type="text" class="form-control" name="search" placeholder="Buscar por código o nombre..." value="<?php echo htmlspecialchars($search); ?>">
                    <button type="submit" class="btn btn-outline-secondary ms-2">Buscar</button>
                </form>
            </div>
        </div>
        
        <!-- Tabla de productos -->
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Nombre</th>
                        <th>Categoría</th>
                        <th>Proveedor</th>
                        <th>Precio Compra</th>
                        <th>Precio Venta</th>
                        <th>Stock</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                    <tr class="<?php echo $producto['stock'] <= $producto['stock_minimo'] ? 'table-warning' : ''; ?>">
                        <td><?php echo htmlspecialchars($producto['codigo']); ?></td>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($producto['categoria_nombre'] ?? 'Sin categoría'); ?></td>
                        <td><?php echo htmlspecialchars($producto['proveedor_nombre'] ?? 'Sin proveedor'); ?></td>
                        <td>$<?php echo number_format($producto['precio_compra'], 2); ?></td>
                        <td>$<?php echo number_format($producto['precio_venta'], 2); ?></td>
                        <td>
                            <?php echo $producto['stock']; ?>
                            <?php if ($producto['stock'] <= $producto['stock_minimo']): ?>
                                <span class="badge bg-warning">Bajo</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="editarProducto(<?php echo htmlspecialchars(json_encode($producto)); ?>)">
                                Editar
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-danger" onclick="eliminarProducto(<?php echo $producto['id']; ?>, '<?php echo htmlspecialchars($producto['nombre']); ?>')">
                                Eliminar
                            </button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Modal para crear/editar producto -->
    <div class="modal fade" id="productoModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <form method="POST" id="productoForm">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="action" id="formAction" value="create">
                    <input type="hidden" name="id" id="productoId">
                    
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Nuevo Producto</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="codigo" class="form-label">Código *</label>
                                    <input type="text" class="form-control" id="codigo" name="codigo" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="nombre" class="form-label">Nombre *</label>
                                    <input type="text" class="form-control" id="nombre" name="nombre" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="descripcion" name="descripcion" rows="2"></textarea>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="categoria_id" class="form-label">Categoría</label>
                                    <select class="form-control" id="categoria_id" name="categoria_id">
                                        <option value="">Seleccionar categoría</option>
                                        <?php foreach ($categorias as $categoria): ?>
                                            <option value="<?php echo $categoria['id']; ?>"><?php echo htmlspecialchars($categoria['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="proveedor_id" class="form-label">Proveedor</label>
                                    <select class="form-control" id="proveedor_id" name="proveedor_id">
                                        <option value="">Seleccionar proveedor</option>
                                        <?php foreach ($proveedores as $proveedor): ?>
                                            <option value="<?php echo $proveedor['id']; ?>"><?php echo htmlspecialchars($proveedor['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="precio_compra" class="form-label">Precio Compra *</label>
                                    <input type="number" step="0.01" class="form-control" id="precio_compra" name="precio_compra" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="precio_venta" class="form-label">Precio Venta *</label>
                                    <input type="number" step="0.01" class="form-control" id="precio_venta" name="precio_venta" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stock" class="form-label">Stock Actual</label>
                                    <input type="number" class="form-control" id="stock" name="stock" value="0">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="stock_minimo" class="form-label">Stock Mínimo</label>
                                    <input type="number" class="form-control" id="stock_minimo" name="stock_minimo" value="5">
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
    <script src="assets/productos.js"></script>
</body>
</html>
