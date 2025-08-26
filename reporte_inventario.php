<?php
require_once 'config.php';
requireAdmin();

$search = cleanInput($_GET['search'] ?? '');
$where = 'WHERE p.activo = 1';
$params = [];
if ($search) {
    $where .= ' AND (p.codigo LIKE ? OR p.nombre LIKE ?)';
    $params = ["%$search%", "%$search%"]; 
}

$stmt = $pdo->prepare("SELECT p.*, c.nombre AS categoria_nombre, pr.nombre AS proveedor_nombre
                       FROM productos p
                       LEFT JOIN categorias c ON p.categoria_id = c.id
                       LEFT JOIN proveedores pr ON p.proveedor_id = pr.id
                       $where ORDER BY p.nombre");
$stmt->execute($params);
$productos = $stmt->fetchAll();

// Movimientos recientes
$movs = $pdo->query("SELECT m.*, p.nombre AS producto_nombre, u.nombre AS usuario_nombre
                     FROM movimientos_inventario m
                     JOIN productos p ON m.producto_id = p.id
                     JOIN usuarios u ON m.usuario_id = u.id
                     ORDER BY m.fecha_movimiento DESC LIMIT 20")->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reporte de Inventario</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="container mt-4">
  <h2>Reporte de Inventario</h2>

  <form class="row g-2 my-3" method="get">
    <div class="col-md-6">
      <input class="form-control" name="search" placeholder="Buscar por código o nombre" value="<?php echo htmlspecialchars($search); ?>">
    </div>
    <div class="col-md-2">
      <button class="btn btn-outline-secondary w-100" type="submit">Buscar</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped table-sm">
      <thead>
        <tr>
          <th>Código</th>
          <th>Producto</th>
          <th>Categoría</th>
          <th>Proveedor</th>
          <th>Stock</th>
          <th>Stock Mínimo</th>
          <th>Precio Compra</th>
          <th>Precio Venta</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($productos as $p): ?>
        <tr class="<?php echo $p['stock'] <= $p['stock_minimo'] ? 'table-warning' : '';?>">
          <td><?php echo htmlspecialchars($p['codigo']); ?></td>
          <td><?php echo htmlspecialchars($p['nombre']); ?></td>
          <td><?php echo htmlspecialchars($p['categoria_nombre'] ?? ''); ?></td>
          <td><?php echo htmlspecialchars($p['proveedor_nombre'] ?? ''); ?></td>
          <td><?php echo $p['stock']; ?></td>
          <td><?php echo $p['stock_minimo']; ?></td>
          <td>$<?php echo number_format($p['precio_compra'], 2); ?></td>
          <td>$<?php echo number_format($p['precio_venta'], 2); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <h4 class="mt-4">Movimientos recientes</h4>
  <div class="table-responsive">
    <table class="table table-sm">
      <thead>
        <tr>
          <th>Fecha</th>
          <th>Producto</th>
          <th>Tipo</th>
          <th>Cantidad</th>
          <th>Motivo</th>
          <th>Usuario</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($movs as $m): ?>
        <tr>
          <td><?php echo date('d/m/Y H:i', strtotime($m['fecha_movimiento'])); ?></td>
          <td><?php echo htmlspecialchars($m['producto_nombre']); ?></td>
          <td><?php echo ucfirst($m['tipo_movimiento']); ?></td>
          <td><?php echo $m['cantidad']; ?></td>
          <td><?php echo htmlspecialchars($m['motivo']); ?></td>
          <td><?php echo htmlspecialchars($m['usuario_nombre']); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
