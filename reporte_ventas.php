<?php
require_once 'config.php';
requireAdmin();

$desde = cleanInput($_GET['desde'] ?? date('Y-m-01'));
$hasta_default = date('Y-m-d');
$hasta = cleanInput($_GET['hasta'] ?? $hasta_default);
$metodo = cleanInput($_GET['metodo'] ?? '');

$where = 'WHERE 1=1';
$params = [];
if ($desde) { $where .= ' AND DATE(v.fecha_venta) >= ?'; $params[] = $desde; }
if ($hasta) { $where .= ' AND DATE(v.fecha_venta) <= ?'; $params[] = $hasta; }
if ($metodo) { $where .= ' AND v.metodo_pago = ?'; $params[] = $metodo; }

// Resumen
$stmt = $pdo->prepare("SELECT COUNT(*) as cant, COALESCE(SUM(v.total),0) as total, COALESCE(SUM(v.subtotal),0) as subtotal, COALESCE(SUM(v.impuestos),0) as impuestos, COALESCE(SUM(v.descuento),0) as descuento
                       FROM ventas v $where");
$stmt->execute($params);
$resumen = $stmt->fetch();

// Listado
$stmt = $pdo->prepare("SELECT v.*, c.nombre AS cliente_nombre, u.nombre AS usuario_nombre
                       FROM ventas v
                       LEFT JOIN clientes c ON v.cliente_id = c.id
                       JOIN usuarios u ON v.usuario_id = u.id
                       $where ORDER BY v.fecha_venta DESC");
$stmt->execute($params);
$ventas = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reporte de Ventas</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/style.css" rel="stylesheet">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<div class="container mt-4">
  <h2>Reporte de Ventas</h2>

  <form class="row g-2 my-3" method="get">
    <div class="col-md-3">
      <label class="form-label">Desde</label>
      <input type="date" class="form-control" name="desde" value="<?php echo htmlspecialchars($desde); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Hasta</label>
      <input type="date" class="form-control" name="hasta" value="<?php echo htmlspecialchars($hasta); ?>">
    </div>
    <div class="col-md-3">
      <label class="form-label">Método de pago</label>
      <select name="metodo" class="form-control">
        <option value="">Todos</option>
        <option value="efectivo" <?php echo $metodo==='efectivo'?'selected':''; ?>>Efectivo</option>
        <option value="tarjeta" <?php echo $metodo==='tarjeta'?'selected':''; ?>>Tarjeta</option>
        <option value="transferencia" <?php echo $metodo==='transferencia'?'selected':''; ?>>Transferencia</option>
      </select>
    </div>
    <div class="col-md-3 d-flex align-items-end">
      <button class="btn btn-outline-secondary w-100" type="submit">Filtrar</button>
    </div>
  </form>

  <div class="row g-3 mb-3">
    <div class="col-md-3">
      <div class="card bg-success text-white"><div class="card-body"><div>Ventas</div><div class="fs-4"><?php echo (int)$resumen['cant']; ?></div></div></div>
    </div>
    <div class="col-md-3">
      <div class="card bg-primary text-white"><div class="card-body"><div>Total</div><div class="fs-4">$<?php echo number_format($resumen['total'],2); ?></div></div></div>
    </div>
    <div class="col-md-3">
      <div class="card bg-info text-white"><div class="card-body"><div>Subtotal</div><div class="fs-4">$<?php echo number_format($resumen['subtotal'],2); ?></div></div></div>
    </div>
    <div class="col-md-3">
      <div class="card bg-warning text-white"><div class="card-body"><div>Impuestos</div><div class="fs-4">$<?php echo number_format($resumen['impuestos'],2); ?></div></div></div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-striped table-sm">
      <thead>
        <tr>
          <th>Fecha</th>
          <th>Número</th>
          <th>Cliente</th>
          <th>Método</th>
          <th>Subtotal</th>
          <th>Descuento</th>
          <th>Impuestos</th>
          <th>Total</th>
          <th>Usuario</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ventas as $v): ?>
        <tr>
          <td><?php echo date('d/m/Y H:i', strtotime($v['fecha_venta'])); ?></td>
          <td><?php echo htmlspecialchars($v['numero_venta']); ?></td>
          <td><?php echo htmlspecialchars($v['cliente_nombre'] ?? 'Cliente general'); ?></td>
          <td><?php echo ucfirst($v['metodo_pago']); ?></td>
          <td>$<?php echo number_format($v['subtotal'], 2); ?></td>
          <td>$<?php echo number_format($v['descuento'], 2); ?></td>
          <td>$<?php echo number_format($v['impuestos'], 2); ?></td>
          <td class="fw-bold">$<?php echo number_format($v['total'], 2); ?></td>
          <td><?php echo htmlspecialchars($v['usuario_nombre']); ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
