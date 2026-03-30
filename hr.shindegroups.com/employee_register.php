<?php
session_start();
require 'config.php';   // PDO connection

// Optional: restrict to admin/HR
// if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin','hr','director'])) {
//     header('Location: login.php');
//     exit;
// }

$message = '';
$error   = '';

/**
 * Generate next employee code automatically.
 * Assumes emp_code is something like E001, E002 ... or just 1,2,3.
 */
function getNextEmpCode(PDO $pdo): string {
    $stmt = $pdo->query("SELECT emp_code FROM employees ORDER BY id DESC LIMIT 1");
    $row  = $stmt->fetch();
    if (!$row || !$row['emp_code']) {
        return 'E001';
    }
    $last = $row['emp_code'];

    if (preg_match('/(\d+)$/', $last, $m)) {
        $num = (int)$m[1] + 1;
        return 'E' . str_pad((string)$num, 3, '0', STR_PAD_LEFT);
    }
    return $last . '1';
}

$nextEmpCode = getNextEmpCode($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emp_code   = getNextEmpCode($pdo);
    $ename      = trim($_POST['ename'] ?? '');
    $eaddress   = trim($_POST['eaddress'] ?? '');
    $mobile     = trim($_POST['mobile'] ?? '');  // NEW FIELD
    $role_title = trim($_POST['role_title'] ?? '');
    $department = trim($_POST['department'] ?? '');
    $pan        = trim($_POST['pan_card'] ?? '');
    $aadhar     = trim($_POST['aadhar_card'] ?? '');
    $passport   = trim($_POST['passport'] ?? '');
    $joining    = $_POST['joining_date'] ?: null;
    $relieving  = $_POST['relieving_date'] ?: null;

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role     = $_POST['role'] ?? 'employee';

    if ($ename === '' || $username === '' || $password === '') {
        $error = 'Name, Username and Password are required.';
    } else {
        try {
            $chk = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $chk->execute([$username]);
            if ($chk->fetch()) {
                $error = 'Username already exists. Choose another.';
            } else {
                // Insert into employees - ADDED mobile
                $stmt = $pdo->prepare("INSERT INTO employees
                    (emp_code, ename, eaddress, mobile, role_title, department,
                     pan_card, aadhar_card, passport, joining_date, relieving_date)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?)");
                $stmt->execute([
                    $emp_code, $ename, $eaddress, $mobile, $role_title, $department,
                    $pan, $aadhar, $passport, $joining, $relieving
                ]);
                $employee_id = $pdo->lastInsertId();

                // Insert into users
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt2 = $pdo->prepare("INSERT INTO users (username, password_hash, role, employee_id)
                                        VALUES (?,?,?,?)");
                $stmt2->execute([$username, $password_hash, $role, $employee_id]);

                $message     = 'Employee registered and login created successfully.';
                $nextEmpCode = getNextEmpCode($pdo);
            }
        } catch (Exception $e) {
            $error = 'Error while saving data: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Employee Registration</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f3f4f6;
            font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        }
        .page-wrapper {
            max-width: 960px;
            margin: 30px auto;
            padding: 0 12px;
        }
        .card-soft {
            background:#ffffff;
            border-radius:1rem;
            border:1px solid #e0e0e0;
            box-shadow:0 8px 24px rgba(15,23,42,0.12);
        }
        .badge-tag {
            font-size:0.75rem;
            text-transform:uppercase;
        }
        .mobile-input {
            position: relative;
        }
        .mobile-input input {
            padding-left: 80px;
        }
        .mobile-flag {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: #f8f9fa;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.875rem;
            font-weight: 500;
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="card card-soft p-4 p-md-5">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-1">Employee Registration</h4>
                <span class="badge bg-primary-subtle text-primary badge-tag">Core HR · New employee</span>
            </div>
            <div class="text-end">
                <small class="text-muted d-block">Next Employee Code</small>
                <strong><?php echo htmlspecialchars($nextEmpCode); ?></strong>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Employee Code (auto)</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($nextEmpCode); ?>" readonly>
                </div>
                <div class="col-md-8">
                    <label class="form-label">Full Name*</label>
                    <input type="text" name="ename" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Address</label>
                    <input type="text" name="eaddress" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Mobile Number</label>
                    <div class="mobile-input">
                        <span class="mobile-flag">+91</span>
                        <input type="tel" name="mobile" class="form-control" placeholder="98xxxxxxxx" pattern="[0-9]{10}" title="10 digit mobile number">
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label">Role / Designation</label>
                    <input type="text" name="role_title" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Department</label>
                    <input type="text" name="department" class="form-control">
                </div>

                <div class="col-md-4">
                    <label class="form-label">PAN</label>
                    <input type="text" name="pan_card" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Aadhar</label>
                    <input type="text" name="aadhar_card" class="form-control">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Passport</label>
                    <input type="text" name="passport" class="form-control">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Joining Date</label>
                    <input type="date" name="joining_date" class="form-control">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Relieving Date</label>
                    <input type="date" name="relieving_date" class="form-control">
                </div>

                <div class="col-12 mt-3">
                    <h6 class="mb-2">Login details</h6>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Username*</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Password*</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Role</label>
                    <select name="role" class="form-select">
                        <option value="employee" selected>Employee</option>
                        <option value="hr">HR</option>
                        <option value="admin">Admin</option>
                        <option value="director">Director</option>
                    </select>
                </div>

                <div class="col-12 mt-3">
                    <button type="submit" class="btn btn-primary">Save Employee</button>
                    <a href="dashboard.php" class="btn btn-outline-secondary btn-sm ms-2">Back to Dashboard</a>
                </div>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
