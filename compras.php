<?php
require_once 'config.php';
requireAuth();

$message = '';
$error = '';

// Procesar formulario de compra
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $action = $_POST['action'] ?? '';
        if ($action === 'create_purchase') {
            $proveedor_id = (int)($_POST['proveedor_id'] ?? 0) ?: null;
            $productos = json_decode($_POST['productos'] ?? '[]', true);
            $metodo_pago = cleanInput($_POST['metodo_pago'] ?? 'efectivo');

            if (empty($productos)) {
                $error = 'Debe agregar al menos un producto';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Generar número de compra
                    $numero_compra = 'C' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                    // Calcular totales
                    $subtotal = 0;
                    foreach ($productos as $producto) {
                        $subtotal += $producto['cantidad'] * $producto['costo'];
                    }
                    $impuestos = $subtotal * 0.19; // IVA 19%
                    $total = $subtotal + $impuestos;

                    // Insertar compra
                    $stmt = $pdo->prepare("INSERT INTO compras (numero_compra, proveedor_id, usuario_id, subtotal, impuestos, total, metodo_pago) VALUES (?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$numero_compra, $proveedor_id, $_SESSION['user_id'], $subtotal, $impuestos, $total, $metodo_pago]);
                    $compra_id = $pdo->lastInsertId();

                    // Insertar detalles y actualizar stock
                    foreach ($productos as $producto) {
                        $stmt = $pdo->prepare("INSERT INTO detalle_compras (compra_id, producto_id, cantidad, costo_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                        $subtotal_item = $producto['cantidad'] * $producto['costo'];
                        $stmt->execute([$compra_id, $producto['id'], $producto['cantidad'], $producto['costo'], $subtotal_item]);

                        // Actualizar costo de compra (opcional mantener último costo)
                        $stmt = $pdo->prepare("UPDATE productos SET precio_compra = ?, stock = stock + ? WHERE id = ?");
                        $stmt->execute([$producto['costo'], $producto['cantidad'], $producto['id']]);

                        // Registrar movimiento de inventario
                        $stmt = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, tipo_movimiento, cantidad, motivo, usuario_id) VALUES (?, 'entrada', ?, ?, ?)");
                        $stmt->execute([$producto['id'], $producto['cantidad'], "Compra #$numero_compra", $_SESSION['user_id']]);
                    }

                    $pdo->commit();
                    $message = "Compra #$numero_compra registrada exitosamente";
                } catch (PDOException $e) {
                    $pdo->rollBack();
                    $error = 'Error al procesar la compra: ' . $e->getMessage();
                }
            }
        }
    }
}

// Obtener productos activos
$productos = $pdo->query("SELECT p.*, c.nombre as categoria_nombre FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.activo = 1 ORDER BY p.nombre")->fetchAll();

// Obtener proveedores
$proveedores = $pdo->query("SELECT * FROM proveedores WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Obtener compras recientes
$compras_recientes = $pdo->query("
    SELECT co.*, pr.nombre as proveedor_nombre, u.nombre as usuario_nombre 
    FROM compras co 
    LEFT JOIN proveedores pr ON co.proveedor_id = pr.id 
    LEFT JOIN usuarios u ON co.usuario_id = u.id 
    ORDER BY co.fecha_compra DESC 
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Compras - Sistema Licorería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <!-- Formulario de compra -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Nueva Compra</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>

                        <form method="POST" id="compraForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="create_purchase">
                            <input type="hidden" name="productos" id="productosJson">

                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="proveedor_id" class="form-label">Proveedor</label>
                                    <select class="form-control" id="proveedor_id" name="proveedor_id">
                                        <option value="">Seleccionar proveedor</option>
                                        <?php foreach ($proveedores as $prov): ?>
                                            <option value="<?php echo $prov['id']; ?>"><?php echo htmlspecialchars($prov['nombre']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label for="metodo_pago" class="form-label">Método de Pago</label>
                                    <select class="form-control" id="metodo_pago" name="metodo_pago" required>
                                        <option value="efectivo">Efectivo</option>
                                        <option value="tarjeta">Tarjeta</option>
                                        <option value="transferencia">Transferencia</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Búsqueda de productos -->
                            <div class="mb-3">
                                <label class="form-label">Buscar Producto</label>
                                <input type="text" class="form-control" id="buscarProducto" placeholder="Buscar por código o nombre...">
                            </div>

                            <!-- Lista de productos en la compra -->
                            <div class="table-responsive mb-3">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Costo</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productosCompra">
                                        <tr id="noProductos">
                                            <td colspan="5" class="text-center text-muted">No hay productos agregados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Totales -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card bg-light">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between">
                                                <span>Subtotal:</span>
                                                <span id="subtotalDisplay">$0.00</span>
                                            </div>
                                            <div class="d-flex justify-content-between">
                                                <span>IVA (19%):</span>
                                                <span id="ivaDisplay">$0.00</span>
                                            </div>
                                            <hr>
                                            <div class="d-flex justify-content-between fw-bold">
                                                <span>Total:</span>
                                                <span id="totalDisplay">$0.00</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary btn-lg w-100" id="btnProcesarCompra" disabled>
                                Registrar Compra
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Lista de productos disponibles -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Productos</h5>
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($productos as $producto): ?>
                            <div class="card mb-2 producto-item" data-producto='<?php echo htmlspecialchars(json_encode($producto)); ?>'>
                                <div class="card-body p-2">
                                    <h6 class="card-title mb-1"><?php echo htmlspecialchars($producto['nombre']); ?></h6>
                                    <p class="card-text small mb-1">
                                        <strong>Código:</strong> <?php echo htmlspecialchars($producto['codigo']); ?><br>
                                        <strong>Compra actual:</strong> $<?php echo number_format($producto['precio_compra'], 2); ?><br>
                                        <strong>Stock:</strong> <?php echo $producto['stock']; ?>
                                    </p>
                                    <button type="button" class="btn btn-sm btn-primary w-100" onclick="agregarProducto(<?php echo htmlspecialchars(json_encode($producto)); ?>)">
                                        Agregar
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Compras recientes -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Compras Recientes</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Número</th>
                                        <th>Proveedor</th>
                                        <th>Total</th>
                                        <th>Método Pago</th>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($compras_recientes as $compra): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($compra['numero_compra']); ?></td>
                                        <td><?php echo htmlspecialchars($compra['proveedor_nombre'] ?? 'N/A'); ?></td>
                                        <td>$<?php echo number_format($compra['total'], 2); ?></td>
                                        <td><?php echo ucfirst($compra['metodo_pago']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($compra['fecha_compra'])); ?></td>
                                        <td><?php echo htmlspecialchars($compra['usuario_nombre']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/compras.js"></script>
</body>
</html>
