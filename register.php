<?php
session_start();

require_once 'config.php';
require_once 'functions.php';

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = sanitize_input($_POST['username']);
    $phone    = sanitize_input($_POST['phone']);
    $password = $_POST['password'];

    // 🔐 VALIDASI
    if (strlen($username) < 3) {
        $error = "Username minimal 3 karakter.";
    } elseif (!preg_match('/^[0-9+]{10,20}$/', $phone)) {
        $error = "Nomor telepon tidak valid.";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter.";
    } else {

        // 🔍 CEK USERNAME / PHONE SUDAH ADA?
        $check = $conn->prepare("
            SELECT id FROM users
            WHERE username = ? OR phone = ?
            LIMIT 1
        ");
        $check->bind_param("ss", $username, $phone);
        $check->execute();
        $checkResult = $check->get_result();

        if ($checkResult->num_rows > 0) {
            $error = "Username atau nomor telepon sudah terdaftar.";
        } else {

            // 🔐 HASH PASSWORD
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            // 💾 SIMPAN KE DATABASE
            $stmt = $conn->prepare("
                INSERT INTO users (username, phone, password, role)
                VALUES (?, ?, ?, 'user')
            ");
            $stmt->bind_param("sss", $username, $phone, $hashedPassword);

            if ($stmt->execute()) {
                $success = "Registrasi berhasil! Silakan login.";
            } else {
                $error = "Registrasi gagal. Coba lagi.";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="assets/favicon/favicon.ico" type="image/x-icon">
    <style>
        body {
            background-color: #f8f9fa;
        }
        .register-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
        }
        .form-control:focus {
            box-shadow: 0 0 0 0.25rem rgba(255, 99, 71, 0.25);
            border-color: #ff6347;
        }
        .btn-danger {
            background-color: #ff6347; /* Tomato */
            border-color: #ff6347;
        }
        .btn-danger:hover {
            background-color: #e55338;
            border-color: #e55338;
        }
        .text-danger {
            color: #dc3545 !important;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <h2 class="text-center mb-4 text-danger">Daftar Akun KanaStore</h2>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <?= $error ?>
            </div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <?= $success ?> <a href="login.php">Login sekarang</a>
            </div>
        <?php endif; ?>
        <form action="register.php" method="POST">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input type="text" class="form-control" id="username" name="username" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Nomor Telepon</label>
                <input type="text" name="phone" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <div class="mb-3">
                <label for="confirm_password" class="form-label">Konfirmasi Password</label>
                <input type="password" class="form-control" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn btn-danger w-100">Daftar</button>
        </form>
        <p class="mt-3 text-center">Sudah punya akun? <a href="login.php" class="text-danger">Login</a></p>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>