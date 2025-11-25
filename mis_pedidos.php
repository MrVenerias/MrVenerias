<?php
require 'db.php';

// Inicializar variables
$pedido = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['order_code'] ?? '');

    if ($codigo !== '') {
        $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_code = ?");
        $stmt->execute([$codigo]);
        $pedido = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$pedido) {
            $error = "⚠️ No se encontró un pedido con ese código.";
        }
    } else {
        $error = "⚠️ Ingresa un código de pedido válido.";
    }
}

// Función para traducir estado con badges
function traducirEstado($estado) {
    switch ($estado) {
        case 'pending': return "<span class='badge bg-warning text-dark px-3 py-2'><i class='bi bi-hourglass-split'></i> Pendiente</span>";
        case 'ready': return "<span class='badge bg-orange px-3 py-2' style='background:#ff9800;'><i class='bi bi-bag-check'></i> Listo</span>";
        case 'paid': return "<span class='badge bg-success px-3 py-2'><i class='bi bi-cash-stack'></i> Pagado</span>";
        case 'delivered': return "<span class='badge bg-primary px-3 py-2'><i class='bi bi-truck'></i> Entregado</span>";
        default: return ucfirst($estado);
    }
}

// Función para obtener items del pedido
function getOrderItems($pdo, $orderId) {
    $sql = "SELECT oi.*, p.name, p.image 
            FROM order_items oi
            JOIN products p ON oi.product_id = p.id
            WHERE oi.order_id = ?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$orderId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Mis Pedidos - SnapUCH</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
  <style>
    body { background-color:#f4f6f9; font-family:'Segoe UI', Tahoma, sans-serif; }
    .navbar { background-color:#003366; }
    .navbar-brand { color:white !important; font-weight:bold; }
    .card { border-radius:15px; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
    .btn-blue {
      background: linear-gradient(135deg,#003366,#00509e);
      color:white;
      border:none;
      border-radius:30px;
      padding:0.6rem 1.4rem;
      font-weight:500;
    }
    .btn-blue:hover {
      background: linear-gradient(135deg,#001f4d,#003366);
      transform: translateY(-1px);
    }
    .product-img { height:55px; border-radius:10px; }
    .table th { background:#003366; color:white; text-align:center; }
    .table td { vertical-align:middle; text-align:center; }
  </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg">
  <div class="container-fluid">
    <a class="navbar-brand" href="index.php"><i class="bi bi-basket"></i> SnapUCH</a>
  </div>
</nav>

<div class="container py-5">
  <h2 class="mb-4 text-center fw-bold text-primary"><i class="bi bi-box-seam"></i> Consultar mi Pedido</h2>

  <!-- Formulario de búsqueda -->
  <div class="card p-4 mb-4">
    <form method="post" class="d-flex flex-wrap gap-2">
      <input type="text" name="order_code" class="form-control" placeholder="Ingresa tu código de pedido" required>
      <button type="submit" class="btn btn-blue"><i class="bi bi-search"></i> Buscar</button>
      <a href="index.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Volver al Catálogo</a>
    </form>
  </div>

  <!-- Errores -->
  <?php if ($error): ?>
    <div class="alert alert-warning text-center"><?= $error ?></div>
  <?php endif; ?>

  <!-- Resultado del pedido -->
  <?php if ($pedido): ?>
    <div class="card p-4">
      <h5><strong>Código:</strong> <?= htmlspecialchars($pedido['order_code']) ?></h5>
      <p><strong>Cliente:</strong> <?= htmlspecialchars($pedido['customer_name']) ?></p>
      <p><strong>Teléfono:</strong> <?= htmlspecialchars($pedido['customer_phone']) ?></p>
      <p><strong>Total:</strong> S/ <?= number_format($pedido['total'],2) ?></p>
      <p><strong>Estado:</strong> <?= traducirEstado($pedido['status']) ?></p>
      <p><strong>Fecha:</strong> <?= $pedido['created_at'] ?></p>

      <h6 class="mt-3 fw-bold">🛒 Productos:</h6>
      <div class="table-responsive">
        <table class="table table-bordered align-middle shadow-sm">
          <thead>
            <tr>
              <th>Imagen</th>
              <th>Producto</th>
              <th>Cantidad</th>
              <th>Precio Unitario</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php 
            $items = getOrderItems($pdo, $pedido['id']);
            foreach ($items as $it): 
              $subtotal = $it['quantity'] * $it['price'];
            ?>
            <tr>
              <td><img src="<?= htmlspecialchars($it['image']) ?>" class="product-img"></td>
              <td><?= htmlspecialchars($it['name']) ?></td>
              <td><?= $it['quantity'] ?></td>
              <td>S/ <?= number_format($it['price'],2) ?></td>
              <td><strong>S/ <?= number_format($subtotal,2) ?></strong></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
