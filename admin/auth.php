<?php
require_once 'init.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: /KanaStore/login.php");
    exit;
}

if ($_SESSION['role'] !== 'admin') {
    header("Location: /KanaStore/index.php");
    exit;
}

