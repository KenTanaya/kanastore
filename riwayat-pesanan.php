<?php
require_once 'config.php';
require_once 'functions.php';

// Cek login
if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user_id = get_current_user_id();

// Ambil data pesanan
$sql = "
    SELECT 
        o.id AS order_id,
        o.created_at,
        o.total_price,
        o.status,
        COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN order_items oi ON o.id = oi.order_id
    WHERE o.user_id = ?
    GROUP BY o.id, o.created_at, o.total_price, o.status
    ORDER BY o.created_at DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$orders = $result->fetch_all(MYSQLI_ASSOC);

// Ambil data untuk navbar
$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = 0;
if ($loggedIn) {
    $cartItemCount = get_cart_item_count($conn, get_current_user_id());
}

$profilePhoto = 'assets/images/profile/default.png';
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
    <title>Riwayat Pesanan - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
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

        .order-card {
            margin-bottom: 20px;
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 15px;
            background: #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.85rem;
            padding: 4px 8px;
        }
        .item-list {
            max-height: 150px;
            overflow-y: auto;
            margin-top: 10px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
        .order-detail-btn {
            font-size: 0.85rem;
        }

        /* Styling navbar */
        .navbar-brand {
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- Navbar (langsung di sini) -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: var(--primary-color);">
        <div class="container">
            
            <div class="d-flex align-items-center">
    <!-- Tombol Back -->
    <a class="navbar-brand me-3" href="javascript:history.back()">
                <i class="fas fa-arrow-left"></i> 
            </a>

    <!-- Logo/Brand -->
    <a class="navbar-brand" href="index.php">KanaStore</a>
</div>
            
            <ul class="navbar-nav ms-auto d-flex flex-row order-lg-last">
                
                <li class="nav-item nav-item-mobile-home d-none d-lg-none">
                    <a class="nav-link active" aria-current="page" href="beranda.php">Beranda</a>
                </li>
                
                <li class="nav-item nav-item-icon nav-item-refresh d-lg-none">
                    <a class="nav-link" href="#" id="refreshMobileButton">
                        <i class="fas fa-sync-alt"></i>
                    </a>
                </li>

                <li class="nav-item nav-item-icon d-lg-none">
                    <a class="nav-link" href="#" id="searchToggleMobile">
                        <i class="fas fa-search"></i>
                    </a>
                </li>

                <li class="nav-item nav-item-icon d-lg-none">
                    <a class="nav-link" href="cart.php">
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
                    <li class="nav-item d-none d-lg-block">
                        <a class="nav-link active" aria-current="page" href="beranda.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aboutus.html">Tentang Kami</a>
                    </li>
                    

                    <?php if ($loggedIn): ?>
                        <li class="nav-item d-lg-none">
                            <a class="nav-link" href="profile.php"><i class="fas fa-user-circle"></i> Profil Saya: <?= htmlspecialchars($currentUsername) ?></a>
                        </li>
                        <li class="nav-item d-lg-none">
                            <a class="nav-link" href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </li>
                    <?php else: ?>
                        <li class="nav-item d-lg-none">
                            <a class="nav-link" href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                        </li>
                        <li class="nav-item d-lg-none">
                            <a class="nav-link" href="register.php"><i class="fas fa-user-plus"></i> Daftar</a>
                        </li>
                    <?php endif; ?>
                    
                </ul>

                

                <ul class="navbar-nav ms-auto d-none d-lg-flex">
                    <li class="nav-item">
                        <a class="nav-link" href="cart.php">
                            <i class="fas fa-shopping-cart"></i> Keranjang
                            <?php if ($cartItemCount > 0): ?>
                                <span class="badge bg-light text-primary-custom ms-1"><?= $cartItemCount ?></span>
                            <?php endif; ?>
                        </a>
                    </li>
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
                <li><a class="dropdown-item" href="riwayat-pesanan.php">Riwayat Pesanan</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </li>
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
        
        <form class="d-flex form-search-mobile p-2 d-none w-100" action="index.php" method="GET" id="mobileSearchForm">
            <input class="form-control" type="search" placeholder="Cari produk..." aria-label="Search" name="search" value="<?= htmlspecialchars($search_query ?? '') ?>">
        </form>
    </nav>

    <div class="container mt-4">
        <h2><i class="fas fa-history me-2"></i> Riwayat Pesanan</h2>
        <p class="text-muted">Berikut adalah semua pesanan Anda sebelumnya.</p>

        <?php if (empty($orders)): ?>
            <div class="alert alert-info text-center">
                <i class="fas fa-box-open me-2"></i> Belum ada pesanan.
            </div>
        <?php else: ?>
            <?php foreach ($orders as $order): ?>
                <div class="order-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <h5><strong>Order #<?= htmlspecialchars($order['order_id']) ?></strong></h5>
                            <small class="text-muted">Dibuat: <?= date('d M Y H:i', strtotime($order['created_at'])) ?></small>
                            <br>
                            <span class="badge status-badge 
                                <?= $order['status'] == 'completed' ? 'bg-success' : 
                                   ($order['status'] == 'shipped' ? 'bg-info' : 
                                   ($order['status'] == 'processing' ? 'bg-warning' : 
                                   ($order['status'] == 'cancelled' ? 'bg-danger' : 'bg-secondary'))) ?>">
                                <?= ucfirst(htmlspecialchars($order['status'])) ?>
                            </span>
                        </div>
                        <div class="text-end">
                            <h6>Rp <?= number_format($order['total_price'], 0, ',', '.') ?></h6>
                            <small><?= $order['item_count'] ?> item</small>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-sm btn-outline-primary order-detail-btn"
                                data-order-id="<?= $order['order_id'] ?>" 
                                data-bs-toggle="modal" 
                                data-bs-target="#orderModal">
                            <i class="fas fa-eye me-1"></i> Lihat Detail
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- Modal Detail Pesanan -->
    <div class="modal fade" id="orderModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Pesanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="modal-content">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Memuat...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const modal = document.getElementById('orderModal');
            const modalBody = document.getElementById('modal-content');

            modal.addEventListener('show.bs.modal', function (event) {
                const orderId = event.relatedTarget.dataset.orderId;
                modalBody.innerHTML = '<div class="text-center"><div class="spinner-border"></div></div>';

                fetch(`get-order-details.php?order_id=${orderId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.error) {
                            modalBody.innerHTML = `<div class="alert alert-danger">${data.error}</div>`;
                            return;
                        }

                        let itemsHtml = '';
                        data.items.forEach(item => {
                            itemsHtml += `
                                <div class="d-flex mb-2">
                                    <img src="${item.image_url || 'https://via.placeholder.com/60'}" 
                                         alt="${item.product_name}" 
                                         style="width: 60px; height: 60px; object-fit: cover; margin-right: 10px;">
                                    <div>
                                        <strong>${item.product_name}</strong><br>
                                        <small>Rp ${item.price_at_order.toLocaleString('id-ID')} x ${item.quantity}</small>
                                    </div>
                                </div>
                            `;
                        });

                        modalBody.innerHTML = `
                            <h6>Order #${data.order_id}</h6>
                            <p><strong>Tanggal:</strong> ${new Date(data.created_at).toLocaleString('id-ID')}</p>
                            <p><strong>Status:</strong> <span class="badge 
                                ${data.status === 'completed' ? 'bg-success' : 
                                 (data.status === 'shipped' ? 'bg-info' : 
                                 (data.status === 'processing' ? 'bg-warning' : 
                                 (data.status === 'cancelled' ? 'bg-danger' : 'bg-secondary')))}">
                                ${data.status.charAt(0).toUpperCase() + data.status.slice(1)}
                            </span></p>
                            <p><strong>Total:</strong> Rp ${data.total_price.toLocaleString('id-ID')}</p>
                            <hr>
                            <h6>Item yang Dipesan:</h6>
                            <div class="item-list">
                                ${itemsHtml}
                            </div>
                        `;
                    })
                    .catch(err => {
                        modalBody.innerHTML = `<div class="alert alert-danger">Gagal memuat detail pesanan.</div>`;
                        console.error(err);
                    });
            });
        });
    </script>
</body>
</html>