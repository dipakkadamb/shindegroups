<?php
// config.php
$host     = 'localhost';
$port     = '3306';
$dbname   = 'shinde_inventory';
$username = 'dipakkadam';
$password = 'Admin@1234!';
$charset  = 'utf8mb4';

try {
    $dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
    $pdo = new PDO($dsn, $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die(json_encode(['error' => "Database Connection Failed: " . $e->getMessage()]));
}
?>