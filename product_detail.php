<?php
// product_detail.php
require_once 'config.php';
require_once 'functions.php';

$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = 0;
if ($loggedIn) {
    $cartItemCount = get_cart_item_count($conn, get_current_user_id());
}

$product = null;
$images = [];
if (isset($_GET['id']) && !empty($_GET['id'])) {
    $productId = (int)$_GET['id'];

    $stmt = $conn->prepare("SELECT p.*, c.name AS category_name
                            FROM products p
                            LEFT JOIN categories c ON p.category_id = c.id
                            WHERE p.id = ?");
    if ($stmt === false) {
        die("Error preparing statement: " . $conn->error);
    }
    $stmt->bind_param("i", $productId);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();

        $stmt_img = $conn->prepare("SELECT image_url FROM product_images WHERE product_id = ? ORDER BY is_main DESC, id ASC");
        if ($stmt_img) {
            $stmt_img->bind_param("i", $productId);
            $stmt_img->execute();
            $result_img = $stmt_img->get_result();
            while ($row_img = $result_img->fetch_assoc()) {
                $images[] = $row_img['image_url'];
            }
            $stmt_img->close();
        }
    }
    $stmt->close();
}

if (!$product) {
    header("Location: index.php?error=product_not_found");
    exit();
}

if (empty($images)) {
    $images[] = 'assets/images/products/product_placeholder.jpg';
}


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
    <title><?= htmlspecialchars($product['name']) ?> - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css  " rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css  ">
    <link rel="icon" href="assets/favicon/favicon.ico" type="image/x-icon">

    <style>
        :root {
            --primary-color: #ff6347;
            --secondary-color: #343a40;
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

        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 99, 71, 0.25);
            border-color: var(--primary-color);
        }

        .btn-primary-custom {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: white;
        }
        .btn-primary-custom:hover {
            background-color: #e55338;
            border-color: #e55338;
        }

        .product-detail-card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            padding: 30px;
        }
        .product-detail-card img {
            max-width: 100%;
            height: auto;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .product-detail-card h1 {
            font-size: 2.2rem;
            font-weight: bold;
            color: var(--secondary-color);
            margin-bottom: 10px;
        }
        .product-detail-card .category-badge {
            font-size: 0.9rem;
            font-weight: 500;
            color: var(--primary-color);
            margin-bottom: 15px;
            display: inline-block;
        }
        .product-detail-card .price {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 20px;
        }
        .product-detail-card .description {
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 20px;
            color: #555;
        }
        .product-detail-card .stock-info {
            font-weight: bold;
            margin-bottom: 20px;
        }
        .product-detail-card .stock-info.available {
            color: #28a745;
        }
        .product-detail-card .stock-info.low {
            color: #ffc107;
        }
        .product-detail-card .stock-info.unavailable {
            color: #dc3545;
        }
        .product-detail-card .btn-add-to-cart {
            font-size: 1.1rem;
            padding: 12px 25px;
        }

        .product-badge-r18 {
            background-color: red;
            color: white;
            padding: 5px 10px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 0.9rem;
            margin-left: 10px;
            display: inline-block;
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
            /* Atur ulang posisi tombol back dan logo di mobile */
            .navbar-brand.back-btn {
                order: -1;
                margin-right: 0.5rem;
            }
        }
        @media (min-width: 992px) {
            .navbar .form-search-mobile {
                display: none;
            }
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
        }
        .nav-item-icon {
            margin-right: 1rem;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            <a class="navbar-brand me-3 back-btn" href="javascript:history.back()">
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
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aboutus.html">Tentang Kami</a>
                    </li>
                </ul>

                <form class="d-flex form-search-desktop" action="index.php" method="GET">
                    <input class="form-control me-2" type="search" placeholder="Cari produk..." aria-label="Search" name="search" value="">
                    <button class="btn btn-outline-light" type="submit"><i class="fas fa-search"></i></button>
                </form>

                <ul class="navbar-nav ms-auto d-none d-lg-flex">
                    
                    <?php if ($loggedIn): ?>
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
            <input class="form-control" type="search" placeholder="Cari produk..." aria-label="Search" name="search" value="">
        </form>
    </nav>

    <div class="container mt-5 mb-5">
        <div class="product-detail-card">
            <div class="row">
                <div class="col-md-6">
                    <div id="productCarousel" class="carousel slide" data-bs-ride="carousel">
                        <div class="carousel-indicators">
                            <?php foreach ($images as $key => $img_url): ?>
                                <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?= $key ?>" class="<?= $key == 0 ? 'active' : '' ?>" aria-current="<?= $key == 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $key + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                        <div class="carousel-inner">
                            <?php foreach ($images as $key => $img_url): ?>
                                <div class="carousel-item <?= $key == 0 ? 'active' : '' ?>">
                                    <?php if ($product['is_r18']): ?>
                                        <img src="<?= htmlspecialchars($img_url) ?>" class="d-block w-100" alt="<?= htmlspecialchars($product['name']) ?>" style="filter: blur(8px);">
                                    <?php else: ?>
                                        <img src="<?= htmlspecialchars($img_url) ?>" class="d-block w-100" alt="<?= htmlspecialchars($product['name']) ?>">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="carousel-control-prev" type="button" data-bs-target="#productCarousel" data-bs-slide="prev">
                            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Previous</span>
                        </button>
                        <button class="carousel-control-next" type="button" data-bs-target="#productCarousel" data-bs-slide="next">
                            <span class="carousel-control-next-icon" aria-hidden="true"></span>
                            <span class="visually-hidden">Next</span>
                        </button>
                    </div>
                </div>
                <div class="col-md-6">
                    <h1>
                        <?= htmlspecialchars($product['name']) ?>
                        <?php if ($product['is_r18']): ?>
                            <span class="product-badge-r18">R18+</span>
                        <?php endif; ?>
                    </h1>
                    <span class="category-badge"><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></span>
                    <p class="price">IDR <?= number_format($product['price'], 0, ',', '.') ?></p>
                    <p class="description"><?= nl2br(htmlspecialchars($product['description'])) ?></p>

                    <div class="stock-info
                        <?php
                            if ($product['stock'] > 10) echo 'available';
                            elseif ($product['stock'] > 0 && $product['stock'] <= 10) echo 'low';
                            else echo 'unavailable';
                        ?>
                    ">
                        Stok: <?= htmlspecialchars($product['stock']) ?> unit
                        <?php if ($product['stock'] <= 0): ?>
                            (Stok Habis)
                        <?php elseif ($product['stock'] <= 10): ?>
                            (Stok Hampir Habis!)
                        <?php endif; ?>
                    </div>

                    <button class="btn btn-primary-custom btn-add-to-cart mt-3" data-product-id="<?= $product['id'] ?>" <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>>
                        <i class="fas fa-cart-plus"></i> <?= ($product['stock'] <= 0) ? 'Stok Habis' : 'Tambah ke Keranjang' ?>
                    </button>
                    <a href="javascript:history.back()" class="btn btn-outline-secondary mt-3 ms-2">Kembali</a>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-secondary text-white py-4 mt-5">
        <div class="container text-center">
            <p>&copy; <?= date('Y') ?> KanaStore. All Rights Reserved.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js  "></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js  "></script>

    <script>
        // Fungsi untuk menampilkan toast
        function showToast(message, isSuccess = true) {
            const toastContainer = document.getElementById('toast-container') || (() => {
                const container = document.createElement('div');
                container.id = 'toast-container';
                container.style.cssText = `
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    z-index: 9999;
                    display: flex;
                    flex-direction: column;
                    gap: 10px;
                `;
                document.body.appendChild(container);
                return container;
            })();

            const toast = document.createElement('div');
            toast.className = `alert ${isSuccess ? 'alert-success' : 'alert-danger'} mb-0`;
            toast.style.cssText = `
                min-width: 300px;
                opacity: 0;
                transition: opacity 0.3s ease;
            `;
            toast.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                    <span>${message}</span>
                    <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
                </div>
            `;

            toastContainer.appendChild(toast);

            setTimeout(() => toast.style.opacity = '1', 10);

            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.btn-add-to-cart').forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    
                    const isLoggedIn = <?php echo json_encode($loggedIn); ?>;
                    if (!isLoggedIn) {
                        showToast('Anda harus login untuk menambahkan produk ke keranjang!', false);
                        window.location.href = 'login.php';
                        return;
                    }

                    fetch('cart.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: 'action=add&product_id=' + productId + '&quantity=1'
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.status === 'success') {
                            showToast(data.message, true); // Ganti alert jadi toast success
                            updateCartIcon(data.total_items);
                        } else {
                            showToast('Gagal menambahkan ke keranjang: ' + data.message, false); // Ganti alert jadi toast error
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Terjadi kesalahan saat menambahkan ke keranjang.', false); // Ganti alert jadi toast error
                    });
                });
            });

            function updateCartIcon(count) {
                const mobileBadge = document.querySelector('.navbar .nav-item-icon .badge');
                const desktopBadge = document.querySelector('.navbar .navbar-nav.d-lg-flex .badge');

                if (mobileBadge) {
                    if (count > 0) {
                        mobileBadge.textContent = count;
                        mobileBadge.style.display = 'inline-block';
                    } else {
                        mobileBadge.style.display = 'none';
                    }
                }
                
                if (desktopBadge) {
                    if (count > 0) {
                        desktopBadge.textContent = count;
                        desktopBadge.style.display = 'inline-block';
                    } else {
                        desktopBadge.style.display = 'none';
                    }
                }
            }
            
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
    </script>
</body>
</html>