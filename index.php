<?php
require 'db.php';

// Obtener categorías
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();

// Obtener categoría seleccionada (por GET)
$selected_category = isset($_GET['category']) ? $_GET['category'] : '';

// Preparar consulta de productos según categoría para mostrar en la página
if ($selected_category) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE category_id = ? ORDER BY created_at DESC");
    $stmt->execute([$selected_category]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT * FROM products ORDER BY created_at DESC")->fetchAll();
}

// Obtener TODOS los productos (solo campos necesarios) para el chatbot
$allProducts = $pdo->query("SELECT id, name, price, image, description, category_id FROM products ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>SnapUCH - Catálogo</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <style>
    /* ---------- Estilos originales (catálogo / tambo) ---------- */
    body {


/* ---- CATEGORÍAS ESTILO SNAPUCH (Azul oscuro + Celeste) ---- */
.category-area {
    display: flex;
    justify-content: center;
    gap: 24px;
    flex-wrap: wrap;
    padding: 20px 0;
}

.category-item {
    text-decoration: none;
    color: #003366; /* tu color oscuro */
    font-weight: 600;
    font-size: 14px;
    text-align: center;
    width: 105px;
}

.category-icon {
    width: 85px;
    height: 85px;
    border-radius: 50%;
    
    /* 🟦 Degradado azul oscuro a celeste */
    background: linear-gradient(145deg, #003366, #04195fff);

    display: flex;
    justify-content: center;
    align-items: center;
    overflow: hidden;
    margin: 0 auto 8px auto;
    border: 3px solid white;
    box-shadow: 0 6px 18px rgba(0,0,0,0.15);
    transition: transform .2s ease, box-shadow .2s ease;
}

.category-item:hover .category-icon {
    transform: scale(1.08);
    box-shadow: 0 8px 20px rgba(0,0,0,0.20);
}

.category-item.active .category-icon {
    outline: 3px solid #07024dff;
    box-shadow: 0 10px 25px rgba(0,0,0,0.25);
}

.category-icon img {
    width: 70%;
    height: 70%;
    object-fit: contain;
    
}

.category-item span {
    color: #003366;
}

















      background-color: #f4f4f5;
      font-family: 'Segoe UI', Tahoma, sans-serif;
      overflow-x: hidden;
    }
    .navbar { background-color: #003366 !important; }
    .category-btns { margin-bottom: 30px; text-align: center; }
    .category-btns .btn { margin-right:8px; margin-bottom:8px; border-radius:20px; padding:6px 20px; font-weight:500; }
    .category-btns .btn.active { background-color:#0099CC; color:#fff; }
    .product-card { border:none; border-radius:15px; box-shadow:0 4px 20px rgba(0,0,0,0.08); overflow:hidden; transition: transform .3s, box-shadow .3s; background:#fff; }
    .product-card:hover { transform:translateY(-5px); box-shadow:0 10px 25px rgba(0,0,0,0.12); }
    .product-img { width:100%; height:200px; object-fit:contain; background:#f8f9fa; padding:10px; display:block;}
    .card-body { text-align:center; }
    .price { font-size:1.2rem; font-weight:bold; color:#0099CC; margin-bottom:10px; }
    .btn-primary { background:#0099CC; border-color:#0099CC; border-radius:25px; }
    .btn-primary:hover { background:#007fa6; border-color:#007fa6; }

    /* ---------- Carrito lateral ---------- */
    #cartSidebar {
      position: fixed; top: 0; right: -420px;
      width: 420px; height: 100vh; background:#fff;
      box-shadow: -4px 0 18px rgba(0,0,0,0.2);
      transition: right .28s ease; z-index: 1050;
      display:flex; flex-direction: column;
    }
    #cartSidebar.active { right: 0; }
    #cartOverlay { position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.45); display:none; z-index:1040; }
    #cartOverlay.active { display:block; padding:0; margin:0; }

    #cartSidebar .cart-content { padding:12px; display:flex; flex-direction:column; height:100%; }
    #cartSidebar .cart-list { flex:1; overflow:auto; margin-bottom:8px; }

    /* ---------- CHATBOT UI (mejorado) ---------- */
    :root {
      --chat-bg: #ffffff;
      --chat-foreground: #003366;
      --chat-accent: #0099CC;
      --chat-text: #222;
      --chat-bubble-user: var(--chat-accent);
      --chat-bubble-bot: #eef6fb;
    }

    /* Botón flotante */
    #chatbotBtn {
      position: fixed;
      bottom: 22px;
      right: 22px;
      width: 64px;
      height: 64px;
      border-radius: 50%;
      background: linear-gradient(135deg,var(--chat-accent), #0077b6);
      color: #fff;
      display:flex; align-items:center; justify-content:center;
      box-shadow: 0 10px 30px rgba(0,0,0,0.25);
      cursor:pointer; z-index:99999;
      transition: transform .18s ease;
    }
    #chatbotBtn:hover { transform: translateY(-4px); }

    /* Ventana chat */
    #chatWindow {
      position: fixed; bottom: 96px; right: 22px; width: 360px; max-width: calc(100vw - 44px);
      height: 520px; display: none; flex-direction: column; background: var(--chat-bg); color: var(--chat-text);
      border-radius: 14px; box-shadow: 0 18px 50px rgba(2,6,23,0.35); overflow: hidden; z-index: 99998;
      transform-origin: bottom right;
      animation: fadeInScale .18s ease both;
    }
    @keyframes fadeInScale { from { opacity:0; transform: scale(.98); } to { opacity:1; transform: scale(1); } }

    /* header */
    #chatHeader { display:flex; align-items:center; gap:12px; padding:12px 14px; background: linear-gradient(90deg,var(--chat-foreground), #005a9c); color:#fff; }
    .bot-avatar{ width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,#6fc3ff,#69a6ff);display:flex;align-items:center;justify-content:center;box-shadow:0 6px 14px rgba(0,0,0,0.2);position:relative;overflow:hidden; }
    #chatHeader .actions { display:flex; gap:6px; }
    .small-btn { background: transparent; border: none; color: #fff; font-size: 16px; cursor:pointer; }

    /* body & messages */
    #chatBody { padding:12px; display:flex; flex-direction:column; gap:10px; overflow-y:auto; flex:1; background: linear-gradient(180deg, rgba(0,0,0,0.02), transparent); }
    .bubble{ padding:10px 12px; border-radius:12px; max-width:78%; font-size:14px; line-height:1.3; display:inline-block; animation: bubbleIn .12s ease; }
    @keyframes bubbleIn { from { opacity:0; transform: translateY(6px); } to { opacity:1; transform: translateY(0);} }
    .bubble.bot{ background:var(--chat-bubble-bot); color:var(--chat-text); align-self:flex-start; }
    .bubble.user{ background:var(--chat-bubble-user); color:#fff; align-self:flex-end; }

    /* typing indicator */
    .typing {
      display:flex; gap:4px; align-items:center; padding:8px 10px; border-radius:10px; background:#e9f4ff; width:70px;
    }
    .dot { width:7px; height:7px; background:#9fd6ff; border-radius:50%; animation: blink 1s infinite; opacity:0.9;}
    .dot:nth-child(2){ animation-delay: .15s;}
    .dot:nth-child(3){ animation-delay: .3s;}
    @keyframes blink { 0%{ transform: translateY(0); opacity:0.3 } 50%{ transform: translateY(-4px); opacity:1 } 100%{ transform: translateY(0); opacity:0.3 } }

    /* suggestions / product card inside chat */
    .product-suggestion{ display:flex; gap:8px; align-items:center; background: rgba(255,255,255,0.98); padding:8px; border-radius:10px; box-shadow:0 2px 6px rgba(0,0,0,0.06); width:320px; }
    .product-suggestion img{ width:64px; height:64px; object-fit:cover; border-radius:8px; }

    /* input area */
    #chatInputArea{ display:flex; gap:8px; padding:10px; border-top:1px solid rgba(0,0,0,0.06); }
    #chatInputArea input[type="text"]{ flex:1; border-radius:10px; padding:10px; border:1px solid #ddd; outline:none; }
    #chatInputArea button { border-radius:10px; }

    /* quick action row */
    .quick-actions { display:flex; gap:8px; padding:8px 12px; border-bottom:1px solid rgba(0,0,0,0.04); background: linear-gradient(90deg, rgba(0,0,0,0.02), transparent); }
    .quick-actions button { flex:1; padding:6px 8px; border-radius:8px; font-size:13px; }

    /* responsive */
    @media (max-width:600px){
      #cartSidebar{ width:100vw; right:-110%; }
      #cartSidebar.active{ right:0; }
      #chatWindow{ right:12px; left:12px; width:auto; max-width:unset; bottom:80px; }
      .product-suggestion { width: calc(100vw - 80px); }
    }
  </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark" style="background:#003366; padding: 10px 0;">
  <div class="container d-flex justify-content-between">
    <a class="navbar-brand d-flex align-items-center fw-bold fs-4" href="index.php">
      <i class="bi bi-shop fs-3 me-2"></i> SnapUCH
    </a>

    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto d-flex align-items-center gap-3">
        <li class="nav-item">
          <a href="mis_pedidos.php" class="d-flex align-items-center justify-content-center"
             style="width:40px; height:40px; border-radius:50%; background:white; color:#003366;">
            <i class="bi bi-search fs-5"></i>
          </a>
        </li>
        <li class="nav-item">
          <a href="admin/login.php" class="d-flex align-items-center justify-content-center"
             style="width:40px; height:40px; border-radius:50%; background:white; color:#003366;">
            <i class="bi bi-person-lock fs-5"></i>
          </a>
        </li>

        <!-- CARRITO -->
        <li class="nav-item position-relative">
          <button id="cartToggleBtn" class="d-flex align-items-center justify-content-center border-0"
                  style="width:40px; height:40px; border-radius:50%; background:white; color:#003366;">
            <i class="bi bi-cart4 fs-5"></i>
          </button>
          <span id="cart-count" class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">0</span>
        </li>
      </ul>
    </div>
  </div>
</nav>

<!-- SLIDER -->
<div id="heroCarousel" class="carousel slide" data-bs-ride="carousel">
  <div class="carousel-inner">
    <div class="carousel-item active"><img src="assets/images/banner12.png"class="d-block w-100 hero-img"></div>
    <div class="carousel-item"><img src="assets/images/banner12.png" class="d-block w-100 hero-img"></div>
    <div class="carousel-item"><img src="assets/images/banner12.png" class="d-block w-100 hero-img"></div>
  </div>
</div>
<style>
.hero-img {
    width: 1260px !important;      /* 🔵 ANCHO FIJO */
    height: 400px !important;     /* 🔵 ALTURA FIJA */
    object-fit: cover;            /* Recorta para que se vea bien */
    margin: 0 auto;               /* Centra la imagen */
    display: block;
}
</style>

<div class="container py-4">
  <div class="category-area">

    <!-- TODAS -->
    <a href="index.php" class="category-item <?= (!$selected_category ? 'active':'') ?>">
        <div class="category-icon" style="background:#04195fff;">
            <img src="assets/icons/all.png" alt="Todas">
        </div>
        <span>Todas</span>
    </a>

    <?php foreach($categories as $c): ?>

        <?php
            // Convertir nombre a archivo
            $iconName = strtolower($c['name']);
            $iconName = str_replace([' ', 'á','é','í','ó','ú','ñ'],
                                    ['_', 'a','e','i','o','u','n'],
                                    $iconName);

            // Buscar archivo
            $formats = ['png','jpg','jpeg','webp'];
            $iconFile = "";
            foreach ($formats as $e) {
                if (file_exists("assets/icons/$iconName.$e")) {
                    $iconFile = "assets/icons/$iconName.$e";
                    break;
                }
            }
            if (!$iconFile) $iconFile = "assets/icons/default.png";

            // Colores estilo TAMBO
            $colorList = ['#04195fff','#0c0042ff','#061b61ff','#0d1475ff','#04195fff','#04195fff','#04195fff','#04195fff'];
            $color = $colorList[$c['id'] % count($colorList)];
        ?>

        <a href="index.php?category=<?= $c['id'] ?>" 
           class="category-item <?= ($selected_category==$c['id']?'active':'') ?>">

            <div class="category-icon" style="background:<?= $color ?>;">
                <img src="<?= $iconFile ?>" alt="">
            </div>

            <span><?= htmlspecialchars($c['name']) ?></span>
        </a>

    <?php endforeach; ?>

  </div>
</div>





<!-- CATÁLOGO -->
<main class="container py-5">
  <div class="row g-4">
    <?php foreach ($products as $p): ?>
      <div class="col-sm-6 col-md-4 col-lg-3">
        <div class="card product-card h-100 position-relative">
          <?php if (!empty($p['image'])): ?>
            <img src="<?= htmlspecialchars($p['image']) ?>" class="product-img" alt="<?= htmlspecialchars($p['name']) ?>">
          <?php endif; ?>
          <?php if ($p['stock'] == 0): ?>
            <div class="agotado-overlay">AGOTADO</div>
          <?php endif; ?>
          <div class="card-body d-flex flex-column">
            <h5 class="card-title"><?= htmlspecialchars($p['name']) ?></h5>
            <p class="card-text"><?= htmlspecialchars($p['description']) ?></p>
            <p class="price mb-3">S/ <?= number_format($p['price'],2) ?></p>

            <!-- FIX: enviamos SOLO los campos necesarios y price COMO NÚMERO -->
            <button class="btn btn-primary w-100 mt-auto"
              onclick='addToCart(<?= json_encode([
                    'id' => $p['id'],
                    'name' => $p['name'],
                    'price' => floatval($p['price']),
                    'image' => $p['image']
                  ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP) ?>)'>
              <i class="bi bi-cart-plus"></i> Agregar
            </button>

          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</main>

<!-- CART SIDEBAR -->
<div id="cartOverlay"></div>

<div id="cartSidebar" aria-hidden="true">
  <div class="cart-content">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:6px 0;">
      <strong>Mi Carrito</strong>
      <div>
        <button id="closeCartBtn" class="btn btn-sm btn-light"><i class="bi bi-x"></i></button>
      </div>
    </div>

    <div class="cart-list">
      <table class="table table-hover" id="cart-table">
        <thead>
          <tr><th>Producto</th><th>Cant.</th><th>Precio</th><th>Subtotal</th><th></th></tr>
        </thead>
        <tbody></tbody>
      </table>
    </div>

    <div style="padding-top:10px;border-top:1px solid #eee;">
      <h5 class="text-end">Total: <span id="cart-total">S/ 0.00</span></h5>
      <form method="post" action="checkout.php" id="checkout-form">
        <input type="hidden" name="cart" id="cart-input">
        <button type="submit" class="btn btn-primary w-100">Pagar</button>
      </form>
    </div>
  </div>
</div>

<!-- CHATBOT UI -->
<div id="chatWindow" aria-hidden="true">
  <div id="chatHeader">
    <div class="bot-avatar" title="SnapBot"><i class="bi bi-robot" style="font-size:20px;color:white;"></i></div>
    <div class="title" style="flex:1; margin-left:6px;">SnapBot — Asistente</div>
    <div class="actions">
      <button id="btnCatalog" class="small-btn" title="Ver catálogo"><i class="bi bi-card-list"></i></button>
      <button id="btnOffers" class="small-btn" title="Ofertas"><i class="bi bi-tag"></i></button>
      <button id="btnCartQuick" class="small-btn" title="Ver carrito"><i class="bi bi-cart"></i></button>
      <button id="btnHelp" class="small-btn" title="Ayuda"><i class="bi bi-question-circle"></i></button>
      <button id="closeChatBtn" class="small-btn" title="Cerrar"><i class="bi bi-x"></i></button>
    </div>
  </div>

  <div class="quick-actions" id="quickActions">
    <button id="qaCategorias" class="btn btn-light btn-sm">Categorías</button>
    <button id="qaProductos" class="btn btn-light btn-sm">Ver productos</button>
    <button id="qaOfertas" class="btn btn-light btn-sm">Ofertas</button>
  </div>

  <div id="chatBody" aria-live="polite"></div>

  <div id="chatInputArea">
    <input type="text" id="chatInput" placeholder="Pregúntame por productos, precios o escribe 'buscar: nombre'">
    <button id="sendBtn" class="btn btn-sm btn-primary"><i class="bi bi-send"></i></button>
  </div>
</div>

<div id="chatbotBtn" title="Abrir SnapBot"><i class="bi bi-chat-dots" style="font-size:22px;color:white;"></i></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
/* =============================
   Datos desde PHP
   ============================= */
window.allProducts = <?php echo json_encode($allProducts, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;
window.allCategories = <?php echo json_encode($categories, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>;

/* =============================
   Elementos UI
   ============================= */
const cartSidebar = document.getElementById('cartSidebar');
const cartOverlay = document.getElementById('cartOverlay');
const cartToggleBtn = document.getElementById('cartToggleBtn');
const closeCartBtn = document.getElementById('closeCartBtn');
const cartCountBadge = document.getElementById('cart-count');

const chatWindow = document.getElementById('chatWindow');
const chatbotBtn = document.getElementById('chatbotBtn');
const chatBody = document.getElementById('chatBody');
const chatInput = document.getElementById('chatInput');
const sendBtn = document.getElementById('sendBtn');

const btnCatalog = document.getElementById('btnCatalog');
const btnOffers = document.getElementById('btnOffers');
const btnCartQuick = document.getElementById('btnCartQuick');
const btnHelp = document.getElementById('btnHelp');

const qaCategorias = document.getElementById('qaCategorias');
const qaProductos = document.getElementById('qaProductos');
const qaOfertas = document.getElementById('qaOfertas');

/* =============================
   Carrito: gestión en localStorage
   ============================= */
const CART_KEY = 'snapuch_cart_v2';
let cart = [];

// cargar carrito
function loadCart(){
  try {
    const s = localStorage.getItem(CART_KEY);
    cart = s ? JSON.parse(s) : [];
  } catch(e) {
    cart = [];
  }
}

// guardar carrito
function saveCart(){
  localStorage.setItem(CART_KEY, JSON.stringify(cart));
  renderCartTable();
  updateCartBadge();
  updateHiddenInput();
}

// abrir/cerrar carrito
function openCart(){ cartSidebar.classList.add('active'); cartOverlay.classList.add('active'); cartSidebar.setAttribute('aria-hidden','false'); }
function closeCart(){ cartSidebar.classList.remove('active'); cartOverlay.classList.remove('active'); cartSidebar.setAttribute('aria-hidden','true'); }

if (cartToggleBtn) cartToggleBtn.addEventListener('click', openCart);
if (closeCartBtn) closeCartBtn.addEventListener('click', closeCart);
cartOverlay.addEventListener('click', closeCart);

/* helper escape html */
function escapeHtml(text){ return (text+'').replace(/[&<>"']/g, function(m){ return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":"&#39;"}[m]; }); }

function findCartIndex(id){ return cart.findIndex(x => String(x.id) === String(id)); }

/* addToCart - recibe un objeto producto (price NUMÉRICO) */
function addToCart(product, qty = 1) {
  if (!product || !product.id) return false;
  product.price = parseFloat(product.price || 0);
  const idx = findCartIndex(product.id);
  if (idx === -1) {
    cart.push({
      id: product.id,
      name: product.name,
      price: product.price,
      image: product.image || '',
      qty: Number(qty)
    });
  } else {
    cart[idx].qty = (cart[idx].qty || 0) + Number(qty);
  }
  saveCart();
  openCart();
  return true;
}

// permitir que PHP inline use addToCart(...)
window.addToCart = addToCart;

/* eliminar item */
function removeFromCart(id) {
  cart = cart.filter(i => String(i.id) !== String(id));
  saveCart();
}

/* render tabla carrito */
function renderCartTable(){
  const tbody = document.querySelector('#cart-table tbody');
  const totalEl = document.getElementById('cart-total');
  if (!tbody) return;
  tbody.innerHTML = '';
  if (!cart.length) {
    tbody.innerHTML = '<tr><td colspan="5" class="text-center">Tu carrito está vacío</td></tr>';
    if (totalEl) totalEl.textContent = 'S/ 0.00';
    updateCartBadge();
    return;
  }
  let total = 0;
  cart.forEach(item => {
    item.price = parseFloat(item.price || 0);
    item.qty = parseInt(item.qty || 0);
    const subtotal = item.price * item.qty;
    total += subtotal;
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td style="width:40%">
        <div style="display:flex;gap:8px;align-items:center;">
          <img src="${escapeHtml(item.image||'assets/images/banner1.jpg')}" style="width:48px;height:48px;object-fit:cover;border-radius:6px;" />
          <div style="font-size:13px;">${escapeHtml(item.name)}</div>
        </div>
      </td>
      <td style="width:10%"><input type="number" min="1" value="${item.qty}" data-id="${item.id}" class="form-control form-control-sm cart-qty" style="width:70px" /></td>
      <td style="width:15%">S/ ${item.price.toFixed(2)}</td>
      <td style="width:20%">S/ ${subtotal.toFixed(2)}</td>
      <td style="width:5%"><button class="btn btn-sm btn-danger btn-remove" data-id="${item.id}"><i class="bi bi-trash"></i></button></td>
    `;
    tbody.appendChild(tr);
  });
  if (totalEl) totalEl.textContent = 'S/ ' + total.toFixed(2);
  updateCartBadge();
}

/* update badge */
function updateCartBadge(){
  const badge = document.getElementById('cart-count');
  if (!badge) return;
  const items = cart.reduce((s,i)=> s + (parseInt(i.qty||0)), 0);
  badge.textContent = items;
}

/* actualizar input hidden */
function updateHiddenInput(){
  const input = document.getElementById('cart-input');
  if (input) input.value = JSON.stringify(cart);
}

/* manejadores para cambios de cantidad y eliminar */
document.addEventListener('change', function(e){
  if (e.target && e.target.classList.contains('cart-qty')) {
    const id = e.target.getAttribute('data-id');
    const val = parseInt(e.target.value) || 1;
    const idx = findCartIndex(id);
    if (idx !== -1) {
      cart[idx].qty = val;
      saveCart();
    }
  }
});

document.addEventListener('click', function(e){
  if (e.target && e.target.closest && e.target.closest('.btn-remove')) {
    const btn = e.target.closest('.btn-remove');
    const id = btn.getAttribute('data-id');
    removeFromCart(id);
  }
});

/* inicializar carrito desde storage */
loadCart();
renderCartTable();
updateCartBadge();
updateHiddenInput();

/* =============================
   CHATBOT LIGERO MEJORADO
   ============================= */
let isDark = false;
let isMinimized = false;
const MEMORY_KEY = 'snapuch_bot_memory_v1';
let memory = JSON.parse(localStorage.getItem(MEMORY_KEY) || "{}");

function pushMessage(text, sender='bot', html=false) {
  const bubble = document.createElement('div');
  bubble.className = 'bubble ' + (sender === 'user' ? 'user' : 'bot');
  if (html) bubble.innerHTML = text; else bubble.textContent = text;
  chatBody.appendChild(bubble);
  chatBody.scrollTop = chatBody.scrollHeight;
}

/* show typing (loader) */
function pushTyping() {
  const t = document.createElement('div');
  t.className = 'bubble bot typing';
  t.innerHTML = `<div class="typing"><div class="dot"></div><div class="dot"></div><div class="dot"></div></div>`;
  chatBody.appendChild(t);
  chatBody.scrollTop = chatBody.scrollHeight;
  return t;
}

/* remove element helper */
function removeNode(node){
  if(node && node.parentNode) node.parentNode.removeChild(node);
}

function normalize(s) { return (s||'').normalize("NFD").replace(/[\u0300-\u036f]/g,"").toLowerCase(); }

/* búsqueda simple tokenizada */
function searchProducts(q){
  q = normalize((q||'').trim());
  if (!q) return [];
  const tokens = q.split(/\s+/).filter(Boolean);
  return window.allProducts.filter(p => {
    const hay = normalize((p.name || '') + ' ' + (p.description || ''));
    return tokens.every(t => hay.includes(t));
  });
}

/* render product suggestion (card) */
function renderProductSuggestion(p) {
  const html = `
    <div class="product-suggestion">
      <img src="${p.image || 'assets/images/banner1.jpg'}" alt="${escapeHtml(p.name)}">
      <div style="flex:1;">
        <div style="font-weight:700;">${escapeHtml(p.name)}</div>
        <div style="font-size:13px;">S/ ${parseFloat(p.price).toFixed(2)}</div>
        <div style="margin-top:6px;">
          <button class="btn btn-sm btn-outline-primary btn-add-chat" data-id="${p.id}">Agregar</button>
          <button class="btn btn-sm btn-link btn-view" data-id="${p.id}">Ver</button>
        </div>
      </div>
    </div>
  `;
  return html;
}

function renderProductHTML(p) {
  return `<div style="display:flex;gap:8px;align-items:center;">
    <img src="${p.image || 'assets/images/banner1.jpg'}" style="width:72px;height:72px;object-fit:cover;border-radius:8px;">
    <div style="font-size:14px;">
      <div style="font-weight:700;">${escapeHtml(p.name)}</div>
      <div>S/ ${parseFloat(p.price).toFixed(2)}</div>
      <div style="margin-top:8px;"><button class="btn btn-sm btn-primary btn-add-chat" data-id="${p.id}">Agregar</button></div>
    </div>
  </div>`;
}

/* teach simple Q->A */
function processTeach(text) {
  const lower = text.toLowerCase();
  if (lower.startsWith('enseña:') || lower.startsWith('ensenia:')) {
    const parts = text.split(':')[1].split('=>');
    if (parts.length === 2) {
      const q = parts[0].trim().toLowerCase();
      const a = parts[1].trim();
      if (q && a) {
        memory[q] = a;
        localStorage.setItem(MEMORY_KEY, JSON.stringify(memory));
        return `Perfecto — aprendí: "${q}" → "${a}"`;
      }
    }
    return 'Formato inválido. Usa: enseña: pregunta => respuesta';
  }
  return null;
}

/* mejor lógica de respuestas */
function botAnswer(userText) {
  const taught = processTeach(userText);
  if (taught) return taught;

  const u = normalize(userText);

  // memoria aprendida
  for (let key in memory) if (u.includes(key)) return memory[key];

  // saludos
  if (u.match(/\b(hola|buenas|buenos dias|buenas tardes|buenas noches)\b/)) {
    return '¡Hola! 👋 Puedo ayudarte a buscar productos, ver categorías, ofrecerte ofertas o agregar productos al carrito. Prueba: "buscar: audífonos" o "categoría: laptops".';
  }

  // pedir ayuda
  if (u.includes('ayuda') || u.includes('como') && u.includes('comprar')) {
    return 'Puedo buscar productos por nombre, mostrar categorías y agregar al carrito. Escribe "buscar: arroz" o "categoría: <nombre>".';
  }

  // detectar petición de categoría: "categoria: nombre" o "categoría nombre"
  const catMatch = userText.match(/categor[ií]a[:\s]*([a-z0-9áéíóúñ\s\-]+)/i);
  if (catMatch) {
    const q = normalize(catMatch[1]);
    const cat = window.allCategories.find(c => normalize(c.name) === q || normalize(c.name).includes(q));
    if (cat) {
      const prods = window.allProducts.filter(p => String(p.category_id) === String(cat.id));
      if (!prods.length) return `No encontré productos en la categoría "${cat.name}".`;
      return { type:'products', list: prods.slice(0,8) };
    } else {
      return `No pude encontrar la categoría "${catMatch[1].trim()}".`;
    }
  }

  // precio: "precio de X" or "cuánto cuesta X"
  if (u.includes('precio') || u.includes('cuanto') || u.includes('cuánto')) {
    const m = userText.match(/(?:precio(?: de|:)?|cu(?:á|a)nto(?: cuesta)?\s*)(.+)/i);
    const term = m ? m[1] : userText;
    const found = searchProducts(term);
    if (found.length) return `El precio de "${found[0].name}" es S/ ${parseFloat(found[0].price).toFixed(2)}. ¿Deseas que lo agregue al carrito?`;
    return 'No encontré ese producto en el catálogo.';
  }

  // buscar: "buscar: arroz" or "buscar arroz"
  if (u.startsWith('buscar:') || u.startsWith('buscar ')) {
    const q = userText.split(':').length>1 ? userText.split(':')[1].trim() : userText.replace(/^buscar\s+/i,'').trim();
    const results = searchProducts(q);
    if (!results.length) return 'No encontré coincidencias en el catálogo.';
    return { type:'products', list: results.slice(0,8) };
  }

  // si el mensaje es corto e igual al nombre de un producto - mostrar
  const results = searchProducts(userText);
  if (results.length >= 1) return { type:'products', list: results.slice(0,6) };

  // mostrar categories quick if asks "categorias"
  if (u.includes('categoria') || u.includes('categorias') || u.includes('categorías')) {
    return { type:'categories', list: window.allCategories.slice(0,20) };
  }

  return 'Lo siento, aún no sé eso — puedes enseñarme con: enseña: pregunta => respuesta';
}

/* eventos del chat (delegación) */
document.addEventListener('click', function(e){
  // agregar producto desde sugerencia
  if (e.target && e.target.classList.contains('btn-add-chat')) {
    const id = e.target.getAttribute('data-id');
    const p = window.allProducts.find(x => String(x.id) === String(id));
    if (p) {
      p.price = parseFloat(p.price || 0);
      addToCart(p);
      pushMessage(`He agregado "${escapeHtml(p.name)}" al carrito ✅`, 'bot', true);
    } else {
      pushMessage('No pude agregar al carrito (producto no encontrado).', 'bot');
    }
  }

  // ver producto dentro del chat (muestra tarjeta)
  if (e.target && e.target.classList.contains('btn-view')) {
    const id = e.target.getAttribute('data-id');
    const p = window.allProducts.find(x => String(x.id) === String(id));
    if (p) pushMessage(renderProductHTML(p), 'bot', true);
  }

  // quick action buttons
  if (e.target && (e.target.id === 'btnCatalog' || e.target.closest && e.target.closest('#btnCatalog'))) {
    sendUserMessage('mostrar productos');
  }
  if (e.target && (e.target.id === 'btnOffers' || e.target.closest && e.target.closest('#btnOffers'))) {
    // simple filter: show cheap products as "oferta" (ejemplo)
    const offs = window.allProducts.filter(p => parseFloat(p.price || 0) < 50).slice(0,6);
    if (offs.length) {
      pushMessage('Aquí tienes algunas ofertas:', 'bot');
      offs.forEach(p => {
        const wr = document.createElement('div');
        wr.className = 'bubble bot';
        wr.innerHTML = renderProductSuggestion(p);
        chatBody.appendChild(wr);
      });
    } else pushMessage('No hay ofertas disponibles ahora.', 'bot');
  }
  if (e.target && (e.target.id === 'btnCartQuick' || e.target.closest && e.target.closest('#btnCartQuick'))) {
    openCart();
  }
  if (e.target && (e.target.id === 'btnHelp' || e.target.closest && e.target.closest('#btnHelp'))) {
    pushMessage('Te puedo ayudar con: buscar: <producto>, categoría: <nombre>, precio: <producto>, ver carrito, ofertas, y más.', 'bot');
  }

  // quick actions row
  if (e.target && e.target.id === 'qaCategorias') {
    sendUserMessage('categorias');
  }
  if (e.target && e.target.id === 'qaProductos') {
    sendUserMessage('mostrar productos');
  }
  if (e.target && e.target.id === 'qaOfertas') {
    sendUserMessage('ofertas');
  }
});

/* enviar flujo */
function sendUserMessage(text) {
  if (!text || !text.trim()) return;
  const val = text.trim();
  pushMessage(val, 'user');

  // show typing
  const tNode = pushTyping();

  const response = botAnswer(val);

  // simulate typing delay approx proportional to content
  const delay = 350 + Math.min(1200, val.length * 20);

  setTimeout(() => {
    removeNode(tNode);
    if (typeof response === 'string') {
      pushMessage(response, 'bot');
    } else if (response && response.type === 'products') {
      if (response.list && response.list.length) {
        response.list.forEach(p => {
          const wrapper = document.createElement('div');
          wrapper.className = 'bubble bot';
          wrapper.innerHTML = renderProductSuggestion(p);
          chatBody.appendChild(wrapper);
        });
        chatBody.scrollTop = chatBody.scrollHeight;
      } else pushMessage('No encontré productos.', 'bot');
    } else if (response && response.type === 'categories') {
      const cats = response.list || [];
      const html = cats.map(c => `<div style="padding:6px 8px;border-radius:8px;background:#fff;margin-bottom:6px;"><strong>${escapeHtml(c.name)}</strong></div>`).join('');
      const wrapper = document.createElement('div');
      wrapper.className = 'bubble bot';
      wrapper.innerHTML = html || 'No hay categorías.';
      chatBody.appendChild(wrapper);
    } else {
      pushMessage('Lo siento, no hubo respuesta válida.', 'bot');
    }
  }, delay);
}

/* handlers UI */
sendBtn.addEventListener('click', ()=>{ const v = chatInput.value.trim(); if (!v) return; sendUserMessage(v); chatInput.value = ''; chatInput.focus(); });
chatInput.addEventListener('keypress', function(e){ if (e.key === 'Enter') { e.preventDefault(); sendBtn.click(); } });

/* show welcome suggestions the first time clicking the bot */
let greeted = localStorage.getItem('snap_greeted_v2');
chatbotBtn.addEventListener('click', ()=> {
  // toggle: if open, close; if closed, open
  if (chatWindow.style.display === 'flex') {
    chatWindow.style.display = 'none';
    return;
  }
  chatWindow.style.display = 'flex';
  chatInput.focus();

  if (!greeted) {
    localStorage.setItem('snap_greeted_v2','1');
    pushMessage('¡Hola! Soy SnapBot 🤖 — Puedo buscar productos, mostrar precios y ayudarte a comprar. Prueba: "buscar: arroz" o "precio: producto".', 'bot');

    // sample products
    const sample = window.allProducts.slice(0,2);
    sample.forEach(p => {
      const wrapper = document.createElement('div');
      wrapper.className = 'bubble bot';
      wrapper.innerHTML = renderProductSuggestion(p);
      chatBody.appendChild(wrapper);
    });
    chatBody.scrollTop = chatBody.scrollHeight;
  }
});

/* theme toggle (simple) */
document.getElementById('btnHelp').addEventListener('click', ()=> { /* handled above */ });

/* close chat button */
closeChatBtn.addEventListener('click', ()=> { chatWindow.style.display='none'; });

/* mini toggle - not used as separate control now, but kept for future */
miniBtn && miniBtn.addEventListener('click', ()=> {
  isMinimized = !isMinimized;
  if (isMinimized) { chatBody.style.display='none'; document.getElementById('chatInputArea').style.display='none'; document.getElementById('chatHeader').style.height='52px'; }
  else { chatBody.style.display='block'; document.getElementById('chatInputArea').style.display='flex'; document.getElementById('chatHeader').style.height='auto'; }
});

/* utility for external open focus */
window.snapbot = { openChatFocus: ()=> { if (chatWindow.style.display !== 'flex') { chatWindow.style.display = 'flex'; } chatInput.focus(); }, searchProducts, memory };

/* autoplace initial state */
chatWindow.style.display = 'none';

</script>

</body>
</html>
