<?php
require_once 'config.php';
require_once 'functions.php';

$orderId = $_GET['order'] ?? null;
$statusType = $_GET['status'] ?? 'unknown'; // success, pending, error

$orderData = null;
$statusDb = 'Gagal memuat'; 

if ($orderId) {
    // Ambil detail pesanan dari database berdasarkan $orderId
    $stmt = $conn->prepare("SELECT total_price, status, payment_type FROM orders WHERE id = ?");
    $stmt->bind_param("i", $orderId);
    $stmt->execute();
    $result = $stmt->get_result();
    $orderData = $result->fetch_assoc();
    $statusDb = $orderData['status'] ?? 'Pesanan tidak ditemukan';
}

// Logika tampilan berdasarkan status:
if ($statusDb === 'settlement' || $statusDb === 'processing') {
    $title = "Pembayaran Berhasil!";
    $alertType = "success";
    $message = "Terima kasih! Pesanan Anda telah lunas. Kami akan segera memproses pengiriman.";
} elseif ($statusDb === 'pending') {
    $title = "Menunggu Pembayaran";
    $alertType = "warning";
    $message = "Silakan selesaikan pembayaran IDR " . number_format($orderData['total_price'], 0, ',', '.') . " melalui " . htmlspecialchars($orderData['payment_type'] ?? 'metode yang dipilih') . ". Cek instruksi di email Anda.";
} else {
    $title = "Transaksi Dibatalkan/Gagal";
    $alertType = "danger";
    $message = "Transaksi Anda tidak berhasil diproses. Anda dapat mencoba kembali dari keranjang.";
}
?>
<!DOCTYPE html>
<body>
    <div class="container mt-5">
        <div class="alert alert-<?= $alertType ?> text-center">
            <h4><?= $title ?></h4>
            <p><?= $message ?></p>
            <?php if ($statusDb === 'pending'): ?>
                 <p class="mt-3">Status database saat ini: **<?= strtoupper($statusDb) ?>**</p>
                 <a href="cart.php" class="btn btn-warning">Lihat Keranjang</a>
            <?php endif; ?>
        </div>
        <a href="index.php" class="btn btn-primary">Kembali ke Beranda</a>
    </div>
</body>
</html>