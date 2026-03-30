<?php
session_start();

// --- 1. CONFIGURATION & SECURITY ---

// Turn off error display for users (Best Practice for Live Sites)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL); // Log errors internally, don't show them

$error = '';
$today = date('Y-m-d');
$todayLeaves = [];
$notifications = [];

// --- 2. DATABASE CONNECTION (FIXED) ---
// BUG: Original code searched 4 wrong paths for config.php — all outside the webroot.
// All PHP files do  require 'config.php'  so config.php simply lives here in the webroot.
require_once __DIR__ . '/config.php';
// $pdo is now guaranteed valid — config.php calls die() on connection failure.

// --- 3. REDIRECT IF ALREADY LOGGED IN ---

if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'employee') {
        header('Location: employee_dashboard.php');
    } else {
        header('Location: dashboard.php');
    }
    exit;
}

// --- 4. FETCH DASHBOARD INFO (Leaves & Notifications) ---

try {
        // Fetch Approved Leaves for Today
        $leaveSql = "
            SELECT e.ename, e.department
            FROM leave_requests lr
            JOIN employees e ON e.id = lr.employee_id
            WHERE lr.status = 'approved'
              AND :today BETWEEN lr.from_date AND lr.to_date
            ORDER BY e.ename
        ";
        $leaveStmt = $pdo->prepare($leaveSql);
        $leaveStmt->execute([':today' => $today]);
        $todayLeaves = $leaveStmt->fetchAll(PDO::FETCH_ASSOC);

        // Fetch Active Notifications
        $noteSql = "
            SELECT title, message, created_at
            FROM notifications
            WHERE is_active = 1
            ORDER BY created_at DESC
            LIMIT 5
        ";
        $noteStmt = $pdo->prepare($noteSql);
        $noteStmt->execute();
        $notifications = $noteStmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Throwable $e) {
    // notifications table may not exist yet — log and continue
    error_log("Dashboard Fetch Error: " . $e->getMessage());
}

// --- 5. LOGIN FORM HANDLING ---

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter username and password';
    } else {
        try {
            $sql = "
                SELECT u.*, e.status AS emp_status
                FROM users u
                LEFT JOIN employees e ON e.id = u.employee_id
                WHERE u.username = ?
                LIMIT 1
            ";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password_hash'])) {
                // Check if employee is inactive
                if (!empty($user['employee_id']) && isset($user['emp_status']) && $user['emp_status'] === 'inactive') {
                    $error = 'Your employee profile is inactive. Please contact HR.';
                } else {
                    // Login Success
                    session_regenerate_id(true); // Prevent Session Fixation
                    $_SESSION['user_id']      = $user['id'];
                    $_SESSION['username']     = $user['username'];
                    $_SESSION['role']         = $user['role'];
                    $_SESSION['employee_id']  = $user['employee_id'];

                    if ($user['role'] === 'employee') {
                        header('Location: employee_dashboard.php');
                    } else {
                        header('Location: dashboard.php');
                    }
                    exit;
                }
            } else {
                $error = 'Invalid username or password';
            }
        } catch (Exception $e) {
            error_log("Login Error: " . $e->getMessage());
            $error = "System error during login. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <title>Login | HRMS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: linear-gradient(135deg, #19c3ff 0%, #7b61ff 50%, #ff38b8 100%);
        }
        .login-wrapper {
            width: 100%;
            max-width: 460px;
            padding: 20px;
        }
        .login-card {
            position: relative;
            background: #ffffff;
            border-radius: 18px;
            padding: 28px 24px 24px;
            box-shadow: 0 18px 45px rgba(0,0,0,0.18);
        }
        .login-title {
            font-size: 1.6rem;
            font-weight: 700;
            margin-bottom: 4px;
        }
        .login-subtitle {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 18px;
        }
        .field-label {
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 4px;
        }
        .form-control {
            border: none;
            border-bottom: 1px solid #e0e0e0;
            border-radius: 0;
            padding-left: 0;
            padding-right: 0;
            font-size: 0.95rem;
        }
        .form-control:focus {
            border-color: #7b61ff;
            box-shadow: none;
        }
        .forgot-link {
            font-size: 0.8rem;
            text-align: right;
            margin-top: 4px;
            margin-bottom: 12px;
        }
        .forgot-link a {
            text-decoration: none;
            color: #9e9e9e;
        }
        .forgot-link a:hover {
            color: #7b61ff;
        }
        .btn-gradient {
            border: none;
            width: 100%;
            color: #ffffff;
            font-weight: 600;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            padding: 10px 0;
            border-radius: 999px;
            background-image: linear-gradient(90deg, #19c3ff 0%, #7b61ff 50%, #ff38b8 100%);
            box-shadow: 0 8px 20px rgba(0,0,0,0.15);
        }
        .btn-gradient:hover { opacity: 0.95; }
        .error-text { font-size: 0.8rem; }
        .signup-text {
            margin-top: 10px;
            font-size: 0.85rem;
            text-align: center;
            color: #777;
        }
        .signup-text a {
            color: #7b61ff;
            text-decoration: none;
            font-weight: 500;
        }
        .signup-text a:hover {
            text-decoration: underline;
        }
        .notif-icon-wrapper {
            position: absolute;
            top: 12px;
            right: 14px;
        }
        .notif-btn {
            border-radius: 999px;
            border: none;
            background: #f3f4ff;
            color: #4f46e5;
            padding: 6px 10px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 0.8rem;
        }
        .notif-btn .badge-dot {
            width: 8px;
            height: 8px;
            border-radius: 999px;
            background: #ef4444;
        }
        @media (max-width: 575.98px) {
            .login-card {
                padding: 24px 20px 22px;
                border-radius: 14px;
            }
        }
    </style>
</head>
<body>
<div class="login-wrapper">
    <div class="login-card">
        <div class="notif-icon-wrapper">
            <button type="button"
                    class="notif-btn"
                    data-bs-toggle="modal"
                    data-bs-target="#updatesModal">
                <?php if (!empty($todayLeaves) || !empty($notifications)): ?>
                    <span class="badge-dot"></span>
                <?php endif; ?>
                <i class="bi bi-bell-fill"></i>
            </button>
        </div>

        <div class="text-center mb-2">
            <div class="login-title">HRMS Login</div>
            <div class="login-subtitle">Sign in to access your dashboard</div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2 error-text text-center">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="mb-3">
                <div class="field-label">Username</div>
                <input type="text" name="username" class="form-control"
                       placeholder="Type your username" required autofocus>
            </div>

            <div class="mb-1">
                <div class="field-label">Password</div>
                <input type="password" name="password" class="form-control"
                       placeholder="Type your password" required>
            </div>

            <div class="forgot-link">
                <a href="forgot-password.php">Forgot password?</a>
            </div>

            <button type="submit" class="btn-gradient">Login</button>
        </form>

        <div class="signup-text">
            Don’t have an account?
            <a href="employee_register.php">Sign up</a>
        </div>
    </div>
</div>

<div class="modal fade" id="updatesModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-md">
    <div class="modal-content">
      <div class="modal-header">
        <h6 class="modal-title mb-0">
            <i class="bi bi-bell-fill me-1 text-warning"></i>
            Today’s Updates (<?php echo htmlspecialchars($today); ?>)
        </h6>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">

        <div class="mb-3">
            <div class="d-flex justify-content-between align-items-center">
                <span class="fw-semibold small">On leave today</span>
                <span class="badge bg-secondary-subtle text-secondary-emphasis">
                    <?php echo count($todayLeaves); ?>
                </span>
            </div>
            <?php if ($todayLeaves): ?>
                <ul class="mt-2 mb-0 ps-3 small">
                    <?php foreach ($todayLeaves as $l): ?>
                        <li>
                            <?php echo htmlspecialchars($l['ename']); ?>
                            <?php if (!empty($l['department'])): ?>
                                <span class="text-muted">
                                    (<?php echo htmlspecialchars($l['department']); ?>)
                                </span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-muted small mt-2">
                    No one is on leave today.
                </div>
            <?php endif; ?>
        </div>

        <hr class="my-3 opacity-25">

        <div>
            <div class="fw-semibold small mb-1">Important notifications</div>
            <?php if ($notifications): ?>
                <ul class="mb-0 ps-3 small">
                    <?php foreach ($notifications as $n): ?>
                        <li>
                            <strong><?php echo htmlspecialchars($n['title']); ?></strong>:
                            <?php echo htmlspecialchars($n['message']); ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <div class="text-muted small">
                    No new notifications.
                </div>
            <?php endif; ?>
        </div>

      </div>
      <div class="modal-footer py-2">
        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">
            Close
        </button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>