<?php
require_once 'config.php';
requireAuth();

$message = '';
$error = '';

// Procesar formulario de venta
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Token de seguridad inválido';
    } else {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create_sale') {
            $cliente_id = (int)($_POST['cliente_id'] ?? 0) ?: null;
            $productos = json_decode($_POST['productos'] ?? '[]', true);
            $metodo_pago = cleanInput($_POST['metodo_pago'] ?? 'efectivo');
            $descuento = (float)($_POST['descuento'] ?? 0);

            if (!is_array($productos) || empty($productos)) {
                $error = 'Debe agregar al menos un producto';
            } else {
                try {
                    $pdo->beginTransaction();

                    // Normalizar y deduplicar líneas (sumando cantidades por producto)
                    $lineas = [];
                    foreach ($productos as $p) {
                        $pid = (int)($p['id'] ?? 0);
                        $cant = (int)($p['cantidad'] ?? 0);
                        if ($pid <= 0 || $cant <= 0) continue;
                        if (!isset($lineas[$pid])) $lineas[$pid] = 0;
                        $lineas[$pid] += $cant;
                    }
                    if (empty($lineas)) {
                        throw new Exception('Productos inválidos en la solicitud');
                    }

                    // Validar contra stock y tomar precios desde la BD
                    $subtotal = 0.0;
                    $detalles = [];
                    $placeholders = implode(',', array_fill(0, count($lineas), '?'));
                    $stmt = $pdo->prepare("SELECT id, precio_venta, stock, nombre FROM productos WHERE id IN ($placeholders) AND activo = 1 FOR UPDATE");
                    $stmt->execute(array_keys($lineas));
                    $dbProductosRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    $dbProductos = [];
                    foreach ($dbProductosRows as $r) { $dbProductos[(int)$r['id']] = $r; }

                    foreach ($lineas as $pid => $cantidad) {
                        if (!isset($dbProductos[$pid])) {
                            throw new Exception('Producto no encontrado o inactivo');
                        }
                        $row = $dbProductos[$pid];
                        $precio_unit = (float)$row['precio_venta'];
                        $stock_disp = (int)$row['stock'];
                        if ($cantidad > $stock_disp) {
                            throw new Exception('Stock insuficiente para "' . $row['nombre'] . '". Disponible: ' . $stock_disp);
                        }
                        $sub = $cantidad * $precio_unit;
                        $subtotal += $sub;
                        $detalles[] = [
                            'producto_id' => $pid,
                            'cantidad' => $cantidad,
                            'precio_unitario' => $precio_unit,
                            'subtotal' => $sub
                        ];
                    }

                    $impuestos = $subtotal * 0.19; // IVA 19%
                    $total = $subtotal + $impuestos - $descuento;

                    // Generar número de venta
                    $numero_venta = 'V' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

                    // Insertar venta
                    $stmt = $pdo->prepare("INSERT INTO ventas (numero_venta, cliente_id, usuario_id, subtotal, descuento, impuestos, total, metodo_pago) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                    $stmt->execute([$numero_venta, $cliente_id, $_SESSION['user_id'], $subtotal, $descuento, $impuestos, $total, $metodo_pago]);
                    $venta_id = $pdo->lastInsertId();

                    // Insertar detalles y actualizar stock
                    $stmtDet = $pdo->prepare("INSERT INTO detalle_ventas (venta_id, producto_id, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                    $stmtStock = $pdo->prepare("UPDATE productos SET stock = stock - ? WHERE id = ? AND stock >= ?");
                    $stmtMov = $pdo->prepare("INSERT INTO movimientos_inventario (producto_id, tipo_movimiento, cantidad, motivo, usuario_id) VALUES (?, 'salida', ?, ?, ?)");

                    foreach ($detalles as $d) {
                        $stmtDet->execute([$venta_id, $d['producto_id'], $d['cantidad'], $d['precio_unitario'], $d['subtotal']]);
                        $stmtStock->execute([$d['cantidad'], $d['producto_id'], $d['cantidad']]);
                        if ($stmtStock->rowCount() !== 1) {
                            throw new Exception('No se pudo descontar stock para un producto (cambio concurrente o stock insuficiente)');
                        }
                        $stmtMov->execute([$d['producto_id'], $d['cantidad'], "Venta #$numero_venta", $_SESSION['user_id']]);
                    }

                    $pdo->commit();
                    $message = "Venta #$numero_venta registrada exitosamente";
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $error = 'Error al procesar la venta: ' . $e->getMessage();
                }
            }
        }
    }
}

// Obtener productos activos
$productos = $pdo->query("SELECT p.*, c.nombre as categoria_nombre FROM productos p LEFT JOIN categorias c ON p.categoria_id = c.id WHERE p.activo = 1 AND p.stock > 0 ORDER BY p.nombre")->fetchAll();

// Obtener clientes
$clientes = $pdo->query("SELECT * FROM clientes WHERE activo = 1 ORDER BY nombre")->fetchAll();

// Obtener ventas recientes
$ventas_recientes = $pdo->query("
    SELECT v.*, c.nombre as cliente_nombre, u.nombre as usuario_nombre 
    FROM ventas v 
    LEFT JOIN clientes c ON v.cliente_id = c.id 
    LEFT JOIN usuarios u ON v.usuario_id = u.id 
    ORDER BY v.fecha_venta DESC 
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventas - Sistema Elixir</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="row">
            <!-- Formulario de venta -->
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Nueva Venta</h4>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo $message; ?></div>
                        <?php endif; ?>
                        
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo $error; ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" id="ventaForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="create_sale">
                            <input type="hidden" name="productos" id="productosJson">
                            
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="cliente_id" class="form-label">Cliente (Opcional)</label>
                                    <select class="form-control" id="cliente_id" name="cliente_id">
                                        <option value="">Cliente general</option>
                                        <?php foreach ($clientes as $cliente): ?>
                                            <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nombre'] . ' ' . $cliente['apellido']); ?></option>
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
                            
                            <!-- Lista de productos en la venta -->
                            <div class="table-responsive mb-3">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Producto</th>
                                            <th>Precio</th>
                                            <th>Cantidad</th>
                                            <th>Subtotal</th>
                                            <th>Acción</th>
                                        </tr>
                                    </thead>
                                    <tbody id="productosVenta">
                                        <tr id="noProductos">
                                            <td colspan="5" class="text-center text-muted">No hay productos agregados</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            
                            <!-- Totales -->
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="descuento" class="form-label">Descuento</label>
                                        <input type="number" step="0.01" class="form-control" id="descuento" name="descuento" value="0">
                                    </div>
                                </div>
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
                                            <div class="d-flex justify-content-between">
                                                <span>Descuento:</span>
                                                <span id="descuentoDisplay">$0.00</span>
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
                            
                            <button type="submit" class="btn btn-success btn-lg w-100" id="btnProcesarVenta" disabled>
                                Procesar Venta
                            </button>
                        </form>
                    </div>
                </div>
            </div>
            
            <!-- Lista de productos disponibles -->
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header">
                        <h5>Productos Disponibles</h5>
                    </div>
                    <div class="card-body" style="max-height: 600px; overflow-y: auto;">
                        <?php foreach ($productos as $producto): ?>
                            <div class="card mb-2 producto-item" data-producto='<?php echo htmlspecialchars(json_encode($producto)); ?>'>
                                <div class="card-body p-2">
                                    <h6 class="card-title mb-1"><?php echo htmlspecialchars($producto['nombre']); ?></h6>
                                    <p class="card-text small mb-1">
                                        <strong>Código:</strong> <?php echo htmlspecialchars($producto['codigo']); ?><br>
                                        <strong>Precio:</strong> $<?php echo number_format($producto['precio_venta'], 2); ?><br>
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
        
        <!-- Ventas recientes -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h5>Ventas Recientes</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>Número</th>
                                        <th>Cliente</th>
                                        <th>Total</th>
                                        <th>Método Pago</th>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ventas_recientes as $venta): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($venta['numero_venta']); ?></td>
                                        <td><?php echo htmlspecialchars($venta['cliente_nombre'] ?? 'Cliente general'); ?></td>
                                        <td>$<?php echo number_format($venta['total'], 2); ?></td>
                                        <td><?php echo ucfirst($venta['metodo_pago']); ?></td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($venta['fecha_venta'])); ?></td>
                                        <td><?php echo htmlspecialchars($venta['usuario_nombre']); ?></td>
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
    <script src="assets/ventas.js"></script>
</body>
</html>
