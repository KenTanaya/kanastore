<?php
// beranda.php (Halaman Utama / Home)

require_once 'config.php';
require_once 'functions.php';

$userId = get_current_user_id();
$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = get_cart_item_count($conn, $userId);

// Ambil semua produk untuk ditampilkan di bawah slide
$products = [];
// Query ini mengambil ID, nama, harga, stok, dan URL gambar utama dari tabel products
$stmt = $conn->prepare("SELECT id, name, price, stock, (SELECT image_url FROM product_images WHERE product_id = products.id AND is_main = 1 LIMIT 1) AS image_url FROM products ORDER BY created_at DESC");
if ($stmt === false) {
    die("Terjadi kesalahan fatal saat mengambil data produk: " . $conn->error);
}
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$stmt->close();

// Ambil data untuk Carousel/Slide dari database
$slides = [];

if ($conn) {
    // Gunakan 'image_url AS image' agar kompatibel dengan HTML carousel
    $stmt = $conn->prepare("SELECT image_url AS image, caption FROM slideshow WHERE is_active = 1 ORDER BY sort_order ASC");
    
    if ($stmt === false) {
        error_log("Gagal mengambil data slide: " . $conn->error);
    } else {
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            while ($row = $result->fetch_assoc()) {
                $slides[] = $row; 
            }
        }
        $stmt->close();
    }
} else {
    $slides = [];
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
    <title>Beranda - KanaStore</title>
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

        /* Styling untuk Card Produk */
        .product-card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s;
            height: 100%; /* Penting untuk tampilan grid yang rapi */
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
        }
        .product-card img {
            height: 200px;
            object-fit: cover;
            border-top-left-radius: 8px;
            border-top-right-radius: 8px;
        }
        .product-card .card-body {
            padding: 15px;
        }
        .product-card .card-title {
            font-size: 1.1rem;
            font-weight: bold;
            height: 3em; /* Batasi tinggi untuk nama produk */
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .product-card .card-text {
            color: var(--primary-color);
            font-weight: bold;
            font-size: 1.25rem;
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

        /* ----- PERUBAHAN UTAMA UNTUK CAROUSEL START ----- */
        .carousel-item img {
            /* Tinggi maksimum gambar: kecilkan dari 400px menjadi 300px */
            max-height: 300px; 
            object-fit: cover;
            width: 100%;
            /* Pastikan border-radius diterapkan */
            border-radius: 8px !important; 
        }
        
        /* Kecilkan dan rapikan indicators (tanda slide) */
        .carousel-indicators [data-bs-target] {
            width: 15px; 
            height: 3px;
            margin-right: 3px;
            margin-left: 3px;
            background-color: white;
            opacity: 0.5;
        }
        .carousel-indicators .active {
            opacity: 1;
        }
        
        /* Kecilkan dan rapikan controls (panah prev/next) */
        .carousel-control-prev-icon,
        .carousel-control-next-icon {
            background-color: rgba(52, 58, 64, 0.7); /* Dark gray transparan */
            background-size: 35%, 35%; /* Kecilkan ikon panah di dalamnya */
            border-radius: 50%; /* Buat bulat */
            padding: 1rem; 
            opacity: 1; /* Pastikan terlihat jelas */
        }

        /* Tambahkan bayangan lembut di sekitar carousel agar terlihat rapi */
        #productCarousel {
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
            overflow: hidden; /* Penting untuk menahan bayangan dalam batas */
        }

        /* Caption di Carousel */
        .carousel-caption {
            /* Pindahkan caption sedikit ke atas */
            bottom: 10px; 
            padding: 5px 10px;
        }
        /* ----- PERUBAHAN UTAMA UNTUK CAROUSEL END ----- */


        /* Search Bar di Navigasi */
        .form-search-desktop {
            align-items: center; 
            margin-right: 15px;
        }
        .form-search-desktop input[type="search"] {
            display: none !important;
        }
        
        /* Pengaturan Responsif */
        @media (max-width: 991.98px) {
            .navbar .form-search-desktop {
                display: none;
            }
            .navbar .form-search-mobile {
                display: flex;
                width: 100%;
                order: 1; 
                margin-top: 10px;
            }
            /* Sesuaikan tinggi gambar di mobile */
            .carousel-item img {
                max-height: 200px; 
            }
        }
        
        .nav-item-icon {
            margin-right: 1rem;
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
            <a class="navbar-brand" href="beranda.php">KanaStore</a>
            
            <ul class="navbar-nav ms-auto d-flex flex-row order-lg-last">
                
            
                <li class="nav-item nav-item-icon">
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
                        <a class="nav-link active" href="#">Beranda</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="aboutus.html">Tentang Kami</a>
                    </li>
                    
                </ul>

                <ul class="navbar-nav ms-auto d-none d-lg-flex">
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
                
                <form class="d-flex form-search-desktop me-2" action="index.php" method="GET">
                    <input class="form-control me-2" type="search" placeholder="Cari produk..." aria-label="Search" name="search">
                    
                    <button class="btn btn-outline-light" type="submit"><i class="fas fa-search"></i></button>
                </form>

            </div>
        </div>
        
        
    </nav>
    
    <main class="container mt-4 mb-5">
        <div id="productCarousel" class="carousel slide mb-5" data-bs-ride="carousel" data-bs-interval="4000">
            <div class="carousel-indicators">
                <?php foreach ($slides as $index => $slide): ?>
                    <button type="button" data-bs-target="#productCarousel" data-bs-slide-to="<?= $index ?>" class="<?= $index === 0 ? 'active' : '' ?>" aria-current="<?= $index === 0 ? 'true' : 'false' ?>" aria-label="Slide <?= $index + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
            <div class="carousel-inner">
                <?php foreach ($slides as $index => $slide): ?>
                    <div class="carousel-item <?= $index === 0 ? 'active' : '' ?>">
                        <img src="<?= htmlspecialchars($slide['image']) ?>" class="d-block rounded" alt="<?= htmlspecialchars($slide['caption']) ?>">
                        <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded">
                            <h5><?= htmlspecialchars($slide['caption']) ?></h5>
                        </div>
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
        <h2 class="mb-4 text-center">Semua Produk Terbaru</h2>
        
        <?php if (!empty($products)): ?>
            <div class="row row-cols-2 row-cols-md-4 row-cols-lg-5 g-3">
                <?php foreach ($products as $product): ?>
                    <div class="col">
                        <div class="card product-card">
                            <a href="product_detail.php?id=<?= $product['id'] ?>" class="text-decoration-none text-dark">
                                <img src="<?= htmlspecialchars($product['image_url'] ?? 'assets/images/products/product_placeholder.jpg') ?>" class="card-img-top" alt="<?= htmlspecialchars($product['name']) ?>">
                                <div class="card-body">
                                    <h5 class="card-title" title="<?= htmlspecialchars($product['name']) ?>"><?= htmlspecialchars($product['name']) ?></h5>
                                    <p class="card-text">IDR <?= number_format($product['price'], 0, ',', '.') ?></p>
                                    <?php if ($product['stock'] == 0): ?>
                                        <span class="badge bg-danger">Stok Habis</span>
                                    <?php elseif ($product['stock'] < 5): ?>
                                        <span class="badge bg-warning text-dark">Stok Tinggal Sedikit</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Stok Tersedia</span>
                                    <?php endif; ?>
                                </div>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="alert alert-info text-center" role="alert">
                Belum ada produk yang tersedia saat ini.
            </div>
        <?php endif; ?>
    </main>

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
                    <a href="#"><img src="webimage/FB.png" alt="Facebook"></a>
                    <a href="#"><img src="webimage/TT.png" alt="TikTok"></a>
                    <a href="#"><img src="webimage/WA.png" alt="WhatsApp"></a>
                    <a href="#"><img src="webimage/IG.png" alt="Instagram"></a>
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
    
</body>
</html>