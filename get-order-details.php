<?php
require_once 'config.php';
require_once 'functions.php';

if (!is_logged_in()) {
    echo json_encode(['error' => 'Tidak diizinkan.']);
    exit;
}

$order_id = $_GET['order_id'] ?? null;
$user_id = get_current_user_id();

if (!$order_id) {
    echo json_encode(['error' => 'ID pesanan tidak valid.']);
    exit;
}

// Cek kepemilikan pesanan
$stmt = $conn->prepare("SELECT id FROM orders WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows === 0) {
    echo json_encode(['error' => 'Pesanan tidak ditemukan atau bukan milik Anda.']);
    exit;
}

// Ambil detail pesanan
$sql = "
    SELECT 
        o.id AS order_id,
        o.created_at,
        o.total_price,
        o.status,
        oi.quantity,
        oi.price_at_order,
        p.name AS product_name,
        pi.image_url
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = 1
    WHERE o.id = ?
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo json_encode(['error' => 'Tidak ada item dalam pesanan ini.']);
    exit;
}

$rows = $result->fetch_all(MYSQLI_ASSOC);

$response = [
    'order_id' => $rows[0]['order_id'],
    'created_at' => $rows[0]['created_at'],
    'total_price' => (float)$rows[0]['total_price'],
    'status' => $rows[0]['status'],
    'items' => []
];

foreach ($rows as $row) {
    $response['items'][] = [
        'product_name' => $row['product_name'],
        'quantity' => (int)$row['quantity'],
        'price_at_order' => (float)$row['price_at_order'],
        'image_url' => $row['image_url'] ?: 'https://via.placeholder.com/60'
    ];
}

echo json_encode($response);