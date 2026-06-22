<?php
// Wola KasiConnect - Smart Database Connection Config
// Designed for a local environment like XAMPP or WAMP

$host = 'localhost';
$dbname = 'kasiconnect';
$username = 'root';
$password = ''; // Default is empty in XAMPP/WAMP

$pdo = null;
$db_error = null;

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Capture error instead of crashing, allowing mock data mode
    $db_error = $e->getMessage();
}
?>
