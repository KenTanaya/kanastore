<?php
session_start();
require 'config.php';
require 'send_mail.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    // VALIDASI EMAIL
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } else {

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows === 1) {

            $otp    = rand(100000, 999999);
            $expiry = date("Y-m-d H:i:s", strtotime("+10 minutes"));

            $update = $conn->prepare(
                "UPDATE users 
                 SET reset_otp = ?, reset_otp_expiry = ? 
                 WHERE email = ?"
            );
            $update->bind_param("sss", $otp, $expiry, $email);
            $update->execute();

            // 🔥 KIRIM OTP EMAIL
            if (sendOTP($email, $otp)) {
                $_SESSION['reset_email'] = $email;
                header("Location: verify_otp.php");
                exit;
            } else {
                $error = "Gagal mengirim OTP. Silakan coba lagi.";
            }

        } else {
            $error = "Email tidak terdaftar.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Forgot Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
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
<body class="bg-light">

<div class="container mt-5" style="max-width:400px">
    <h4 class="mb-3 text-center">Lupa Password</h4>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input
            type="email"
            name="email"
            class="form-control mb-3"
            placeholder="Email terdaftar"
            required
        >
        <button class="btn btn-danger w-100">
            Kirim OTP
        </button>
    </form>
</div>

</body>
</html>
