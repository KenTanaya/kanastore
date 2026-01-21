<?php
require_once __DIR__ . '/../init.php';
require_once __DIR__ . '/../auth.php';

$id = $_GET['id'] ?? 0;
if (!$id) {
    header("Location: index.php");
    exit;
}

// Cek apakah kategori digunakan di produk
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM products WHERE category_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$count = $stmt->get_result()->fetch_assoc()['total'];

if ($count > 0) {
    die("Kategori ini masih digunakan oleh produk. Hapus produk terlebih dahulu.");
}

$stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();

header("Location: index.php?deleted=1");
exit;
?>