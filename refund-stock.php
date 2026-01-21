<?php
// refund-stock.php
require_once 'config.php';

// Ambil order_id dari parameter
$order_id = $_GET['order_id'] ?? null;

if (!$order_id) {
    http_response_code(400);
    die('Order ID tidak valid');
}

// Ambil item pesanan
$stmt = $conn->prepare("SELECT product_id, quantity FROM order_items WHERE order_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    http_response_code(404);
    die('Order items tidak ditemukan');
}

// Kembalikan stok produk
while ($item = $result->fetch_assoc()) {
    $stmt_update = $conn->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
    $stmt_update->bind_param("ii", $item['quantity'], $item['product_id']);
    $stmt_update->execute();
}

// Update status pesanan jadi 'failed' atau 'cancelled'
$stmt_status = $conn->prepare("UPDATE orders SET status = 'failed' WHERE id = ?");
$stmt_status->bind_param("i", $order_id);
$stmt_status->execute();

// Log aktivitas
error_log("Refund stock executed for order $order_id");

// Balas dengan OK
http_response_code(200);
echo "Stock refunded for order $order_id";