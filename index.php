<?php
require_once 'config.php';
requireAuth();

// Obtener estadísticas básicas
$stats = [];

// Total productos
$stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE activo = 1");
$stats['productos'] = $stmt->fetch()['total'];

// Productos con stock bajo
$stmt = $pdo->query("SELECT COUNT(*) as total FROM productos WHERE stock <= stock_minimo AND activo = 1");
$stats['stock_bajo'] = $stmt->fetch()['total'];

// Ventas del día
$stmt = $pdo->prepare("SELECT COUNT(*) as total, COALESCE(SUM(total), 0) as monto FROM ventas WHERE DATE(fecha_venta) = CURDATE()");
$stmt->execute();
$ventas_hoy = $stmt->fetch();
$stats['ventas_hoy'] = $ventas_hoy['total'];
$stats['monto_hoy'] = $ventas_hoy['monto'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sistema Licorería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>
<body>
    <?php include 'includes/navbar.php'; ?>
    
    <div class="container mt-4">
        <h2>Dashboard</h2>
        
        <div class="row">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <h5>Total Productos</h5>
                        <h3><?php echo $stats['productos']; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-warning text-white">
                    <div class="card-body">
                        <h5>Stock Bajo</h5>
                        <h3><?php echo $stats['stock_bajo']; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body">
                        <h5>Ventas Hoy</h5>
                        <h3><?php echo $stats['ventas_hoy']; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body">
                        <h5>Monto Hoy</h5>
                        <h3>$<?php echo number_format($stats['monto_hoy'], 2); ?></h3>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Accesos Rápidos</h5>
                    </div>
                    <div class="card-body">
                        <a href="ventas.php" class="btn btn-success mb-2 w-100">Nueva Venta</a>
                        <a href="productos.php" class="btn btn-primary mb-2 w-100">Gestionar Productos</a>
                        <a href="reporte_inventario.php" class="btn btn-info mb-2 w-100">Reporte de Inventario</a>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5>Productos con Stock Bajo</h5>
                    </div>
                    <div class="card-body">
                        <?php
                        $stmt = $pdo->query("SELECT nombre, stock, stock_minimo FROM productos WHERE stock <= stock_minimo AND activo = 1 LIMIT 5");
                        $productos_bajo = $stmt->fetchAll();
                        
                        if ($productos_bajo):
                            foreach ($productos_bajo as $producto):
                        ?>
                            <div class="alert alert-warning py-2">
                                <strong><?php echo $producto['nombre']; ?></strong><br>
                                Stock: <?php echo $producto['stock']; ?> / Mínimo: <?php echo $producto['stock_minimo']; ?>
                            </div>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <p class="text-muted">No hay productos con stock bajo</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
