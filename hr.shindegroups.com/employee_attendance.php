<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: index.php'); // FIX: login page is index.php not login.php
    exit;
}

$employee_id = $_SESSION['employee_id'];
$today       = date('Y-m-d');

// employee info for header
$stmtEmp = $pdo->prepare("SELECT emp_code, ename, department FROM employees WHERE id = ?");
$stmtEmp->execute([$employee_id]);
$emp = $stmtEmp->fetch();

// current month attendance
$month = date('m');
$year  = date('Y');

$stmtAtt = $pdo->prepare("
    SELECT date, check_in, check_out, hours_worked
    FROM attendance
    WHERE employee_id = ?
      AND MONTH(date) = ?
      AND YEAR(date) = ?
    ORDER BY date DESC
");
$stmtAtt->execute([$employee_id, $month, $year]);
$rows = $stmtAtt->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Attendance</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <style>
        body {
            background:#f3f4f6;
            font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        }
        .page-wrapper {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 12px;
        }
        .card-soft {
            background:#ffffff;
            border-radius:1.2rem;
            border:1px solid #e0e0e0;
            box-shadow:0 8px 24px rgba(15,23,42,0.12);
        }
        .text-muted-small { font-size:0.85rem; color:#6b7280; }
        .stat-value { font-size:1.3rem; font-weight:600; }
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="card card-soft p-4 p-md-5">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-1">My Attendance</h4>
                <div class="text-muted-small">
                    <?php echo htmlspecialchars($emp['ename']); ?> ·
                    <?php echo htmlspecialchars($emp['department']); ?> ·
                    Code: <?php echo htmlspecialchars($emp['emp_code']); ?>
                </div>
                <div class="text-muted-small">
                    Month: <?php echo date('F Y'); ?>
                </div>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="employee_dashboard.php" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
            </div>
        </div>

        <!-- Today row -->
        <div class="row g-3 mb-3">
            <?php
            $stmtToday = $pdo->prepare("
                SELECT check_in, check_out, hours_worked
                FROM attendance
                WHERE employee_id = ? AND date = ?
            ");
            $stmtToday->execute([$employee_id, $today]);
            $todayRow = $stmtToday->fetch();
            ?>
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted-small text-uppercase mb-1">Today</div>
                    <div>Check‑in:
                        <strong><?php echo $todayRow['check_in'] ?? '-'; ?></strong>
                    </div>
                    <div>Check‑out:
                        <strong><?php echo $todayRow['check_out'] ?? '-'; ?></strong>
                    </div>
                    <div>Hours:
                        <strong><?php echo $todayRow['hours_worked'] ?? '-'; ?></strong>
                    </div>
                </div>
            </div>
        </div>

        <!-- Month table -->
        <h6 class="mb-2">Current month attendance</h6>
        <?php if ($rows): ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead class="table-light">
                        <tr class="text-muted-small">
                            <th>Date</th>
                            <th>Check‑in</th>
                            <th>Check‑out</th>
                            <th>Hours</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['date']); ?></td>
                            <td><?php echo htmlspecialchars($r['check_in']); ?></td>
                            <td><?php echo htmlspecialchars($r['check_out']); ?></td>
                            <td><?php echo htmlspecialchars($r['hours_worked']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted-small mb-0">No attendance marked for this month yet.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
