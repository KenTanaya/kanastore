<?php
require_once __DIR__ . '/../init.php';

$id = $_GET['id'] ?? 0;
if (!$id) {
    header("Location: index.php");
    exit;
}

/* === AMBIL SEMUA GAMBAR === */
$result = $conn->prepare(
    "SELECT image_url FROM product_images WHERE product_id=?"
);
$result->bind_param("i", $id);
$result->execute();
$images = $result->get_result();

/* === HAPUS FILE GAMBAR === */
while ($img = $images->fetch_assoc()) {
    $filePath = __DIR__ . "/../../" . $img['image_url'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}

/* === HAPUS DATA DB === */
$conn->query("DELETE FROM product_images WHERE product_id=$id");
$conn->query("DELETE FROM products WHERE id=$id");

header("Location: index.php");
exit;
