<?php
// midtrans-notification.php
require_once 'config.php';
require_once 'functions.php';

// Ambil payload dari Midtrans
$input = file_get_contents('php://input');
$notification = json_decode($input, true);

if (!$notification) {
    http_response_code(400);
    exit('Invalid notification payload');
}

// Ambil data dari notifikasi
$order_id = $notification['order_id'];
$transaction_status = $notification['transaction_status'];
$fraud_status = $notification['fraud_status'] ?? 'accept';

// Ambil data pesanan dari database
$stmt = $conn->prepare("SELECT status FROM orders WHERE id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    exit('Order not found');
}

$order = $result->fetch_assoc();
$current_status = $order['status'];

// Proses sesuai status transaksi
if ($transaction_status == 'capture' || $transaction_status == 'settlement') {
    // Pembayaran sukses

    if ($current_status === 'pending') {
        // Update status ke processing
        $stmt = $conn->prepare("UPDATE orders SET status = 'processing' WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();

        // Ambil item pesanan
        $stmt_items = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
        $stmt_items->bind_param("i", $order_id);
        $stmt_items->execute();
        $items = $stmt_items->get_result();

        // Kurangi stok produk
        while ($item = $items->fetch_assoc()) {
            $stmt_update = $conn->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmt_update->bind_param("ii", $item['quantity'], $item['product_id']);
            $stmt_update->execute();
        }

        // Kosongkan keranjang user
        $stmt_clear = $conn->prepare("DELETE FROM cart WHERE user_id = (SELECT user_id FROM orders WHERE id = ?)");
        $stmt_clear->bind_param("i", $order_id);
        $stmt_clear->execute();

        error_log("Midtrans: Order $order_id updated to processing, stock reduced, and cart cleared.");
    }

} elseif ($transaction_status == 'cancel' || $transaction_status == 'expire') {
    // Pembatalan atau kadaluarsa
    if ($current_status === 'pending') {
        $stmt = $conn->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();

        error_log("Midtrans: Order $order_id marked as cancelled.");
    }

} elseif ($transaction_status == 'deny') {
    // Pembayaran ditolak
    if ($current_status === 'pending') {
        $stmt = $conn->prepare("UPDATE orders SET status = 'failed' WHERE id = ?");
        $stmt->bind_param("i", $order_id);
        $stmt->execute();

        error_log("Midtrans: Order $order_id marked as failed.");
    }
}

// Balas dengan OK
http_response_code(200);
echo "OK";