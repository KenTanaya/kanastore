<?php
session_start();
require 'config.php';

if (!isset($_SESSION['reset_email'])) {
    header("Location: forgot_password.php");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $inputOtp = trim($_POST['otp']);
    $email = $_SESSION['reset_email'];

    $stmt = $conn->prepare("
        SELECT reset_otp, reset_otp_expiry 
        FROM users 
        WHERE email = ?
        LIMIT 1
    ");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // ✅ CEK OTP & EXPIRY
        if (
            $inputOtp === $user['reset_otp'] &&
            strtotime($user['reset_otp_expiry']) >= time()
        ) {
            $_SESSION['otp_verified'] = true;
            header("Location: reset_password.php");
            exit;
        } else {
            $error = "OTP salah atau expired.";
        }
    } else {
        $error = "Data tidak ditemukan.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Verifikasi OTP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5" style="max-width:400px">
    <h4 class="mb-3">Verifikasi OTP</h4>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="text" name="otp" class="form-control mb-3"
               placeholder="Masukkan OTP" required>
        <button class="btn btn-danger w-100">Verifikasi</button>
    </form>
</div>
</body>
</html>
