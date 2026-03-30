<?php
/**
 * Client Access Page  –  /p/{publicId}?t={token}
 *
 * Flow:
 *   1. Validate product public_id + token.
 *   2. If product has password → show password form.
 *      Otherwise → send OTP to client email, show OTP form.
 *   3. After verification → show document list + download links.
 */

declare(strict_types=1);

// Resolve root from  /public/p/index.php  →  root = dirname(dirname(dirname(__FILE__)))
require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';
require_once dirname(__DIR__, 2) . '/src/mailer.php';

startSession();

// ── Rate limiting for client access ───────────────────────────────────────
$ip         = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
$recentFail = (int)dbScalar(
    "SELECT COUNT(*) FROM audit_logs
     WHERE event_type IN ('otp_fail') AND ip_address = ?
       AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
    [$ip]
);
if ($recentFail >= 10) {
    http_response_code(429);
    die('<h2 style="font-family:sans-serif;text-align:center;margin-top:80px">Too many failed attempts. Please wait 15 minutes.</h2>');
}

// ── Extract URL params ─────────────────────────────────────────────────────
$pathInfo = trim($_SERVER['PATH_INFO'] ?? '', '/');
// Support /p/PUBLICID  (via .htaccess rewrite to /p/index.php/PUBLICID)
// Or direct: /p/index.php?pid=PUBLICID
$publicId = $pathInfo ?: get('pid');
$urlToken = get('t');

if (!$publicId || !$urlToken) {
    http_response_code(400);
    renderErrorPage('Invalid Link', 'This link appears to be incomplete or malformed.');
}

// ── Validate product + token ───────────────────────────────────────────────
$product = dbRow(
    'SELECT p.*, c.name AS client_name, c.email AS client_email, c.phone AS client_phone
     FROM products p
     JOIN clients c ON c.id = p.client_id
     WHERE p.public_id = ?', [$publicId]
);

if (!$product) renderErrorPage('Not Found', 'This QR code is not recognized.');
if (!$product['is_active']) renderErrorPage('Link Deactivated', 'This product link has been deactivated. Please contact the company.');

$token = dbRow(
    'SELECT * FROM access_tokens
     WHERE product_id = ? AND token = ? AND is_active = 1',
    [(int)$product['id'], $urlToken]
);

if (!$token) renderErrorPage('Invalid Token', 'This QR code is invalid or has been superseded. Please use the latest QR code.');
if ($token['expires_at'] && strtotime($token['expires_at']) < time()) {
    renderErrorPage('Link Expired', 'This access link has expired. Please contact the company.');
}

$productId = (int)$product['id'];
$tokenId   = (int)$token['id'];
$usePassword = !empty($token['password_hash']);

// ── Check if already verified this session ─────────────────────────────────
$alreadyVerified = clientHasAccess($productId);

// ── Handle POST ────────────────────────────────────────────────────────────
$errorMsg   = '';
$successMsg = '';
$stage      = 'verify'; // verify | docs

if (!$alreadyVerified) {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $postAction = post('action');

        // ── Send OTP ─────────────────────────────────────────────────────
        if ($postAction === 'send_otp') {
            $email = $product['client_email'];
            if ($email) {
                $otp = generateOtp($productId, $tokenId);
                sendOtpEmail($email, $product['client_name'], $otp, $product['product_name']);
                auditLog('otp_sent', null, $productId, null, "to=$email");
                $_SESSION['otp_sent_' . $productId] = true;
                $successMsg = 'A 6-digit code was sent to ' . maskEmail($email) . '. Check your inbox.';
            } else {
                $errorMsg = 'No email on file. Please contact the company directly.';
            }
        }

        // ── Verify password ───────────────────────────────────────────────
        if ($postAction === 'verify_password') {
            $pw = post('password');
            if (password_verify($pw, $token['password_hash'])) {
                clientGrantAccess($productId, $tokenId);
                auditLog('client_access', null, $productId, null, "method=password ip=$ip");
                $alreadyVerified = true;
            } else {
                auditLog('otp_fail', null, $productId, null, "method=password ip=$ip");
                $errorMsg = 'Incorrect password. Please try again.';
            }
        }

        // ── Verify OTP ────────────────────────────────────────────────────
        if ($postAction === 'verify_otp') {
            $code = preg_replace('/\D/', '', post('otp_code'));
            if (verifyOtp($productId, $tokenId, $code)) {
                clientGrantAccess($productId, $tokenId);
                auditLog('otp_verified', null, $productId, null, "ip=$ip");
                auditLog('client_access', null, $productId, null, "method=otp ip=$ip");
                $alreadyVerified = true;
            } else {
                auditLog('otp_fail', null, $productId, null, "code=$code ip=$ip");
                $errorMsg = 'Invalid or expired code. Please try again.';
            }
        }
    }

    if (!$alreadyVerified) {
        $stage = 'verify';
    }
}

if ($alreadyVerified) {
    $stage = 'docs';
}

// ── Load documents when showing doc list ──────────────────────────────────
$documents = [];
if ($stage === 'docs') {
    $documents = dbAll(
        'SELECT * FROM documents WHERE product_id = ? AND is_active = 1 ORDER BY doc_type, original_name',
        [$productId]
    );
}

// ── Helpers ────────────────────────────────────────────────────────────────
function maskEmail(string $email): string {
    [$local, $domain] = explode('@', $email, 2);
    return substr($local, 0, 2) . str_repeat('*', max(0, strlen($local) - 2)) . '@' . $domain;
}

function renderErrorPage(string $title, string $msg): never {
    $appName = defined('APP_NAME') ? h(APP_NAME) : 'QR Portal';
    ?><!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?></title>
<link rel="stylesheet" href="<?= APP_URL ?>/assets/css/client.css">
</head><body>
<div class="portal-card">
  <div class="portal-header">
    <div class="portal-logo"><i class="bi bi-qr-code-scan"></i></div>
    <div><div class="portal-title"><?= $appName ?></div></div>
  </div>
  <div class="portal-body" style="text-align:center;padding:48px 32px">
    <i class="bi bi-exclamation-triangle" style="font-size:48px;color:#ef4444;display:block;margin-bottom:16px"></i>
    <h2 style="font-size:20px;font-weight:700;margin-bottom:8px"><?= h($title) ?></h2>
    <p style="color:#64748b;font-size:14px"><?= h($msg) ?></p>
  </div>
</div>
</body></html>
<?php exit; }

function docIcon(string $mime): string {
    if (str_contains($mime, 'pdf'))   return 'bi-file-earmark-pdf';
    if (str_contains($mime, 'image')) return 'bi-file-earmark-image';
    if (str_contains($mime, 'word'))  return 'bi-file-earmark-word';
    if (str_contains($mime, 'excel') || str_contains($mime, 'sheet')) return 'bi-file-earmark-spreadsheet';
    return 'bi-file-earmark-text';
}

$otpSent = !empty($_SESSION['otp_sent_' . $productId]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($product['product_name']) ?> – Documents</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="<?= APP_URL ?>/assets/css/client.css" rel="stylesheet">
</head>
<body>

<div class="portal-card">
  <!-- Header -->
  <div class="portal-header">
    <div class="portal-logo"><i class="bi bi-qr-code-scan"></i></div>
    <div>
      <div class="portal-title"><?= h(APP_NAME) ?></div>
      <div class="portal-subtitle">Secure Document Portal</div>
    </div>
  </div>

  <div class="portal-body">

    <!-- Product Summary -->
    <div class="product-info">
      <div class="product-name"><?= h($product['product_name']) ?></div>
      <div class="info-grid">
        <?php if ($product['model']): ?>
          <div class="info-item">
            <label>Model</label><span><?= h($product['model']) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($product['serial_number']): ?>
          <div class="info-item">
            <label>Serial Number</label><span class="mono"><?= h($product['serial_number']) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($product['batch_lot']): ?>
          <div class="info-item">
            <label>Batch / Lot</label><span><?= h($product['batch_lot']) ?></span>
          </div>
        <?php endif; ?>
        <?php if ($product['delivery_date']): ?>
          <div class="info-item">
            <label>Delivery Date</label>
            <span><?= date('M j, Y', strtotime($product['delivery_date'])) ?></span>
          </div>
        <?php endif; ?>
        <div class="info-item">
          <label>Client</label><span><?= h($product['client_name']) ?></span>
        </div>
      </div>
    </div>

    <?php if ($errorMsg): ?>
      <div class="alert-box alert-error"><i class="bi bi-exclamation-triangle-fill me-2"></i><?= h($errorMsg) ?></div>
    <?php endif; ?>
    <?php if ($successMsg): ?>
      <div class="alert-box alert-success"><i class="bi bi-check-circle-fill me-2"></i><?= h($successMsg) ?></div>
    <?php endif; ?>

    <?php if ($stage === 'verify'): ?>
      <!-- ===== VERIFICATION STAGE ===== -->
      <?php if ($usePassword): ?>
        <!-- Password verification -->
        <div class="verify-section">
          <h3><i class="bi bi-lock me-2"></i>Enter Access Password</h3>
          <p>This document set is password-protected. Enter the password provided to you.</p>
          <form method="POST">
            <input type="hidden" name="action" value="verify_password">
            <div style="margin-bottom:12px">
              <input type="password" name="password" class="otp-input" placeholder="••••••••"
                     style="letter-spacing:3px;font-size:16px" autofocus required>
            </div>
            <button type="submit" class="btn-verify">
              <i class="bi bi-unlock me-2"></i>Access Documents
            </button>
          </form>
        </div>
      <?php else: ?>
        <!-- OTP verification -->
        <div class="verify-section">
          <h3><i class="bi bi-shield-check me-2"></i>Verify Your Identity</h3>
          <p>To access your documents, we'll send a 6-digit code to your registered email address.</p>

          <?php if (!$otpSent): ?>
            <form method="POST">
              <input type="hidden" name="action" value="send_otp">
              <button type="submit" class="btn-verify" style="background:#0f172a">
                <i class="bi bi-envelope me-2"></i>Send Verification Code
              </button>
            </form>
          <?php else: ?>
            <form method="POST">
              <input type="hidden" name="action" value="verify_otp">
              <div class="otp-wrap">
                <input type="text" name="otp_code" class="otp-input"
                       maxlength="6" pattern="\d{6}" inputmode="numeric"
                       placeholder="000000" autofocus required
                       autocomplete="one-time-code">
                <button type="submit" class="btn-otp-send">Verify</button>
              </div>
            </form>
            <form method="POST" style="margin-top:8px">
              <input type="hidden" name="action" value="send_otp">
              <button type="submit" style="background:none;border:none;color:#1d4ed8;font-size:12.5px;cursor:pointer;font-family:inherit">
                <i class="bi bi-arrow-clockwise me-1"></i>Resend code
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

    <?php else: ?>
      <!-- ===== DOCUMENTS STAGE ===== -->
      <div style="margin-bottom:16px">
        <div style="font-size:15px;font-weight:600;margin-bottom:4px">
          <i class="bi bi-check-circle-fill me-2" style="color:#16a34a"></i>Identity Verified
        </div>
        <div style="font-size:13px;color:#64748b">
          <?= count($documents) ?> document<?= count($documents) !== 1 ? 's' : '' ?> available for download.
        </div>
      </div>

      <?php if (empty($documents)): ?>
        <div class="alert-box alert-info">No documents have been uploaded yet. Please check back later.</div>
      <?php else: ?>

        <!-- Group by type -->
        <?php
        $grouped = [];
        foreach ($documents as $doc) {
            $grouped[$doc['doc_type']][] = $doc;
        }
        ?>

        <?php foreach ($grouped as $type => $docs): ?>
          <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:#94a3b8;margin:16px 0 8px"><?= h($type) ?></div>
          <div class="doc-list">
            <?php foreach ($docs as $doc): ?>
              <a href="<?= APP_URL ?>/download.php?doc=<?= $doc['id'] ?>&pid=<?= h($publicId) ?>&t=<?= h($urlToken) ?>"
                 class="doc-item">
                <div class="doc-icon">
                  <i class="bi <?= docIcon($doc['mime_type']) ?>"></i>
                </div>
                <div style="flex:1;min-width:0">
                  <div class="doc-name"><?= h($doc['original_name']) ?></div>
                  <div class="doc-meta"><?= h($doc['doc_type']) ?> · <?= formatBytes((int)$doc['file_size']) ?></div>
                </div>
                <div class="doc-dl"><i class="bi bi-download"></i></div>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>

        <!-- Download All -->
        <a href="<?= APP_URL ?>/download.php?zip=1&pid=<?= h($publicId) ?>&t=<?= h($urlToken) ?>"
           class="download-all-btn">
          <i class="bi bi-file-zip"></i> Download All Documents (ZIP)
        </a>
      <?php endif; ?>

    <?php endif; ?>

  </div><!-- portal-body -->
</div><!-- portal-card -->

<p class="portal-footer">
  Secure Document Portal · <?= h(APP_NAME) ?><br>
  <span style="font-size:10px">Access is logged. Unauthorized access is prohibited.</span>
</p>

</body>
</html>
