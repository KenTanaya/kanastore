<?php
// navbar.php
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit;
}
?>

<nav class="navbar navbar-expand-lg navbar-dark sticky-top" style="background-color: #ff6347;">
    <div class="container-fluid">
        <!-- Brand -->
        <a class="navbar-brand fw-bold" href="/KanaStore/admin/dashboard.php">
            <i class=""></i>KanaStore Admin
        </a>

        <!-- Toggle Button -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarAdmin">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Menu -->
        <div class="collapse navbar-collapse" id="navbarAdmin">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/KanaStore/admin/dashboard.php">
                        <i class=""></i> Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/KanaStore/admin/products/index.php">
                        <i class=""></i> Products
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link" href="/KanaStore/admin/categories/index.php">
                        <i class=""></i> Kategori
                    </a>
                    
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="/KanaStore/admin/slides/index.php">
                        <i class=""></i> Slides
                    </a>
                </li>
            </ul>

            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <a class="nav-link" href="/KanaStore/admin/logout.php" style="color: #ffebee;" onmouseover="this.style.color='#fff'" onmouseout="this.style.color='#ffebee'">
                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<style>
    .navbar-brand {
        font-size: 1.2rem;
    }

    .navbar-nav .nav-link {
        color: rgba(255, 255, 255, 0.85);
    }

    .navbar-nav .nav-link:hover {
        color: white;
    }

    .dropdown-menu {
        background-color: #fff;
        border: none;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }

    .dropdown-item:hover {
        background-color: #ffebee;
    }
</style>