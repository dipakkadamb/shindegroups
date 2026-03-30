<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'employee') {
    header('Location: index.php'); // FIX: login page is index.php not login.php
    exit;
}

$employee_id = $_SESSION['employee_id'];
$today       = date('Y-m-d');

// Load employee basic info (for header)
$stmtEmp = $pdo->prepare("SELECT emp_code, ename, department FROM employees WHERE id = ?");
$stmtEmp->execute([$employee_id]);
$emp = $stmtEmp->fetch();

// Leave summary (same logic as dashboard)
$currentYear = date('Y');
$stmtQuota = $pdo->query("SELECT SUM(yearly_quota) AS total_quota FROM leave_types");
$quota = $stmtQuota->fetch()['total_quota'] ?? 0;

$stmtUsed = $pdo->prepare("
    SELECT SUM(DATEDIFF(to_date, from_date) + 1) AS used_days
    FROM leave_requests
    WHERE employee_id = ? 
      AND status = 'approved'
      AND YEAR(from_date) = ?
");
$stmtUsed->execute([$employee_id, $currentYear]);
$usedDays = $stmtUsed->fetch()['used_days'] ?? 0;

$leaveSummary = [
    'total'     => (int)$quota,
    'used'      => (int)$usedDays,
    'remaining' => max(0, (int)$quota - (int)$usedDays)
];

// Load this employee's leave history
$stmtHist = $pdo->prepare("
    SELECT lr.*, lt.name AS leave_name
    FROM leave_requests lr
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE lr.employee_id = ?
    ORDER BY lr.created_at DESC
");
$stmtHist->execute([$employee_id]);
$leaves = $stmtHist->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Leave</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css"
      rel="stylesheet"
    >
    <style>
        :root {
            --primary: #1a73e8;
            --primary-light: #e8f0fe;
            --bg-surface: #ffffff;
            --bg-page: #f1f3f4;
            --text-muted: #5f6368;
        }
        body {
            background: var(--bg-page);
            font-family: system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;
        }
        .page-wrapper {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 12px;
        }
        .card-soft {
            background:var(--bg-surface);
            border-radius:1.2rem;
            border:1px solid #e0e0e0;
            box-shadow:0 8px 24px rgba(15,23,42,0.12);
        }
        .stat-value { font-size:1.3rem; font-weight:600; }
        .text-muted-small { font-size:0.85rem; color:var(--text-muted); }
        .badge-status {
            font-size:0.75rem;
            text-transform:uppercase;
        }
    </style>
</head>
<body>
<div class="page-wrapper">
    <div class="card card-soft p-4 p-md-5 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <h4 class="mb-1">My Leave</h4>
                <div class="text-muted-small">
                    <?php echo htmlspecialchars($emp['ename']); ?> ·
                    <?php echo htmlspecialchars($emp['department']); ?> ·
                    Code: <?php echo htmlspecialchars($emp['emp_code']); ?>
                </div>
            </div>
            <div class="mt-3 mt-md-0">
                <a href="employee_dashboard.php" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
                <a href="employee_leave_apply.php" class="btn btn-primary btn-sm">Apply Leave</a>
            </div>
        </div>

        <!-- Summary cards -->
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted-small text-uppercase mb-1">Total leave</div>
                    <div class="stat-value"><?php echo $leaveSummary['total']; ?></div>
                    <div class="text-muted-small">Annual quota (all types)</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted-small text-uppercase mb-1">Used</div>
                    <div class="stat-value text-warning"><?php echo $leaveSummary['used']; ?></div>
                    <div class="text-muted-small"><?php echo $currentYear; ?> approved days</div>
                </div>
            </div>
            <div class="col-12 col-md-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted-small text-uppercase mb-1">Remaining</div>
                    <div class="stat-value text-success"><?php echo $leaveSummary['remaining']; ?></div>
                    <div class="text-muted-small">Balance for this year</div>
                </div>
            </div>
        </div>

        <!-- Leave history table -->
        <h6 class="mt-3 mb-2">Leave history</h6>
        <?php if ($leaves): ?>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr class="text-muted-small">
                            <th>Type</th>
                            <th>From</th>
                            <th>To</th>
                            <th>Days</th>
                            <th>Status</th>
                            <th>Applied on</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($leaves as $lr): ?>
                            <?php
                            $days = (strtotime($lr['to_date']) - strtotime($lr['from_date'])) / 86400 + 1;
                            ?>
                            <tr>
                                <td><?php echo htmlspecialchars($lr['leave_name']); ?></td>
                                <td><?php echo htmlspecialchars($lr['from_date']); ?></td>
                                <td><?php echo htmlspecialchars($lr['to_date']); ?></td>
                                <td><?php echo (int)$days; ?></td>
                                <td>
                                    <?php
                                    $status = $lr['status'];
                                    $class  = 'bg-secondary';
                                    if ($status === 'approved') $class = 'bg-success';
                                    elseif ($status === 'rejected') $class = 'bg-danger';
                                    elseif ($status === 'pending') $class = 'bg-warning text-dark';
                                    ?>
                                    <span class="badge badge-status <?php echo $class; ?>">
                                        <?php echo strtoupper($status); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($lr['created_at']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-muted-small mb-0">You have not applied for any leave yet.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
