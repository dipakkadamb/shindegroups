<?php
session_start();
require 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'director') {
    header('Location: login.php');
    exit;
}

$user_id = $_SESSION['user_id'];

// Handle approve / cancel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['leave_id'], $_POST['action'])) {
    $leave_id = (int)$_POST['leave_id'];
    $action   = $_POST['action'];   // approved or cancelled

    if (in_array($action, ['approved','cancelled'], true)) {
        $stmt = $pdo->prepare("
            UPDATE leave_requests
            SET status = ?, approved_by = ?
            WHERE id = ? AND status = 'pending'
        ");
        $stmt->execute([$action, $user_id, $leave_id]);
    }
    header('Location: leave_approve.php');
    exit;
}

// Load pending requests for director
$sql = "
    SELECT lr.*, e.ename, e.emp_code, lt.name AS leave_name
    FROM leave_requests lr
    JOIN employees e ON e.id = lr.employee_id
    JOIN leave_types lt ON lt.id = lr.leave_type_id
    WHERE lr.status = 'pending'
    ORDER BY lr.created_at ASC
";
$pending = $pdo->query($sql)->fetchAll();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Approve Leave (Director)</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Approve Leave (Director)</h4>
        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Back to Dashboard</a>
    </div>

    <?php if ($pending): ?>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Employee</th>
                        <th>Code</th>
                        <th>Type</th>
                        <th>From</th>
                        <th>To</th>
                        <th>Days</th>
                        <th>Reason</th>
                        <th>Applied on</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pending as $row): ?>
                    <?php $days = (strtotime($row['to_date']) - strtotime($row['from_date'])) / 86400 + 1; ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['ename']); ?></td>
                        <td><?php echo htmlspecialchars($row['emp_code']); ?></td>
                        <td><?php echo htmlspecialchars($row['leave_name']); ?></td>
                        <td><?php echo htmlspecialchars($row['from_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['to_date']); ?></td>
                        <td><?php echo (int)$days; ?></td>
                        <td style="max-width:220px;"><?php echo nl2br(htmlspecialchars($row['reason'])); ?></td>
                        <td><?php echo htmlspecialchars($row['created_at']); ?></td>
                        <td>
                            <form method="post" class="d-flex gap-1">
                                <input type="hidden" name="leave_id" value="<?php echo $row['id']; ?>">
                                <button name="action" value="approved" class="btn btn-success btn-sm">Approve</button>
                                <button name="action" value="cancelled" class="btn btn-danger btn-sm">Cancel</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info mb-0">No pending leave requests.</div>
    <?php endif; ?>
</div>
</body>
</html>
