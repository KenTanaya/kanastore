<?php
// logout.php
require_once 'config.php'; // Untuk memulai sesi jika belum dimulai

// Hapus semua variabel sesi
$_SESSION = array();

// Hapus sesi cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

session_destroy();

// Redirect ke halaman utama atau login
header("Location: index.php");
exit();
?>