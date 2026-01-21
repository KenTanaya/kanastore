<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// naik 1 folder → KanaStore/
require_once __DIR__ . '/../config.php';
