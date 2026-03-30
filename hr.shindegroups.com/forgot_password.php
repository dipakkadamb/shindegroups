<?php
// forgot_password.php — Password Reset Page (NEW FILE)
// index.php links to "forgot-password.php" — also create this file as forgot_password.php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'employee' ? 'employee_dashboard.php' : 'dashboard.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Forgot Password | HRMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            min-height:100vh; display:flex; align-items:center; justify-content:center;
            background:linear-gradient(135deg,#19c3ff 0%,#7b61ff 50%,#ff38b8 100%);
            font-family:system-ui,-apple-system,sans-serif;
        }
        .card { border-radius:18px; border:none; padding:2rem 2.25rem;
                box-shadow:0 18px 45px rgba(0,0,0,.18); max-width:420px; width:100%; }
    </style>
</head>
<body>
<div class="card">
    <h5 class="mb-1">Forgot Password?</h5>
    <p class="text-muted small mb-3">
        To reset your password, please contact your HR administrator or helpdesk.
        They will reset it and share a temporary password with you.
    </p>
    <a href="index.php" class="btn btn-primary w-100">Back to Login</a>
</div>
</body>
</html>
