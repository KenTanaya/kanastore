<?php
// login.php
session_start();

require_once 'config.php';
require_once 'functions.php';

$error = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email    = sanitize_input($_POST['email']);
    $password = $_POST['password']; // jangan di-sanitize (hash)

    // 🔥 LOGIN PAKAI EMAIL
    $stmt = $conn->prepare("
        SELECT id, username, email, password, role 
        FROM users 
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password'])) {

            // 🔐 SET SESSION
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username']; // masih boleh dipakai
            $_SESSION['email']    = $user['email'];
            $_SESSION['role']     = $user['role'];

            // 🔁 REDIRECT SESUAI ROLE
            if ($user['role'] === 'admin') {
                header("Location: admin/dashboard.php");
            } else {
                header("Location: index.php");
            }
            exit;

        } else {
            $error = "Email atau password salah.";
        }
    } else {
        $error = "Email atau password salah.";
    }

    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - KanaStore</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" href="assets/favicon/favicon.ico" type="image/x-icon">

    <style>
        body { background-color: #f8f9fa; }
        .login-container {
            max-width: 400px;
            margin: 100px auto;
            padding: 30px;
            border-radius: 8px;
            box-shadow: 0 0 15px rgba(0, 0, 0, 0.1);
            background-color: #ffffff;
        }
        .btn-danger {
            background-color: #ff6347;
            border-color: #ff6347;
        }
        .btn-danger:hover {
            background-color: #e55338;
            border-color: #e55338;
        }
    </style>
</head>
<body>

<div class="login-container">
    <h2 class="text-center mb-4 text-danger">Login</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form action="login.php" method="POST">
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>

            <!-- 🔐 Forgot Password -->
            <div class="text-end mt-1">
                <a href="forgot_password.php"
                   style="font-size: 0.9rem; text-decoration: none;"
                   class="text-danger">
                    Lupa password?
                </a>
            </div>
        </div>

        <button class="btn btn-danger w-100">Login</button>
    </form>

    <p class="mt-3 text-center">
        Belum punya akun?
        <a href="register.php" class="text-danger">Daftar sekarang</a>
    </p>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
