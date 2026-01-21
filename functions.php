<?php
// functions.php

require_once 'config.php'; // Pastikan config.php di-include

/**
 * Fungsi untuk membersihkan input data dari potensi serangan XSS
 * @param string $data
 * @return string
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Cek apakah user sudah login
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Mendapatkan ID user yang sedang login
 * @return int|null
 */
function get_current_user_id() {
    return is_logged_in() ? $_SESSION['user_id'] : null;
}

/**
 * Mendapatkan username user yang sedang login
 * @return string|null
 */
function get_current_username() {
    return is_logged_in() ? $_SESSION['username'] : null;
}

/**
 * Mendapatkan jumlah item di keranjang belanja user
 * @param mysqli $conn
 * @param int $userId
 * @return int
 */
function get_cart_item_count($conn, $userId) {
    if (!$userId) {
        return 0; // Jika belum login, keranjang dianggap kosong
    }
    $stmt = $conn->prepare("SELECT SUM(quantity) AS total_items FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $stmt->close();
    return $row['total_items'] ?? 0;
}

/**
 * Mendapatkan semua kategori
 * @param mysqli $conn
 * @return array
 */
function get_categories($conn) {
    $categories = [];
    $sql = "SELECT id, name FROM categories ORDER BY name ASC";
    $result = $conn->query($sql);
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $categories[] = $row;
        }
    }
    return $categories;
}

function get_user_by_id($conn, $userId) {
    $stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
    if ($stmt === false) {
        // Handle error:
        error_log("Prepare statement failed: " . $conn->error);
        return false;
    }
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();
    return $user;
}
?>