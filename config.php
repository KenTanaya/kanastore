<?php
// config.php

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Ganti dengan username database Anda
define('DB_PASSWORD', '');     // Ganti dengan password database Anda
define('DB_NAME', 'KanaStore');

// Koneksi ke database MySQL
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Cek koneksi
if ($conn->connect_error) {
    die("Koneksi database gagal: " . $conn->connect_error);
}

// Mengatur charset menjadi UTF-8 untuk menghindari masalah karakter
$conn->set_charset("utf8mb4");

// Memulai sesi PHP
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}


?>