<?php
/**
 * auth.php  –  Session auth, CSRF protection, rate limiting
 */

declare(strict_types=1);

require_once __DIR__ . '/db.php';

// ── Session bootstrap ──────────────────────────────────────────────────────
function startSession(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name('QRP_SID');
        session_start();
    }
}

// ── Admin auth ─────────────────────────────────────────────────────────────
function requireAdmin(): array
{
    startSession();
    if (empty($_SESSION['admin_id'])) {
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
    $user = dbRow('SELECT * FROM users WHERE id = ? AND is_active = 1',
                  [$_SESSION['admin_id']]);
    if (!$user) {
        session_destroy();
        header('Location: ' . APP_URL . '/admin/login.php');
        exit;
    }
    return $user;
}

function adminLogin(string $email, string $password): array|false
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';

    // Rate-limit check
    $attempts = (int)dbScalar(
        "SELECT COUNT(*) FROM audit_logs
         WHERE event_type = 'admin_login_fail'
           AND ip_address = ?
           AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)",
        [$ip]
    );
    if ($attempts >= MAX_LOGIN_ATTEMPTS) {
        return false;
    }

    $user = dbRow('SELECT * FROM users WHERE email = ? AND is_active = 1',
                  [trim($email)]);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        auditLog('admin_login_fail', null, null, null, "email=$email");
        return false;
    }

    // Regenerate session on login
    session_regenerate_id(true);
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_name'] = $user['name'];

    dbExec('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    auditLog('admin_login', (int)$user['id'], null, null, "email=$email");

    return $user;
}

function adminLogout(): void
{
    startSession();
    $uid = $_SESSION['admin_id'] ?? null;
    auditLog('admin_logout', $uid ? (int)$uid : null);
    $_SESSION = [];
    session_destroy();
}

// ── CSRF ───────────────────────────────────────────────────────────────────
function csrfToken(): string
{
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    startSession();
    $submitted = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $submitted)) {
        http_response_code(403);
        die('CSRF validation failed.');
    }
}

// ── Client access session ──────────────────────────────────────────────────
function clientGrantAccess(int $productId, int $tokenId): void
{
    startSession();
    $_SESSION['client_access'][$productId] = [
        'token_id'    => $tokenId,
        'granted_at'  => time(),
        'ip'          => $_SERVER['REMOTE_ADDR'] ?? '',
    ];
}

function clientHasAccess(int $productId): bool
{
    startSession();
    $entry = $_SESSION['client_access'][$productId] ?? null;
    if (!$entry) return false;
    // Session access valid for 4 hours
    if (time() - $entry['granted_at'] > 4 * 3600) {
        unset($_SESSION['client_access'][$productId]);
        return false;
    }
    return true;
}
