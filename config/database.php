<?php
// =============================================
// DTR System - Database Configuration
// Edit these values to match your server setup
// =============================================

define('DB_HOST', 'localhost');
define('DB_USER', 'root');        // Change to your DB username
define('DB_PASS', '');            // Change to your DB password
define('DB_NAME', 'dtr_system');

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}
?>
