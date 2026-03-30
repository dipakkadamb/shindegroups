<?php
// Prevent direct access if accidentally placed in public
if (basename($_SERVER['PHP_SELF']) == basename(__FILE__)) { die('Access denied'); }

$host = 'localhost:3306';
$db   = 'hrms_db';
$user = 'dipakkadam';
$pass = 'Admin@1234!';
$dsn  = "mysql:host=$host;dbname=$db;charset=utf8mb4";

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    // Log error internally, do not show details to user
    error_log($e->getMessage());
    die('Database connection error. Please try again later.');
}
?>