<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$stmt = $conn->prepare("
    SELECT username, phone, email, role, photo
    FROM users
    WHERE id = ?
    LIMIT 1
");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* FOTO PROFIL */
$photo = (!empty($user['photo']) && file_exists($user['photo']))
    ? $user['photo']
    : 'assets/images/profile/default.png';

// Data untuk navbar
$loggedIn = is_logged_in();
$currentUsername = get_current_username();
$cartItemCount = 0;
if ($loggedIn) {
    $cartItemCount = get_cart_item_count($conn, get_current_user_id());
}

$profilePhoto = $photo; // Gunakan foto profil yang sudah diambil
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Profil Saya - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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

        .profile-card {
            max-width: 420px;
            margin: 30px auto;
            padding: 30px;
            border-radius: 12px;
            background: #fff;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            text-align: center;
        }
        .profile-photo {
            width: 130px;
            height: 130px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid var(--primary-color);
            margin-bottom: 15px;
        }
        .profile-name {
            font-size: 22px;
            font-weight: 600;
        }
        .profile-info {
            color: #555;
            font-size: 14px;
        }
        .btn-orange {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: #fff;
        }
        .btn-orange:hover {
            background-color: #e0553b;
            border-color: #e0553b;
        }
        .navbar-brand {
            font-weight: bold;
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: var(--primary-color);">
        <div class="container">

            <!-- Tombol Back + Brand -->
            <div class="d-flex align-items-center">
                <a class="navbar-brand me-3" href="javascript:history.back()">
                <i class="fas fa-arrow-left"></i> 
            </a>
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
    </nav>

    <div class="container">
        <div class="profile-card">
            <img src="<?= htmlspecialchars($photo) ?>" class="profile-photo" alt="Foto Profil">

            <div class="profile-name">
                <?= htmlspecialchars($user['username']) ?>
            </div>

            <div class="profile-info mt-2">
                <div><i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email'] ?? '-') ?></div>
                <div><i class="fas fa-phone"></i> <?= htmlspecialchars($user['phone'] ?? '-') ?></div>
                <div class="text-muted mt-1">
                    <i class="fas fa-user-tag"></i> Role: <?= htmlspecialchars($user['role']) ?>
                </div>
            </div>

            <a href="profile_edit.php" class="btn btn-orange w-100 mt-4">
                <i class="fas fa-edit"></i> Edit Profil
            </a>

            <?php if (!empty($user['photo'])): ?>
                <a href="delete_photo.php"
                   class="btn btn-outline-danger w-100 mt-2"
                   onclick="return confirm('Hapus foto profil?')">
                    <i class="fas fa-trash-alt"></i> Hapus Foto Profil
                </a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>