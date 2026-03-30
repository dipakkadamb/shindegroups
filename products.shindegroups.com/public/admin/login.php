<?php
/**
 * Admin Login Page
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/config.php';
require_once dirname(__DIR__, 2) . '/src/db.php';
require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/helpers.php';

startSession();

// Already logged in?
if (!empty($_SESSION['admin_id'])) {
    redirect(APP_URL . '/admin/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Basic CSRF check for login form
    $token = post('csrf_token');
    if (!hash_equals(csrfToken(), $token)) {
        $error = 'Invalid form submission.';
    } else {
        $email    = post('email');
        $password = post('password');

        if ($email === '' || $password === '') {
            $error = 'Please enter email and password.';
        } else {
            $user = adminLogin($email, $password);
            if ($user) {
                redirect(APP_URL . '/admin/');
            } else {
                $error = 'Invalid credentials or account locked. Try again later.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login | <?= h(APP_NAME) ?></title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
  *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
  body {
    font-family: 'DM Sans', sans-serif;
    background: linear-gradient(135deg, #0d1b2a 0%, #1a2d44 50%, #0d1b2a 100%);
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }
  .login-card {
    background: #fff;
    border-radius: 16px;
    padding: 40px 36px;
    width: 100%;
    max-width: 400px;
    box-shadow: 0 20px 60px rgba(0,0,0,.3);
  }
  .login-logo {
    width: 52px; height: 52px;
    background: #0d1b2a;
    border-radius: 12px;
    display: grid; place-items: center;
    font-size: 26px; color: #38bdf8;
    margin: 0 auto 20px;
  }
  .login-title {
    text-align: center;
    font-size: 22px;
    font-weight: 700;
    color: #0d1b2a;
    margin-bottom: 4px;
  }
  .login-sub {
    text-align: center;
    font-size: 13px;
    color: #64748b;
    margin-bottom: 28px;
  }
  .form-group { margin-bottom: 16px; }
  label {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 5px;
  }
  .input-wrap { position: relative; }
  .input-wrap i {
    position: absolute;
    left: 12px; top: 50%;
    transform: translateY(-50%);
    color: #9ca3af;
    font-size: 16px;
  }
  input {
    width: 100%;
    border: 1.5px solid #e5e7eb;
    border-radius: 8px;
    padding: 10px 12px 10px 38px;
    font-size: 14px;
    font-family: 'DM Sans', sans-serif;
    transition: border-color .15s, box-shadow .15s;
  }
  input:focus { border-color: #38bdf8; box-shadow: 0 0 0 3px rgba(56,189,248,.15); outline: none; }
  .btn-login {
    width: 100%;
    background: #0d1b2a;
    color: #fff;
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 14px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: background .15s;
  }
  .btn-login:hover { background: #1a2d44; }
  .error-msg {
    background: #fef2f2;
    border: 1px solid #fca5a5;
    border-radius: 8px;
    color: #991b1b;
    font-size: 13px;
    padding: 10px 14px;
    margin-bottom: 16px;
  }
  .login-footer {
    text-align: center;
    font-size: 11px;
    color: #9ca3af;
    margin-top: 24px;
  }
</style>
</head>
<body>
  <div class="login-card">
    <div class="login-logo"><i class="bi bi-qr-code-scan"></i></div>
    <h1 class="login-title"><?= h(APP_NAME) ?></h1>
    <p class="login-sub">Admin Portal – Secure Sign In</p>

    <?php if ($error): ?>
      <div class="error-msg"><i class="bi bi-exclamation-triangle-fill"></i> <?= h($error) ?></div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">
      <?= csrfField() ?>
      <div class="form-group">
        <label for="email">Email Address</label>
        <div class="input-wrap">
          <i class="bi bi-envelope"></i>
          <input type="email" id="email" name="email" required autofocus
                 value="<?= h(post('email')) ?>" placeholder="admin@example.com">
        </div>
      </div>
      <div class="form-group">
        <label for="password">Password</label>
        <div class="input-wrap">
          <i class="bi bi-lock"></i>
          <input type="password" id="password" name="password" required placeholder="••••••••">
        </div>
      </div>
      <button type="submit" class="btn-login">Sign In <i class="bi bi-arrow-right"></i></button>
    </form>
    <p class="login-footer">Protected system. Unauthorized access is prohibited.</p>
  </div>
</body>
</html>
