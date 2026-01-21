<?php
// cart.php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    header("Location: login.php");
    exit();
}

$userId = get_current_user_id();
$message = '';
$total_price = 0;

// Logika Tambah/Kurang/Hapus Item Keranjang (via AJAX dari index.php atau form di cart.php)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $action = $_POST['action'] ?? '';
    $productId = $_POST['product_id'] ?? 0;
    $quantity = $_POST['quantity'] ?? 1; // Untuk action=add

    if ($action === 'add' && $productId > 0) {
        // Cek stok produk
        $stmt_stock = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        if ($stmt_stock === false) {
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode(['status' => 'error', 'message' => 'Internal server error (stock check).']);
                exit;
            } else {
                $message = 'Internal server error (stock check).';
                $status = 'error';
            }
        } else {
            $stmt_stock->bind_param("i", $productId);
            $stmt_stock->execute();
            $res_stock = $stmt_stock->get_result();
            $product_info = $res_stock->fetch_assoc();
            $stmt_stock->close();

            if ($product_info && $product_info['stock'] > 0) {
                // Cek apakah produk sudah ada di keranjang
                $stmt = $conn->prepare("SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
                if ($stmt === false) {
                    if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                        header('Content-Type: application/json');
                        echo json_encode(['status' => 'error', 'message' => 'Internal server error (cart check).']);
                        exit;
                    } else {
                        $message = 'Internal server error (cart check).';
                        $status = 'error';
                    }
                } else {
                    $stmt->bind_param("ii", $userId, $productId);
                    $stmt->execute();
                    $result = $stmt->get_result();

                    if ($result->num_rows > 0) {
                        // Produk sudah ada, update quantity
                        $current_quantity = $result->fetch_assoc()['quantity'];
                        $new_quantity = $current_quantity + 1;
                        // Pastikan tidak melebihi stok
                        if ($new_quantity <= $product_info['stock']) {
                            $stmt_update = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                            if ($stmt_update === false) {
                                if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                                    header('Content-Type: application/json');
                                    echo json_encode(['status' => 'error', 'message' => 'Internal server error (update cart).']);
                                    exit;
                                } else {
                                    $message = 'Internal server error (update cart).';
                                    $status = 'error';
                                }
                            } else {
                                $stmt_update->bind_param("iii", $new_quantity, $userId, $productId);
                                $stmt_update->execute();
                                $stmt_update->close();
                                $message = "Jumlah produk di keranjang diperbarui.";
                                $status = 'success';
                            }
                        } else {
                            $message = "Stok produk tidak mencukupi.";
                            $status = 'error';
                        }
                    } else {
                        // Produk belum ada, tambahkan baru
                        $stmt_insert = $conn->prepare("INSERT INTO cart (user_id, product_id, quantity) VALUES (?, ?, ?)");
                        if ($stmt_insert === false) {
                            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                                header('Content-Type: application/json');
                                echo json_encode(['status' => 'error', 'message' => 'Internal server error (insert cart).']);
                                exit;
                            } else {
                                $message = 'Internal server error (insert cart).';
                                $status = 'error';
                            }
                        } else {
                            $stmt_insert->bind_param("iii", $userId, $productId, $quantity);
                            $stmt_insert->execute();
                            $stmt_insert->close();
                            $message = "Produk berhasil ditambahkan ke keranjang.";
                            $status = 'success';
                        }
                    }
                    $stmt->close();
                }
            } else {
                $message = "Produk tidak ditemukan atau stok habis.";
                $status = 'error';
            }

            // Untuk AJAX response (dari index.php)
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                echo json_encode([
                    'status' => $status,
                    'message' => $message,
                    'total_items' => get_cart_item_count($conn, $userId)
                ]);
                exit;
            }

        }
    } elseif ($action === 'update' && $productId > 0) {
        $newQuantity = (int)($_POST['quantity'] ?? 1); // Quantity dari form
        if ($newQuantity < 1) $newQuantity = 1;

        // Cek stok produk
        $stmt_stock = $conn->prepare("SELECT stock FROM products WHERE id = ?");
        if ($stmt_stock === false) {
            $message = "Terjadi kesalahan sistem (stock update check).";
        } else {
            $stmt_stock->bind_param("i", $productId);
            $stmt_stock->execute();
            $res_stock = $stmt_stock->get_result();
            $product_info = $res_stock->fetch_assoc();
            $stmt_stock->close();

            if ($product_info && $newQuantity <= $product_info['stock']) {
                $stmt = $conn->prepare("UPDATE cart SET quantity = ? WHERE user_id = ? AND product_id = ?");
                if ($stmt === false) {
                    $message = "Terjadi kesalahan sistem (update cart quantity).";
                } else {
                    $stmt->bind_param("iii", $newQuantity, $userId, $productId);
                    $stmt->execute();
                    $stmt->close();
                    $message = "Jumlah produk berhasil diperbarui.";
                }
            } else {
                $message = "Stok produk tidak mencukupi untuk jumlah yang diminta.";
            }
        }
    } elseif ($action === 'remove' && $productId > 0) {
        $stmt = $conn->prepare("DELETE FROM cart WHERE user_id = ? AND product_id = ?");
        if ($stmt === false) {
            $message = "Terjadi kesalahan sistem (remove item).";
        } else {
            $stmt->bind_param("ii", $userId, $productId);
            $stmt->execute();
            $stmt->close();
            $message = "Produk berhasil dihapus dari keranjang.";
        }
    }

    // Redirect untuk menghindari resubmission form jika bukan AJAX
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) !== 'xmlhttprequest') {
        header("Location: cart.php");
        exit();
    }
}

// Ambil item keranjang untuk ditampilkan
$cart_items = [];
$stmt = $conn->prepare("SELECT crt.id AS cart_id, p.id AS product_id, p.name, p.price, (SELECT image_url FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) AS image_url, crt.quantity, p.stock
                        FROM cart crt
                        JOIN products p ON crt.product_id = p.id
                        WHERE crt.user_id = ?");

if ($stmt === false) {
    die("Terjadi kesalahan fatal saat mengambil data keranjang: " . $conn->error);
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
    }
}
$stmt->close();

$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = get_cart_item_count($conn, $userId);

$profilePhoto = 'assets/images/profile/default.png'; // default avatar

if ($loggedIn) {
    $stmtUser = $conn->prepare("SELECT photo FROM users WHERE id = ?");
    $uid = get_current_user_id();
    $stmtUser->bind_param("i", $uid);
    $stmtUser->execute();
    $resUser = $stmtUser->get_result()->fetch_assoc();

    if (!empty($resUser['photo']) && file_exists($resUser['photo'])) {
        $profilePhoto = $resUser['photo'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang Belanja - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css  " rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css  ">
    <link rel="icon" href="assets/favicon/favicon.ico" type="image/x-icon">
    <style>
        :root {
            --primary-color: #ff6347; /* Tomato */
            --secondary-color: #343a40; /* Dark gray */
            --light-gray: #f8f9fa;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--light-gray);
            color: var(--secondary-color);
        }

        .navbar {
            background-color: var(--primary-color);
        }
        .navbar .navbar-brand,
        .navbar .nav-link {
            color: white !important;
        }
        .navbar .nav-link:hover {
            color: rgba(255, 255, 255, 0.75) !important;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }

        .page-header {
            background-color: var(--primary-color);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-weight: bold;
        }
        .cart-item {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
            padding: 15px;
            display: flex;
            align-items: center;
            cursor: pointer;
        }
        .cart-item img {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
            margin-right: 20px;
        }
        .cart-item .item-details {
            flex-grow: 1;
        }
        .cart-item .item-name {
            font-weight: bold;
            font-size: 1.1rem;
            margin-bottom: 5px;
        }
        .cart-item .item-price {
            color: var(--primary-color);
            font-weight: bold;
        }
        .cart-item .item-quantity {
            display: flex;
            align-items: center;
        }
        .cart-item .item-quantity input {
            width: 60px;
            text-align: center;
            margin: 0 10px;
        }
        .item-checkbox {
        width: 24px;   
        height: 24px;  
        min-width: 24px; 
        margin-right: 15px;
        margin-left: 5px;
        cursor: pointer;
        border: 2px solid #ccc;
        }
        .btn-primary-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        .btn-primary-custom:hover {
            background-color: #e55338; /* Darker tomato */
            border-color: #e55338;
        }
        .btn-outline-primary-custom {
            color: var(--primary-color);
            border-color: var(--primary-color);
        }
        .btn-outline-primary-custom:hover {
            background-color: var(--primary-color);
            color: white;
        }
        .total-summary {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        .total-summary h5 {
            color: var(--secondary-color);
            margin-bottom: 15px;
        }
        .total-summary .price-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
        }
        .total-summary .total-price-final {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        /* === CSS TAMBAHAN UNTUK TAMPILAN MOBILE === */
        @media (max-width: 991.98px) {
            .navbar-nav:not(.ms-auto) {
                display: none;
            }

            .navbar .navbar-nav.ms-auto {
                flex-direction: row; 
                align-items: center;
                margin-left: auto;
            }

            .navbar .form-search-desktop {
                display: none;
            }

            .navbar .form-search-mobile {
                display: flex;
                width: 100%;
                order: 1; 
                margin-top: 10px;
            }
        }

        @media (min-width: 992px) {
            .navbar .form-search-mobile {
                display: none;
            }
        }
        
        .nav-item-icon {
            margin-right: 1rem;
        }

        @media (min-width: 992px) {
            .navbar .d-lg-none {
                display: none !important;
            }
            .navbar .d-lg-flex {
                display: flex !important;
            }
            .navbar .collapse .navbar-nav {
                display: flex !important;
            }
            .nav-item-icon.d-lg-none {
                margin-right: 0;
            }

            /* Sembunyikan summary mobile di desktop */
            .total-summary-mobile {
                display: none;
            }
        }
        
        /* Gaya untuk ringkasan belanja mobile (sticky footer) */
        .total-summary-mobile {
            position: fixed;
            bottom: 0;
            left: 0;
            width: 100%;
            background-color: #ffffff;
            border-top: 1px solid #e0e0e0;
            box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
            padding: 10px 15px;
            z-index: 1030;
            display: none; /* Default hidden */
        }
        @media (max-width: 991.98px) {
            .total-summary-mobile {
                display: block;
            }
            /* Beri padding di bawah body agar konten tidak tertutup sticky footer */
            body {
                padding-bottom: 70px; /* Sesuaikan tinggi sticky footer */
            }
            /* Sembunyikan summary desktop di mobile */
            .total-summary-desktop {
                display: none;
            }
        }
        .total-summary-mobile .price-row {
            align-items: center;
        }
        .total-summary-mobile .btn-checkout {
            font-size: 1rem;
            padding: 8px 15px;
        }

        
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand me-3" href="javascript:history.back()">
                <i class="fas fa-arrow-left"></i> 
            </a>
            <a class="navbar-brand" href="index.php">KanaStore</a>
            
            <ul class="navbar-nav ms-auto d-flex flex-row order-lg-last">
                <li class="nav-item nav-item-icon d-lg-none">
                    <a class="nav-link" href="#" id="searchToggle" aria-expanded="false" aria-label="Toggle Search">
                        <i class="fas fa-search"></i>
                    </a>
                </li>
            
                <li class="nav-item nav-item-icon d-lg-none">
                    <a class="nav-link active" href="cart.php">
                        <i class="fas fa-shopping-cart"></i> 
                        <?php if ($cartItemCount > 0): ?>
                            <span class="badge bg-light text-primary-custom ms-1"><?= $cartItemCount ?></span>
                        <?php endif; ?>
                    </a>
                </li>
            </ul>

            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="beranda.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aboutus.html">Tentang Kami</a>
                    </li>
                </ul>

                <form class="d-flex form-search-desktop" action="index.php" method="GET">
                    <input class="form-control me-2" type="search" placeholder="Cari produk..." aria-label="Search" name="search">
                    <button class="btn btn-outline-light" type="submit"><i class="fas fa-search"></i></button>
                </form>

                <ul class="navbar-nav ms-auto d-none d-lg-flex">
                    <li class="nav-item">
                        <a class="nav-link active" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Keranjang
                            <?php if ($cartItemCount > 0): ?>
                                <span class="badge bg-light text-primary-custom ms-1"><?= $cartItemCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
                    <?php if ($loggedIn): ?>
                        <ul class="navbar-nav ms-auto d-none d-lg-flex">
    

    <?php if ($loggedIn): ?>
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle d-flex align-items-center gap-2"
               href="#"
               id="navbarDropdown"
               role="button"
               data-bs-toggle="dropdown"
               aria-expanded="false">

                <img src="<?= htmlspecialchars($profilePhoto) ?>"
                     style="width:32px;height:32px;border-radius:50%;object-fit:cover;border:2px solid #fff">

                <span class="d-none d-lg-inline">
                    <?= htmlspecialchars($currentUsername) ?>
                </span>
            </a>

            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="profile.php">Profil Saya</a></li>
                <li><a class="dropdown-item" href="#">Riwayat Pesanan</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </li>
    <?php else: ?>
        <li class="nav-item">
            <a class="nav-link" href="login.php">
                <i class="fas fa-sign-in-alt"></i> Login
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="register.php">
                <i class="fas fa-user-plus"></i> Daftar
            </a>
        </li>
    <?php endif; ?>
</ul>

                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Daftar</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
        
        <form class="d-flex form-search-mobile p-2 d-none" action="index.php" method="GET">
            <input class="form-control" type="search" placeholder="Cari produk..." aria-label="Search" name="search">
        </form>
    </nav>

    <div class="page-header">
        <div class="container text-center">
            <h1>Keranjang Belanja Anda</h1>
        </div>
    </div>

    <div class="container mt-4 mb-5">
        <?php if ($message): ?>
            <div class="alert alert-info text-center" role="alert">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($cart_items)): ?>
            <div class="row">
                <div class="col-md-8">
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="selectAll">
                        <label class="form-check-label fw-bold" for="selectAll">
                            Pilih Semua
                        </label>
                    </div>

                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item" data-product-id="<?= $item['product_id'] ?>">
                            <input class="form-check-input item-checkbox" type="checkbox" name="selected_items[]" value="<?= $item['product_id'] ?>" data-price="<?= $item['price'] ?>" data-quantity="<?= $item['quantity'] ?>">
                            <img src="<?= htmlspecialchars($item['image_url'] ?? 'assets/images/products/product_placeholder.jpg') ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                            <div class="item-details">
                                <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                <div class="item-price">IDR <?= number_format($item['price'], 0, ',', '.') ?></div>
                                <?php if ($item['stock'] == 0): ?>
                                    <span class="badge bg-danger">Stok Habis</span>
                                <?php elseif ($item['stock'] < 5): ?>
                                    <span class="badge bg-warning text-dark">Stok Tinggal Sedikit</span>
                                    <small class="text-muted d-block mt-1">Tersisa <?= $item['stock'] ?> item</small>
                                <?php else: ?>
                                    <span class="badge bg-success">Stok Tersedia</span>
                                <?php endif; ?>
                            </div>
                            <div class="item-quantity d-flex align-items-center me-3">
                                <form action="cart.php" method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <button type="submit" name="quantity" value="<?= $item['quantity'] - 1 ?>" class="btn btn-outline-secondary btn-sm" <?= ($item['quantity'] <= 1) ? 'disabled' : '' ?>>-</button>
                                    <input type="text" name="display_quantity" value="<?= $item['quantity'] ?>" class="form-control form-control-sm" readonly>
                                    <button type="submit" name="quantity" value="<?= $item['quantity'] + 1 ?>" class="btn btn-outline-secondary btn-sm" <?= ($item['quantity'] >= $item['stock']) ? 'disabled' : '' ?>>+</button>
                                </form>
                            </div>
                            <div class="item-actions">
                                <form action="cart.php" method="POST" class="d-inline">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="product_id" value="<?= $item['product_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> Hapus</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="col-md-4 total-summary-desktop">
                    <div class="total-summary">
                        <h5 class="mb-4">Ringkasan Belanja</h5>
                        <div class="price-row">
                            <span>Total Barang</span>
                            <span id="totalItemsCount">0 item</span>
                        </div>
                        <hr>
                        <div class="price-row total-price-final">
                            <span>Total Harga</span>
                            <span id="totalPriceFinal">IDR 0</span>
                        </div>
                        <form id="checkoutForm" action="checkout.php" method="GET">
                            <input type="hidden" name="selected_items" id="selectedItemsInput">
                            <button type="submit" class="btn btn-primary-custom w-100 mt-3" id="checkoutBtn" disabled>Lanjutkan ke Pembayaran</button>
                        </form>
                        <a href="index.php" class="btn btn-outline-primary-custom w-100 mt-2">Lanjutkan Belanja</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                Keranjang belanja Anda kosong. <a href="index.php">Mulai belanja sekarang!</a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!empty($cart_items)): ?>
        <div class="total-summary-mobile d-flex justify-content-between align-items-center">
            <div>
                <div class="price-row total-price-final">
                    <span>Total Harga</span>
                    <br>
                    <span id="totalPriceFinalMobile">IDR 0</span>
                </div>
            </div>
            <a href="#" class="btn btn-primary-custom btn-checkout" id="checkoutBtnMobile">Lanjutkan Pembayaran</a>
        </div>
    <?php endif; ?>

    <footer class="bg-secondary text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; <?= date('Y') ?> KanaStore. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js  "></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js  "></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // --- JavaScript untuk Tampilan Mobile (Search) ---
            const searchToggle = document.getElementById('searchToggle');
            const mobileSearchForm = document.querySelector('.form-search-mobile');

            if (searchToggle && mobileSearchForm) {
                searchToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    mobileSearchForm.classList.toggle('d-none');
                    mobileSearchForm.classList.toggle('d-flex');
                    if (mobileSearchForm.classList.contains('d-flex')) {
                        mobileSearchForm.querySelector('input[type="search"]').focus();
                    }
                });
            }
        });
        
        // --- JavaScript untuk Fungsionalitas Checkout Dinamis ---
        document.addEventListener('DOMContentLoaded', function() {
            const selectAllCheckbox = document.getElementById('selectAll');
            const itemCheckboxes = document.querySelectorAll('.item-checkbox');
            const totalItemsCountSpan = document.getElementById('totalItemsCount');
            const totalPriceFinalSpan = document.getElementById('totalPriceFinal');
            const totalPriceFinalMobileSpan = document.getElementById('totalPriceFinalMobile');
            const checkoutBtn = document.getElementById('checkoutBtn');
            const checkoutBtnMobile = document.getElementById('checkoutBtnMobile');
            const selectedItemsInput = document.getElementById('selectedItemsInput');
            const cartItems = document.querySelectorAll('.cart-item');

            function updateSummary() {
                let totalItems = 0;
                let totalPrice = 0;
                let selectedProductIds = [];

                itemCheckboxes.forEach(checkbox => {
                    if (checkbox.checked) {
                        const price = parseFloat(checkbox.dataset.price);
                        const quantity = parseInt(checkbox.dataset.quantity);
                        totalPrice += price * quantity;
                        totalItems += quantity;
                        selectedProductIds.push(checkbox.value);
                    }
                });

                totalItemsCountSpan.textContent = totalItems + ' item';
                totalPriceFinalSpan.textContent = 'IDR ' + new Intl.NumberFormat('id-ID').format(totalPrice);
                totalPriceFinalMobileSpan.textContent = 'IDR ' + new Intl.NumberFormat('id-ID').format(totalPrice);
                selectedItemsInput.value = JSON.stringify(selectedProductIds);

                // Aktifkan atau nonaktifkan tombol checkout
                if (selectedProductIds.length > 0) {
                    checkoutBtn.disabled = false;
                    checkoutBtnMobile.href = 'checkout.php?selected_items=' + selectedProductIds.join(',');
                } else {
                    checkoutBtn.disabled = true;
                    checkoutBtnMobile.href = '#';
                }
            }

            // Event listener untuk checkbox "Pilih Semua"
            selectAllCheckbox.addEventListener('change', function() {
                itemCheckboxes.forEach(checkbox => {
                    checkbox.checked = this.checked;
                });
                updateSummary();
            });

            // Event listener untuk setiap checkbox item
            itemCheckboxes.forEach(checkbox => {
                checkbox.addEventListener('change', function() {
                    if (!this.checked) {
                        selectAllCheckbox.checked = false;
                    }
                    updateSummary();
                });
            });

            // Event listener untuk setiap item (agar bisa diklik di mana saja)
            cartItems.forEach(item => {
                item.addEventListener('click', function(e) {
                    const checkbox = this.querySelector('.item-checkbox');
                    // Cegah klik pada input quantity atau tombol lain agar tidak mengaktifkan checkbox
                    if (e.target.tagName.toLowerCase() !== 'input' && e.target.tagName.toLowerCase() !== 'button') {
                        checkbox.checked = !checkbox.checked;
                        checkbox.dispatchEvent(new Event('change')); // Memicu event change
                    }
                });
            });

            // Event listener untuk tombol checkout mobile
            checkoutBtnMobile.addEventListener('click', function(e) {
                if (this.disabled) {
                    e.preventDefault();
                }
            });

            // Update ringkasan saat halaman dimuat
            updateSummary();
        });
    </script>
</body>
</html>