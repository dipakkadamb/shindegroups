<?php
/**
 * download.php  –  Secure file download controller
 *
 * Admin download: /download.php?doc={id}&admin=1&csrf={token}
 * Client download: /download.php?doc={id}&pid={publicId}&t={token}
 * Client ZIP:      /download.php?zip=1&pid={publicId}&t={token}
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/config.php';
require_once dirname(__DIR__) . '/src/db.php';
require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/helpers.php';

startSession();

$isAdmin  = get('admin') === '1';
$isZip    = get('zip')   === '1';
$docId    = (int)get('doc');
$publicId = get('pid');
$urlToken = get('t');

// ── Admin download path ────────────────────────────────────────────────────
if ($isAdmin) {
    // Validate admin session + CSRF
    if (empty($_SESSION['admin_id'])) {
        http_response_code(403); die('Access denied.');
    }
    $csrfSubmitted = get('csrf');
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrfSubmitted)) {
        http_response_code(403); die('CSRF validation failed.');
    }
    if (!$docId) { http_response_code(400); die('Missing doc ID.'); }

    $doc = dbRow('SELECT * FROM documents WHERE id = ? AND is_active = 1', [$docId]);
    if (!$doc) { http_response_code(404); die('Document not found.'); }

    auditLog('doc_download', (int)$_SESSION['admin_id'], (int)$doc['product_id'], $docId,
             'admin_download: ' . $doc['original_name']);

    streamFileDownload($doc['stored_name'], $doc['original_name'], $doc['mime_type']);
}

// ── Client download path ───────────────────────────────────────────────────
if (!$publicId || !$urlToken) {
    http_response_code(400); die('Missing parameters.');
}

// Validate product + token
$product = dbRow(
    'SELECT p.* FROM products p WHERE p.public_id = ? AND p.is_active = 1',
    [$publicId]
);
if (!$product) { http_response_code(403); die('Invalid link.'); }

$token = dbRow(
    'SELECT * FROM access_tokens WHERE product_id = ? AND token = ? AND is_active = 1',
    [(int)$product['id'], $urlToken]
);
if (!$token) { http_response_code(403); die('Invalid token.'); }
if ($token['expires_at'] && strtotime($token['expires_at']) < time()) {
    http_response_code(403); die('Token expired.');
}

$productId = (int)$product['id'];

// Verify client has been authenticated this session
if (!clientHasAccess($productId)) {
    http_response_code(403);
    die('Access not verified. Please return to the QR link and verify your identity.');
}

// ── ZIP download ───────────────────────────────────────────────────────────
if ($isZip) {
    $docs = dbAll('SELECT * FROM documents WHERE product_id = ? AND is_active = 1', [$productId]);
    auditLog('zip_download', null, $productId, null, "client_zip ip=" . ($_SERVER['REMOTE_ADDR'] ?? ''));
    streamProductZip($docs, $product['product_name']);
}

// ── Single document download ───────────────────────────────────────────────
if (!$docId) { http_response_code(400); die('Missing doc ID.'); }

$doc = dbRow(
    'SELECT * FROM documents WHERE id = ? AND product_id = ? AND is_active = 1',
    [$docId, $productId]
);
if (!$doc) { http_response_code(404); die('Document not found.'); }

auditLog('doc_download', null, $productId, $docId,
         'client_dl: ' . $doc['original_name'] . ' ip=' . ($_SERVER['REMOTE_ADDR'] ?? ''));

streamFileDownload($doc['stored_name'], $doc['original_name'], $doc['mime_type']);
