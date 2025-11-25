<?php
require 'db.php';

// ------------------------------
// VALIDAR CARRITO
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['cart'])) {
    header('Location: index.php');
    exit;
}

$cart = json_decode($_POST['cart'], true);
if (!$cart || count($cart) == 0) {
    header('Location: index.php');
    exit;
}

// ------------------------------
// PASO 1 → FORMULARIO DE DATOS
// ------------------------------
if (!isset($_POST['customer_name'])):
?>
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>Checkout - Cafetería UCH</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f8f9fa; font-family: 'Segoe UI', sans-serif; }
.card { border-radius:0.8rem; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
.btn-main { background:#444; color:white; transition:0.3s; }
.btn-main:hover { background:#222; color:white; }
.total-box { background:#e9ecef; color:#333; padding:12px; border-radius:8px; text-align:right; font-size:1.2rem; font-weight:500; }
.table th, .table td { vertical-align:middle; }
h5 { font-weight:600; }
</style>
</head>
<body>
<div class="container py-5">
  <div class="row g-4">

    <!-- RESUMEN DEL PEDIDO -->
    <div class="col-md-6">
      <div class="card h-100 p-3">
        <h5 class="mb-3">Resumen del pedido</h5>
        <table class="table table-borderless align-middle">
          <thead>
            <tr class="text-muted">
              <th>Imagen</th>
              <th>Producto</th>
              <th>Cant.</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php $total=0; foreach($cart as $it): $subtotal=$it['price']*$it['qty']; $total+=$subtotal; ?>
            <tr>
              <td><img src="<?= $it['image'] ?>" style="height:50px; border-radius:6px;"></td>
              <td><?= $it['name'] ?></td>
              <td><?= $it['qty'] ?></td>
              <td>S/ <?= number_format($subtotal,2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="total-box mt-3">
          Total a pagar: S/ <?= number_format($total,2) ?>
        </div>
      </div>
    </div>

    <!-- FORMULARIO DE DATOS -->
    <div class="col-md-6">
      <div class="card h-100 p-4">
        <h5 class="mb-3">Tus datos</h5>
        <form method="post">
          <div class="mb-3">
            <label class="form-label">Nombre completo</label>
            <input type="text" name="customer_name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Correo institucional</label>
            <input type="email" name="customer_email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="form-label">Celular</label>
            <input type="text" name="customer_phone" class="form-control" required>
          </div>
          <input type="hidden" name="cart" value='<?= json_encode($cart) ?>'>
          <button class="btn btn-main w-100 mt-2">Continuar</button>
        </form>
      </div>
    </div>

  </div>
</div>
</body>
</html>
<?php exit; endif; ?>

<?php
// ------------------------------
// PASO 2 → SUBIDA DE COMPROBANTE
// ------------------------------
$customer_name  = $_POST['customer_name'];
$customer_email = $_POST['customer_email'];
$customer_phone = $_POST['customer_phone'];

$total = 0;
foreach ($cart as $it) $total += $it['price'] * $it['qty'];

// SI YA SUBIÓ EL COMPROBANTE →
if (isset($_POST['upload_receipt'])) {
    $file = $_FILES['receipt'];
    $filename = time() . "_" . $file['name'];
    move_uploaded_file($file['tmp_name'], "receipts/" . $filename);

    $pdo->beginTransaction();
    $order_code = "UCH" . time();

    $stmt = $pdo->prepare("
        INSERT INTO orders (
            order_code, customer_name, customer_phone, customer_email, 
            total, status, status_pago, comprobante_img
        ) VALUES (?, ?, ?, ?, ?, 'pendiente', 'pendiente_pago', ?)
    ");
    $stmt->execute([$order_code, $customer_name, $customer_phone, $customer_email, $total, $filename]);

    $order_id = $pdo->lastInsertId();

    $ins = $pdo->prepare("INSERT INTO order_items (order_id, product_id, quantity, price)
                          VALUES (?, ?, ?, ?)");
    foreach ($cart as $it) {
        $ins->execute([$order_id, $it['id'], $it['qty'], $it['price']]);
    }
    $pdo->commit();

// -----------------------------------------
// Generar líneas de productos ANTES de limpiar
// -----------------------------------------
$productLines = "";
foreach ($cart as $it) {
    $productLines .= "- {$it['name']} (x{$it['qty']})\n";
}

$waMessage =
"📢 *Nuevo pedido con comprobante Yape*\n".
"👤 Alumno: $customer_name\n".
"📱 Celular: $customer_phone\n".
"📧 Correo: $customer_email\n".
"🧾 Código Pedido: $order_id\n".
"🛍 Productos:\n$productLines\n".
"💵 Total: S/ " . number_format($total,2);

$cafeteria_phone = "934422972";
$waUrl = "https://wa.me/51$cafeteria_phone?text=" . urlencode($waMessage);

// -----------------------------------------
// AHORA recién vaciamos el carrito
// -----------------------------------------
session_start();
unset($_SESSION['cart']);  // elimina
$_SESSION['cart'] = [];    // lo deja vacío

$cart = [];                // limpia variable interna


?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<title>Pedido Enviado</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f8f9fa; font-family: 'Segoe UI', sans-serif; }
.card { border-radius:0.8rem; box-shadow:0 4px 12px rgba(0,0,0,0.08); padding:20px; }
</style>
</head>
<body>
<div class="container py-5">
    <div class="card text-center">

        <h3 class="text-success">✔ Comprobante enviado</h3>
        <p>Tu pedido ha sido registrado. Ahora debe ser verificado por el personal.</p>

        <h4 class="text-primary mt-3">Tu código de pedido: <?= $order_code ?></h4>
        <p>Guárdalo para consultar el estado de tu pedido.</p>

        <div class="my-3">
            <img src="images/mi_qr_yape.png" alt="QR Yape" style="max-width:200px;">
            <p>Escanea y paga con Yape</p>
        </div>

        <a href="<?= $waUrl ?>" target="_blank" class="btn btn-success w-100 mb-2">
            Enviar datos del pedido por WhatsApp
        </a>
        <a href="index.php" class="btn btn-secondary w-100">Volver al catálogo</a>

    </div>
</div>
</body>
</html>
<?php exit; } ?>

<!doctype html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Pagar con Yape - Cafetería UCH</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f8f9fa; font-family: 'Segoe UI', sans-serif; }
.card { border-radius:0.8rem; box-shadow:0 4px 12px rgba(0,0,0,0.08); padding:20px; }
.btn-main { background:#444; color:white; transition:0.3s; }
.btn-main:hover { background:#222; color:white; }
</style>
</head>
<body>
<div class="container py-5">
  <div class="row g-4">

    <!-- RESUMEN DEL PEDIDO -->
    <div class="col-md-6">
      <div class="card h-100 p-3">
        <h5 class="mb-3">Resumen del pedido</h5>
        <table class="table table-borderless align-middle">
          <thead>
            <tr class="text-muted">
              <th>Imagen</th>
              <th>Producto</th>
              <th>Cant.</th>
              <th>Subtotal</th>
            </tr>
          </thead>
          <tbody>
            <?php $total=0; foreach($cart as $it): $subtotal=$it['price']*$it['qty']; $total+=$subtotal; ?>
            <tr>
              <td><img src="<?= $it['image'] ?>" style="height:50px; border-radius:6px;"></td>
              <td><?= $it['name'] ?></td>
              <td><?= $it['qty'] ?></td>
              <td>S/ <?= number_format($subtotal,2) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="total-box mt-3">
          Total a pagar: S/ <?= number_format($total,2) ?>
        </div>
      </div>
    </div>

    <!-- QR Y SUBIDA DE COMPROBANTE -->
    <div class="col-md-6">
      <div class="card h-100 p-4">
        <h5 class="mb-3">Subir comprobante</h5>
        <p>Paga escaneando el QR con Yape y sube tu comprobante:</p>

        <div class="text-center mb-3">
          <img src="images/mi_qr_yape.png" style="max-width:200px;">
        </div>

        <form method="post" enctype="multipart/form-data">
          <div class="mb-3">
            <label class="form-label">Selecciona tu comprobante</label>
            <input type="file" name="receipt" class="form-control" required>
          </div>

          <input type="hidden" name="upload_receipt" value="1">
          <input type="hidden" name="customer_name" value="<?= $customer_name ?>">
          <input type="hidden" name="customer_email" value="<?= $customer_email ?>">
          <input type="hidden" name="customer_phone" value="<?= $customer_phone ?>">
          <input type="hidden" name="cart" value='<?= json_encode($cart) ?>'>

          <button class="btn btn-main w-100 mt-2">Enviar comprobante</button>
        </form>
      </div>
    </div>

  </div>
</div>
</body>
</html>
