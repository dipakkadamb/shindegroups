<?php
// ============================================================
//  config.php  —  HRMS Database Configuration
// ============================================================
//  ⚠  THIS FILE WAS COMPLETELY MISSING FROM THE SERVER.
//  Every PHP file does  require 'config.php'  but this file
//  never existed in public_html → every page crashed with:
//  "failed to open stream: No such file or directory"
//
//  STEP 1: Fill in your cPanel MySQL credentials below.
//  STEP 2: Upload this file to hr.shindegroups.com/
// ============================================================








//  ── YOUR DATABASE CREDENTIALS ───────────────────────────────
define('DB_HOST',    'localhost');
define('DB_NAME',    'hrms_db');   // cPanel format: cPanelUser_dbname
define('DB_USER',    'dipakkadam');       // cPanel format: cPanelUser_dbuser
define('DB_PASS',    'Admin@1234!');   // ← REPLACE THIS with your actual password
define('DB_CHARSET', 'utf8mb4');
//  ────────────────────────────────────────────────────────────

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

$pdo = null;

try {
    $dsn = 'mysql:host=' . DB_HOST
         . ';dbname='    . DB_NAME
         . ';charset='   . DB_CHARSET;

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

} catch (PDOException $e) {
    error_log('HRMS DB Connection Failed: ' . $e->getMessage());
    die('
        <div style="font-family:sans-serif;text-align:center;margin-top:80px;color:#333;">
            <h2>&#9888; Database Connection Error</h2>
            <p>Could not connect to the database.<br>
               Open <code>config.php</code> and verify DB_HOST, DB_NAME,
               DB_USER and DB_PASS match your cPanel → MySQL Databases settings.</p>
        </div>
    ');
}
