<?php
session_start();
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

/* Ambil foto lama */
$stmt = $conn->prepare("SELECT photo FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* Hapus file jika ada */
if (!empty($user['photo']) && file_exists($user['photo'])) {
    unlink($user['photo']);
}

/* Set NULL di database */
$update = $conn->prepare("UPDATE users SET photo = NULL WHERE id = ?");
$update->bind_param("i", $user_id);
$update->execute();

header("Location: profile.php");
exit;
