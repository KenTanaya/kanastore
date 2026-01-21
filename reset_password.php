<?php
session_start();
require 'config.php';

if (!isset($_SESSION['otp_verified'])) {
    header("Location: forgot_password.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    $email = $_SESSION['reset_email'];

    $stmt = $conn->prepare("
        UPDATE users 
        SET password=?, reset_otp=NULL, reset_otp_expiry=NULL
        WHERE email=?
    ");
    $stmt->bind_param("ss", $password, $email);
    $stmt->execute();

    session_destroy();
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Baru</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width:400px">
    <h4>Password Baru</h4>
    <form method="POST">
        <input type="password" name="password" class="form-control mb-3" placeholder="Password baru" required>
        <button class="btn btn-danger w-100">Simpan</button>
    </form>
</div>
</body>
</html>
