<?php
/**
 * config.php  –  Central configuration loader
 * Reads .env from project root and defines app constants.
 */

declare(strict_types=1);

// ── Locate project root ────────────────────────────────────────────────────
defined('ROOT_PATH') || define('ROOT_PATH', dirname(__DIR__));

// ── Load .env ─────────────────────────────────────────────────────────────
$envFile = ROOT_PATH . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) continue;
        if (str_contains($line, '=')) {
            [$key, $val] = explode('=', $line, 2);
            $key = trim($key);
            $val = trim($val, " \t\n\r\0\x0B\"'");
            if (!array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $val;
                putenv("$key=$val");
            }
        }
    }
}

function env(string $key, mixed $default = null): mixed
{
    return $_ENV[$key] ?? getenv($key) ?: $default;
}

// ── App constants ──────────────────────────────────────────────────────────
define('APP_NAME',    env('APP_NAME', 'QR Portal'));
define('APP_URL',     rtrim(env('APP_URL', 'http://localhost'), '/'));
define('APP_ENV',     env('APP_ENV', 'production'));
define('APP_DEBUG',   APP_ENV === 'development');

// ── Database ───────────────────────────────────────────────────────────────
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_PORT', (int)env('DB_PORT', 3306));
define('DB_NAME', env('DB_NAME', 'qr_portal'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', ''));

// ── Upload path ────────────────────────────────────────────────────────────
$rawUploadPath = env('UPLOAD_PATH', 'uploads');
define('UPLOAD_PATH',
    str_starts_with($rawUploadPath, '/')
        ? $rawUploadPath
        : ROOT_PATH . '/' . $rawUploadPath
);

define('UPLOAD_MAX_SIZE', 20 * 1024 * 1024); // 20 MB
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'image/jpeg',
    'image/png',
    'image/gif',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
]);
define('ALLOWED_EXTENSIONS', ['pdf','jpg','jpeg','png','gif','doc','docx','xls','xlsx']);

// ── Security ───────────────────────────────────────────────────────────────
define('SESSION_SECRET',       env('SESSION_SECRET', 'change_me_in_env'));
define('OTP_EXPIRY_MINUTES',   (int)env('OTP_EXPIRY_MINUTES', 15));
define('MAX_LOGIN_ATTEMPTS',   (int)env('MAX_LOGIN_ATTEMPTS', 5));
define('TOKEN_EXPIRY_DAYS',    (int)env('TOKEN_EXPIRY_DAYS', 0));

// ── Mail ───────────────────────────────────────────────────────────────────
define('MAIL_FROM',      env('MAIL_FROM', 'noreply@localhost'));
define('MAIL_FROM_NAME', env('MAIL_FROM_NAME', APP_NAME));
define('SMTP_HOST',      env('SMTP_HOST', ''));
define('SMTP_PORT',      (int)env('SMTP_PORT', 587));
define('SMTP_USER',      env('SMTP_USER', ''));
define('SMTP_PASS',      env('SMTP_PASS', ''));
define('SMTP_SECURE',    env('SMTP_SECURE', 'tls'));

// ── Error display ──────────────────────────────────────────────────────────
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(0);
}

// ── Session config ─────────────────────────────────────────────────────────
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_secure',   isset($_SERVER['HTTPS']) ? '1' : '0');
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime',  '3600');
