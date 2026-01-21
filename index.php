<?php
// index.php
require_once 'config.php';
require_once 'functions.php';

$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = 0;
if ($loggedIn) {
    $cartItemCount = get_cart_item_count($conn, get_current_user_id());
}

// --- Logika Pencarian dan Filter ---
$search_query = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0; // Filter berdasarkan category_id
$show_r18 = isset($_GET['r18']) && $_GET['r18'] == 'true'; // Filter R18

$sql = "SELECT p.*, c.name AS category_name, (SELECT image_url FROM product_images WHERE product_id = p.id AND is_main = 1 LIMIT 1) AS image_url FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE 1=1";
$params = [];
$types = '';

if (!empty($search_query)) {
    $sql .= " AND p.name LIKE ?";
    $params[] = '%' . $search_query . '%';
    $types .= 's';
}

if ($category_filter > 0) {
    $sql .= " AND p.category_id = ?";
    $params[] = $category_filter;
    $types .= 'i';
}

// Filter R18+
if (!$show_r18) {
    $sql .= " AND p.is_r18 = FALSE";
}


$sql .= " ORDER BY p.created_at DESC"; // Urutkan produk terbaru tampil di atas

$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result_products = $stmt->get_result();
} else {
    // Handle error jika prepared statement gagal
    $result_products = null;
    error_log("Failed to prepare statement: " . $conn->error);
}

// Ambil semua kategori untuk filter
$categories = get_categories($conn);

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
    <title>KanaStore - Koleksi Terbaik Anime & Game Merchandise</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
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
            background-color: #e55338; /* Darker tomato */
            border-color: #e55338;
        }

        .sidebar {
            background-color: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            margin-bottom: 20px;
        }

        .product-card {
            border: none;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
            transition: transform 0.2s ease-in-out;
            margin-bottom: 20px;
        }
        .product-card:hover {
            transform: translateY(-5px);
        }
        .product-card img {
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
            max-height: 250px; /* Atur tinggi gambar */
            object-fit: cover; /* Pastikan gambar memenuhi area tanpa terdistorsi */
            width: 100%;
        }
        .product-card .card-body {
            padding: 15px;
        }
        .product-card .card-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--secondary-color);
            min-height: 50px; /* Agar tinggi card seragam */
        }
        .product-card .card-text {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .product-card .product-price {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-top: 10px;
        }
        .product-card .btn-add-to-cart {
            width: 100%;
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            transition: background-color 0.2s ease;
        }
        .product-card .btn-add-to-cart:hover {
            background-color: #e55338;
            border-color: #e55338;
        }
        .category-list .list-group-item {
            border: none;
            padding: 8px 0;
            font-size: 0.95rem;
            color: var(--secondary-color);
        }
        .category-list .list-group-item.active {
            font-weight: bold;
            color: var(--primary-color);
            background-color: transparent;
        }
        .category-list .list-group-item:hover {
            color: var(--primary-color);
        }
        
        /* Gaya untuk badge R18+ */
        .product-badge-r18 {
            position: absolute;
            top: 10px;
            right: 10px;
            background-color: red;
            color: white;
            padding: 5px 8px;
            border-radius: 5px;
            font-weight: bold;
            font-size: 0.8rem;
        }
        
        /* Untuk halaman keranjang/checkout, dst. */
        .page-header {
            background-color: var(--primary-color);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
        }
        .page-header h1 {
            font-weight: bold;
        }

        .nav-item-icon {
            margin-right: 1rem;
        }

        /* === CSS PERBAIKAN UNTUK TAMPILAN MOBILE === */
        @media (max-width: 991.98px) {
            
            /* Tautan Beranda agar terlihat di mobile */
            .navbar-nav .nav-item-mobile-home {
                display: flex !important;
                align-items: center;
                margin-right: 1rem;
            }

            /* Hapus margin-right di ikon mobile agar lebih rapat ke kanan */
            .navbar .nav-item-icon {
                margin-right: 0.75rem;
            }
            .navbar .nav-item-icon:last-child {
                margin-right: 0;
            }
            
            /* Kelompok icon di kanan atas (order-lg-last) tampil di mobile */
            .navbar .navbar-nav.order-lg-last {
                flex-direction: row; 
                align-items: center;
                margin-left: auto !important;
                margin-right: 0 !important;
            }
            
            /* Tambahkan sedikit ruang untuk tombol refresh */
            .navbar .nav-item-refresh {
                 margin-right: 0.75rem;
            }

            /* Sembunyikan form search desktop */
            .navbar .form-search-desktop {
                display: none !important;
            }

            /* Atur form search mobile agar full width di bawah navbar-brand */
            .navbar .form-search-mobile {
                padding: 8px 16px !important; 
                background-color: var(--primary-color);
            }
            
            /* Sembunyikan link desktop di mobile */
            .d-lg-none-mobile-only {
                display: none !important;
            }
        }
        
        /* Perbaikan: Atur agar item-item desktop muncul kembali */
        @media (min-width: 992px) {
             /* Mengembalikan tampilan link desktop */
            .navbar .collapse .navbar-nav {
                display: flex !important;
            }
            /* Menghilangkan margin di mobile ikon untuk desktop */
            .nav-item-icon {
                margin-right: 1rem;
            }
            .navbar .nav-item-mobile-home {
                 display: none !important;
            }
            /* Tombol refresh hanya di mobile, sembunyikan di desktop */
            .navbar .nav-item-refresh {
                 display: none !important;
            }
        }


        .footer-custom {
    /* Warna background yang mendekati abu-abu muda di gambar */
    background-color: #fafafaff; 
    color: var(--secondary-color);
}
.footer-heading {
    /* Untuk judul kolom: Informasi, Payment, Interact with us */
    font-weight: bold;
    color: var(--secondary-color); 
    margin-bottom: 15px;
}
.footer-link,
.footer-contact-info a {
    color: var(--secondary-color);
    text-decoration: none;
    font-size: 0.9rem;
}
.footer-link:hover,
.footer-contact-info a:hover {
    color: var(--primary-color);
}
.footer-title {
    font-size: 2.5rem; /* Ukuran font besar */
    font-weight: bold; /* Extra bold */
    color: var(--primary-color);
    line-height: 1;
}
.footer-contact-highlight {
    color: var(--primary-color);
    font-weight: 600;
}
.payment-logo-container {
    max-width: 250px; /* Diperbesar untuk memberi ruang lebih */
}
.payment-logo-container img {
    width: 200px !important; /* Ubah lebar gambar menjadi 200px */
    height: auto;
}
.social-media-container img {
    height: 35px; /* Tinggi ikon media sosial */
    margin-right: 10px;
}
        
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
        <div class="container">
            
            <a class="navbar-brand" href="index.php">KanaStore</a>
            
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

                <form class="d-flex form-search-desktop d-none d-lg-flex" action="index.php" method="GET">
                    <input class="form-control me-2" type="search" placeholder="Cari produk..." aria-label="Search" name="search" value="<?= htmlspecialchars($search_query) ?>">
                    <button class="btn btn-outline-light" type="submit"><i class="fas fa-search"></i></button>
                </form>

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
            <input class="form-control" type="search" placeholder="Cari produk..." aria-label="Search" name="search" value="<?= htmlspecialchars($search_query) ?>">
        </form>
    </nav>
    
    <div class="container mt-4">
        <div class="row">
            <div class="col-md-3">
                <div class="sidebar">
                    <h5 class="mb-3 text-primary-custom">Kategori</h5>
                    <div class="list-group category-list">
                        <a href="index.php?<?= !empty($search_query) ? 'search=' . htmlspecialchars($search_query) . '&' : '' ?><?= $show_r18 ? 'r18=true&' : '' ?>" class="list-group-item list-group-item-action <?= ($category_filter == 0) ? 'active' : '' ?>">Semua Produk</a>
                        <?php foreach ($categories as $cat): ?>
                            <a href="index.php?category=<?= $cat['id'] ?><?= !empty($search_query) ? '&search=' . htmlspecialchars($search_query) : '' ?><?= $show_r18 ? '&r18=true' : '' ?>" class="list-group-item list-group-item-action <?= ($category_filter == $cat['id']) ? 'active' : '' ?>">
                                <?= htmlspecialchars($cat['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <h5 class="mt-4 mb-3 text-primary-custom">Filter Lain</h5>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="true" id="filterR18" name="r18" <?= $show_r18 ? 'checked' : '' ?>>
                        <label class="form-check-label" for="filterR18">
                            Tampilkan Produk R18+
                        </label>
                    </div>
                </div>
            </div>

            <div class="col-md-9">
                <h4 class="mb-4 text-secondary">
                    <?php
                        $display_text = "Semua Produk";
                        if (!empty($search_query)) {
                            $display_text = "Hasil pencarian untuk '" . htmlspecialchars($search_query) . "'";
                        } elseif ($category_filter > 0) {
                            $selected_cat_name = "Kategori Tidak Ditemukan";
                            foreach ($categories as $cat) {
                                if ($cat['id'] == $category_filter) {
                                    $selected_cat_name = htmlspecialchars($cat['name']);
                                    break;
                                }
                            }
                            $display_text = "Produk Kategori: " . $selected_cat_name;
                        }
                        echo $display_text;
                    ?>
                </h4>

                <div class="row">
                    <?php if ($result_products && $result_products->num_rows > 0): ?>
                        <?php while ($product = $result_products->fetch_assoc()): ?>
                            <div class="col-6 col-md-6 col-lg-4 mb-4">
                                <a href="product_detail.php?id=<?= $product['id'] ?>" class="card product-card h-100 text-decoration-none text-dark">
                                    <div class="position-relative">
                                        <?php if ($product['is_r18']): ?>
                                            <span class="product-badge-r18">R18+</span>
                                            <img src="<?= htmlspecialchars($product['image_url'] ?? 'assets/images/products/product_placeholder.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy" style="filter: blur(5px);">
                                        <?php else: ?>
                                            <img src="<?= htmlspecialchars($product['image_url'] ?? 'assets/images/products/product_placeholder.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>" loading="lazy">
                                        <?php endif; ?>
                                    </div>
                                    <div class="card-body d-flex flex-column"> <h5 class="card-title"><?= htmlspecialchars($product['name']) ?></h5>
                                        <p class="card-text">Stok: <?= htmlspecialchars($product['stock']) ?></p>
                                        <p class="product-price mt-auto">IDR <?= number_format($product['price'], 0, ',', '.') ?></p>
                                        <button class="btn btn-primary-custom btn-add-to-cart mt-2" data-product-id="<?= $product['id'] ?>" <?= ($product['stock'] <= 0) ? 'disabled' : '' ?>>
                                            <i class="fas fa-cart-plus"></i> <?= ($product['stock'] <= 0) ? 'Stok Habis' : 'Tambah ke Keranjang' ?>
                                        </button>
                                    </div>
                                </a>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="col-12">
                            <div class="alert alert-info text-center" role="alert">
                                Tidak ada produk ditemukan.
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer-custom pt-5 pb-3 mt-auto">
    <div class="container">
        <div class="row pb-4 border-bottom border-secondary-subtle">
            
            <div class="col-md-4 mb-4">
                <div class="footer-title">KanaStore</div>
                <p class="small mt-1 fw-bold">-Toko Penjualan Merchandise</p>
            </div>

            <div class="col-6 col-md-2 mb-4">
                <h5 class="footer-heading">Informasi</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="aboutus.html" class="footer-link">Tentang Kami</a></li>
                    <li class="mb-2"><a href="#" class="footer-link">Cara Belanja</a></li>
                </ul>
            </div>

            <div class="col-6 col-md-3 mb-4">
                <h5 class="footer-heading">Payment</h5>
                <div class="payment-logo-container">
                    <img src="webimage/qris.png" alt="QR Code Standar Pembayaran Nasional" class="img-fluid d-block rounded">
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <h5 class="footer-heading">Interact with us</h5>
                <div class="social-media-container d-flex">
                    <a href="https://www.facebook.com/kanarv"><img src="webimage/FB.png" alt="Facebook"></a>
                    <a href="https://www.tiktok.com/@kanaciell?is_from_webapp=1&sender_device=pc"><img src="webimage/TT.png" alt="TikTok"></a>
                    <a href="https://wa.me/6285198362607"><img src="webimage/WA.png" alt="WhatsApp"></a>
                    <a href="https://www.instagram.com/ranzatsu.asw/"><img src="webimage/IG.png" alt="Instagram"></a>
                </div>
            </div>
        </div>

        <div class="row pt-4 pb-4 border-bottom border-secondary-subtle">
            <div class="col-md-6 mb-3">
                <h5 class="footer-heading">Kontak</h5>
                <p class="small mb-1">
                    Alamat: Graha Mandiri II Blok C, Sukodono, Sidoarjo, Jawa Timur
                </p>
                <p class="small">
                    Person: +6289624194646 (Customer Care)
                </p>
            </div>
            
            <div class="col-md-6 d-flex flex-column align-items-md-end mb-3 footer-contact-info">
                <a href="tel:+6285198362607" class="mb-2 footer-contact-highlight">
                    <i class="fas fa-phone-alt me-2"></i> +6285198362607
                </a>
                
                <a href="mailto:kanastore32@gmail.com" class="footer-contact-highlight">
                    <i class="fas fa-envelope me-2"></i> kanastore32@gmail.com
                </a>
            </div>
        </div>
        
        <div class="row py-3">
            <div class="col-md-6 small">
                <span class="fw-bold">Dari Fans, Oleh Fans, Untuk Fans!</span>
            </div>
            <div class="col-md-6 text-md-end small">
                &copy;<?= date('Y') ?> - KanaStore Team
            </div>
        </div>
    </div>
</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.7.1/jquery.min.js"></script>

    <script>
        // Fungsi untuk mengelola filter (kategori, R18+)
        function applyFilter(paramName, paramValue) {
            const url = new URL(window.location.href);
            
            // Pertahankan parameter search dan categorya
            const currentSearch = url.searchParams.get('search');
            const currentCategory = url.searchParams.get('category');

            if (currentSearch) {
                url.searchParams.set('search', currentSearch);
            }
            if (currentCategory) {
                url.searchParams.set('category', currentCategory);
            }
            
            // Terapkan parameter yang baru diubah (misal r18)
            if (paramValue) {
                url.searchParams.set(paramName, paramValue);
            } else {
                url.searchParams.delete(paramName);
            }

            // Hapus parameter page jika ada, agar kembali ke halaman 1 setelah filter
            url.searchParams.delete('page');
            window.location.href = url.toString();
        }

        document.addEventListener('DOMContentLoaded', function() {
            // Event listener untuk tombol "Tambah ke Keranjang"
            document.querySelectorAll('.btn-add-to-cart').forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.dataset.productId;
                    
                    // Cek apakah user sudah login
                    const isLoggedIn = <?php echo json_encode($loggedIn); ?>;
                    if (!isLoggedIn) {
                        alert('Anda harus login untuk menambahkan produk ke keranjang!');
                        window.location.href = 'login.php'; // Arahkan ke halaman login
                        return;
                    }

                    // Lakukan AJAX request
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
                            alert(data.message);
                            // Update tampilan jumlah item di keranjang
                            updateCartIcon(data.total_items);
                        } else {
                            alert('Gagal menambahkan ke keranjang: ' + data.message);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        alert('Terjadi kesalahan saat menambahkan ke keranjang.');
                    });
                });
            });

            // Fungsi untuk update icon keranjang
            function updateCartIcon(count) {
                // Selektor untuk badge keranjang di mobile dan desktop
                const mobileBadge = document.querySelector('.navbar .nav-item-icon.d-lg-none .badge');
                const desktopBadge = document.querySelector('.navbar .d-none.d-lg-flex .nav-link .badge');

                // Update badge mobile
                if (mobileBadge) {
                    if (count > 0) {
                        mobileBadge.textContent = count;
                        mobileBadge.style.display = 'inline-block';
                    } else {
                        mobileBadge.style.display = 'none';
                    }
                }
                
                // Update badge desktop
                if (desktopBadge) {
                    if (count > 0) {
                        desktopBadge.textContent = count;
                        desktopBadge.style.display = 'inline-block';
                    } else {
                        desktopBadge.style.display = 'none';
                    }
                }
            }


            // Event listener untuk checkbox filter R18+
            const filterR18Checkbox = document.getElementById('filterR18');
            if (filterR18Checkbox) {
                filterR18Checkbox.addEventListener('change', function() {
                    applyFilter('r18', this.checked ? 'true' : '');
                });
            }
            
            // --- JavaScript untuk Tampilan Mobile (Search Toggle) ---
            const searchToggleMobile = document.getElementById('searchToggleMobile');
            const mobileSearchForm = document.getElementById('mobileSearchForm'); 

            if (searchToggleMobile && mobileSearchForm) {
                searchToggleMobile.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Toggle class d-none dan d-flex untuk menampilkan/menyembunyikan form
                    if (mobileSearchForm.classList.contains('d-none')) {
                        mobileSearchForm.classList.remove('d-none');
                        mobileSearchForm.classList.add('d-flex');
                        mobileSearchForm.querySelector('input[type="search"]').focus();
                    } else {
                        mobileSearchForm.classList.remove('d-flex');
                        mobileSearchForm.classList.add('d-none');
                    }
                });
            }
            
             // --- JavaScript untuk Tombol Refresh Mobile ---
            const refreshMobileButton = document.getElementById('refreshMobileButton');
            if (refreshMobileButton) {
                refreshMobileButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    
                    // Fungsionalitas baru: Arahkan ke index.php tanpa parameter apapun
                    // Ini akan menghapus search, category, dan r18 filter.
                    window.location.href = 'index.php'; 
                });
            }
        });


        
    </script>
</body>
</html>