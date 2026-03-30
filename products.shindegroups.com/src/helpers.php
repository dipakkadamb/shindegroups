<?php
/**
 * helpers.php  –  Utility functions
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ── Token generation ───────────────────────────────────────────────────────
function generatePublicId(): string
{
    do {
        $id = strtoupper(bin2hex(random_bytes(6))); // 12 hex chars
    } while (dbScalar('SELECT 1 FROM products WHERE public_id = ?', [$id]));
    return $id;
}

function generateToken(): string
{
    return bin2hex(random_bytes(32)); // 64 hex chars
}

// ── QR Code URL builder ────────────────────────────────────────────────────
function buildQrUrl(string $publicId, string $token): string
{
    return APP_URL . '/p/' . $publicId . '?t=' . $token;
}

/**
 * Generate QR PNG bytes via QR Server API (no library needed).
 * Returns raw PNG binary or false on failure.
 */
function generateQrPng(string $url): string|false
{
    $apiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&data='
              . urlencode($url);

    $ctx = stream_context_create(['http' => [
        'timeout'      => 10,
        'ignore_errors'=> true,
    ]]);

    $bytes = @file_get_contents($apiUrl, false, $ctx);
    if ($bytes === false || strlen($bytes) < 100) {
        // Fallback: generate a simple placeholder data-URL message
        return false;
    }
    return $bytes;
}

// ── File helpers ───────────────────────────────────────────────────────────
function ensureUploadDir(): void
{
    $dir = UPLOAD_PATH;
    if (!is_dir($dir)) {
        mkdir($dir, 0750, true);
    }
    // Block direct HTTP access
    $htaccess = $dir . '/.htaccess';
    if (!file_exists($htaccess)) {
        file_put_contents($htaccess, "Order deny,allow\nDeny from all\n");
    }
}

/**
 * Save an uploaded file securely, return stored filename.
 */
function saveUploadedFile(array $file, int $productId): string
{
    ensureUploadDir();

    $ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $stored    = $productId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dest      = UPLOAD_PATH . '/' . $stored;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Failed to move uploaded file.');
    }
    chmod($dest, 0640);
    return $stored;
}

function validateUploadedFile(array $file): ?string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'Upload error code: ' . $file['error'];
    }
    if ($file['size'] > UPLOAD_MAX_SIZE) {
        return 'File too large (max 20 MB).';
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS, true)) {
        return 'File type not allowed.';
    }
    // Verify MIME via finfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_MIME_TYPES, true)) {
        return 'File MIME type not allowed: ' . $mime;
    }
    return null; // OK
}

function deleteUploadedFile(string $storedName): void
{
    $path = UPLOAD_PATH . '/' . $storedName;
    if (file_exists($path)) {
        unlink($path);
    }
}

/** Stream a file to the browser as a download */
function streamFileDownload(string $storedName, string $originalName, string $mime): void
{
    $path = UPLOAD_PATH . '/' . $storedName;
    if (!file_exists($path) || !is_readable($path)) {
        http_response_code(404);
        die('File not found.');
    }
    // Sanitize filename for Content-Disposition
    $safe = preg_replace('/[^a-zA-Z0-9._\- ]/', '_', $originalName);

    header('Content-Type: ' . $mime);
    header('Content-Disposition: attachment; filename="' . $safe . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache');
    header('Pragma: no-cache');
    readfile($path);
    exit;
}

/** Create and stream a ZIP of all documents for a product */
function streamProductZip(array $documents, string $productName): void
{
    $zipFile = sys_get_temp_dir() . '/qrp_' . bin2hex(random_bytes(6)) . '.zip';
    $zip     = new ZipArchive();
    if ($zip->open($zipFile, ZipArchive::CREATE) !== true) {
        http_response_code(500);
        die('Could not create ZIP.');
    }
    foreach ($documents as $doc) {
        $path = UPLOAD_PATH . '/' . $doc['stored_name'];
        if (file_exists($path)) {
            $zip->addFile($path, $doc['original_name']);
        }
    }
    $zip->close();

    $safe = preg_replace('/[^a-zA-Z0-9._\- ]/', '_', $productName);
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $safe . '_documents.zip"');
    header('Content-Length: ' . filesize($zipFile));
    header('Cache-Control: no-store');
    readfile($zipFile);
    unlink($zipFile);
    exit;
}

// ── OTP ────────────────────────────────────────────────────────────────────
function generateOtp(int $productId, int $tokenId): string
{
    $code = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    $ip   = $_SERVER['REMOTE_ADDR'] ?? null;
    $exp  = date('Y-m-d H:i:s', time() + OTP_EXPIRY_MINUTES * 60);

    // Invalidate old OTPs for this product+token
    dbExec('UPDATE otp_codes SET is_used = 1 WHERE product_id = ? AND token_id = ?',
           [$productId, $tokenId]);

    dbInsert(
        'INSERT INTO otp_codes (product_id,token_id,code,ip_address,expires_at)
         VALUES (?,?,?,?,?)',
        [$productId, $tokenId, $code, $ip, $exp]
    );
    return $code;
}

function verifyOtp(int $productId, int $tokenId, string $code): bool
{
    $row = dbRow(
        "SELECT id FROM otp_codes
         WHERE product_id = ? AND token_id = ? AND code = ?
           AND is_used = 0 AND expires_at > NOW()
         ORDER BY created_at DESC LIMIT 1",
        [$productId, $tokenId, $code]
    );
    if (!$row) return false;
    dbExec('UPDATE otp_codes SET is_used = 1 WHERE id = ?', [(int)$row['id']]);
    return true;
}

// ── Input helpers ──────────────────────────────────────────────────────────
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function post(string $key, string $default = ''): string
{
    return trim((string)($_POST[$key] ?? $default));
}

function get(string $key, string $default = ''): string
{
    return trim((string)($_GET[$key] ?? $default));
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function formatBytes(int $bytes): string
{
    if ($bytes >= 1048576) return round($bytes / 1048576, 1) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1) . ' KB';
    return $bytes . ' B';
}
