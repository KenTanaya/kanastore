<?php
// Ambil parameter GET
$order_id = $_GET['order_id'] ?? 'Unknown';
$status   = $_GET['status'] ?? null; // Jangan isi default dulu
$amount   = (int) ($_GET['total'] ?? 0);
$method   = strtolower($_GET['method'] ?? 'unknown');

// Validasi status
if (!$status) {
    $status = 'unknown';
}

// Tentukan UI status
$ui = [
    "success" => ["Pembayaran Berhasil!", "✔️", "#28a745"],
    "pending" => ["Menunggu Pembayaran", "⏳", "#ff9800"],
    "failed"  => ["Pembayaran Gagal",   "❌", "#dc3545"]
];

[$title, $icon, $color] = $ui[$status] ?? ["Status Tidak Dikenal", "?", "#6c757d"];

// Sisanya tetap sama...

// Ambil parameter GET
$order_id = $_GET['order_id'] ?? 'Unknown';
$status   = $_GET['status'] ?? 'pending';
$amount   = (int) ($_GET['total'] ?? 0);
$method   = strtolower($_GET['method'] ?? 'unknown');

// Format rupiah
function rupiah($n) {
    return "Rp " . number_format($n, 0, ',', '.');
}

// Tentukan UI status
$ui = [
    "success" => ["Pembayaran Berhasil!", "✔️", "#28a745"],
    "pending" => ["Menunggu Pembayaran", "⏳", "#ff9800"],
    "failed"  => ["Pembayaran Gagal",   "❌", "#dc3545"]
];

[$title, $icon, $color] = $ui[$status] ?? $ui["pending"];

// Mapping nama metode pembayaran
$method_name_map = [
    'qris'          => 'QRIS',
    'gopay'         => 'GoPay',
    'bank_transfer' => 'Bank Transfer',
    'cod'           => 'Cash on Delivery',
    'echannel'      => 'Mandiri VA',
    'permata'       => 'Permata VA',
    'bca'           => 'BCA Virtual Account',
    'bni'           => 'BNI Virtual Account',
    'bri'           => 'BRI Virtual Account',
    'unknown'       => 'Tidak diketahui'
];
$method_name = $method_name_map[$method] ?? "Tidak diketahui";

// Session
session_start();
$loggedIn = isset($_SESSION['username']);
$currentUsername = $_SESSION['username'] ?? "User";
$cartItemCount = $_SESSION['cart_count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Status Pembayaran</title>

    <!-- Bootstrap + Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root { --primary-color: #ff6347; }

        .navbar { background-color: var(--primary-color); }
        .navbar .nav-link, .navbar-brand { color: #fff !important; }

        .status-card {
            max-width: 550px;
            margin: 45px auto;
            background: #fff;
            padding: 25px 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.12);
            text-align: center;
        }

        .detail-box {
            text-align: left;
            padding: 15px 20px;
            border-radius: 8px;
            background: #f9f9f9;
            border-left: 4px solid var(--primary-color);
            margin: 20px 0;
        }

        .btn-primary-custom {
            background: var(--primary-color);
            border: none;
        }
        .btn-primary-custom:hover { opacity: .9; }
    </style>
</head>

<body>

<!-- 🔥 NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="beranda.php">KanaStore</a>

        <ul class="navbar-nav ms-auto d-flex flex-row order-lg-last">
            <li class="nav-item nav-item-icon">
                <a class="nav-link" href="cart.php">
                    <i class="fas fa-shopping-cart"></i>
                    <?php if ($cartItemCount > 0): ?>
                        <span class="badge bg-light text-dark ms-1"><?= $cartItemCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
        </ul>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">

            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="beranda.php">Beranda</a></li>
                <li class="nav-item"><a class="nav-link" href="aboutus.html">Tentang Kami</a></li>
            </ul>

            <ul class="navbar-nav ms-auto d-none d-lg-flex">
                <?php if ($loggedIn): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($currentUsername) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="#">Profil Saya</a></li>
                            <li><a class="dropdown-item" href="#">Riwayat Pesanan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Daftar</a></li>
                <?php endif; ?>
            </ul>

        </div>
    </div>
</nav>


<div class="status-card">
    <h1 style="color: <?= $color ?>; font-size: 28px;"><?= $icon ?> <?= $title ?></h1>

    <div class="detail-box">
        <p><b>Order ID:</b> <?= $order_id ?></p>
        <p><b>Metode Pembayaran:</b> <?= $method_name ?></p>
        <p><b>Total Pembayaran:</b> <?= rupiah($amount) ?></p>
        <p><b>Status:</b> <?= ucfirst($status) ?></p>
    </div>

    <a class="btn btn-primary-custom btn-lg text-white"
       href="invoice.php?order_id=<?= $order_id ?>&total=<?= $amount ?>&method=<?= $method ?>">
       <i class="fas fa-file-invoice"></i> Download Invoice
    </a><br><br>

    <a href="beranda.php" class="btn btn-secondary mt-2">Kembali ke Beranda</a>
</div>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
