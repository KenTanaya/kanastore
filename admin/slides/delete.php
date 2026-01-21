<?php
require "../auth.php";
require "../../config.php";

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = (int)$_GET['id'];

/* Ambil path gambar */
$stmt = $conn->prepare("SELECT image_url FROM slides WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
$slide = $res->fetch_assoc();
$stmt->close();

/* Hapus file */
if ($slide) {
    $filePath = "../../" . $slide['image_url'];
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}

/* Hapus DB */
$stmt = $conn->prepare("DELETE FROM slides WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

header("Location: index.php");
exit();
