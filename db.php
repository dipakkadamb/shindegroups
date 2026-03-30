<?php
// ALLOW REACT TO COMMUNICATE
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");

// YOUR CREDENTIALS
$host = 'localhost';
$db   = 'qr_data';       // Updated DB Name
$user = 'dipakkadam';    // Updated User
$pass = 'Admin@1234!';   // Updated Password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
    // Set error mode to exception to catch connection issues
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    // Return JSON error so the React Frontend knows what happened
    die(json_encode(["status" => "error", "message" => "Database Connection Failed: " . $e->getMessage()]));
}
?>